<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\NewsletterSubscriber;
use App\Models\NotificationDelivery;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\Subscription;
use App\Services\CampaignService;
use App\Services\CommerceService;
use App\Services\StoreFeatures;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class CommerceMaintain extends Command
{
    protected $signature = 'commerce:maintain';

    protected $description = 'Expire reservations and subscriptions, process commerce outbox, and deliver queued notifications';

    public function handle(): int
    {
        Order::where('status', 'pending_payment')->where('payment_status', 'pending')->where('reservation_expires_at', '<=', now())->chunkById(100, function ($orders) {
            foreach ($orders as $order) {
                DB::transaction(function () use ($order) {
                    $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                    if ($order->status === 'pending_payment' && $order->payment_status === 'pending' && $order->reservation_expires_at?->isPast()) {
                        app(CommerceService::class)->cancel($order, 'Unpaid reservation expired.');
                    }
                });
            }
        });
        Subscription::whereIn('status', ['active', 'trialing', 'scheduled'])->where('period_end', '<=', now())->update(['status' => 'expired']);
        Subscription::where('status', 'scheduled')->where('period_start', '<=', now())->where('period_end', '>', now())->update(['status' => 'active']);
        Campaign::where('status', 'scheduled')->where('scheduled_at', '<=', now())->orderBy('id')->each(fn ($campaign) => app(CampaignService::class)->queue($campaign));
        OutboxMessage::whereNull('processed_at')->orderBy('id')->chunkById(100, function ($messages) {
            foreach ($messages as $message) {
                DB::transaction(function () use ($message) {
                    $message = OutboxMessage::whereKey($message->id)->lockForUpdate()->firstOrFail();
                    if ($message->processed_at) {
                        return;
                    }
                    $order = Order::find($message->payload['order_id'] ?? null);
                    if ($order) {
                        $subject = $message->type === 'order.paid' ? 'Payment confirmed: '.$order->number : 'Order received: '.$order->number;
                        NotificationDelivery::firstOrCreate(['event_key' => $message->event_key], ['store_id' => $order->store_id, 'recipient' => $order->email, 'subject' => $subject, 'body' => $order->store->name."\n".$subject."\nStatus: ".$order->status."\nSecure order access (valid for 7 days): ".URL::temporarySignedRoute('shop.order.access', now()->addDays(7), ['store' => $order->store->slug, 'number' => $order->number])]);
                    }
                    $message->update(['processed_at' => now()]);
                });
            }
        });
        if (! PlatformSetting::current()->notifications_enabled) {
            return self::SUCCESS;
        }
        NotificationDelivery::whereIn('status', ['pending', 'failed'])->orderBy('id')->limit(100)->get()->each(function ($delivery) {
            try {
                if ($delivery->campaign_id) {
                    $store = Store::find($delivery->store_id);
                    if (! $store || ! app(StoreFeatures::class)->enabled($store, 'marketing')) {
                        return;
                    }
                }
                if ($delivery->newsletter_subscriber_id && ! NewsletterSubscriber::whereKey($delivery->newsletter_subscriber_id)->where('status', 'subscribed')->exists()) {
                    $delivery->update(['status' => 'suppressed']);

                    return;
                }
                Mail::raw($delivery->body, fn ($mail) => $mail->to($delivery->recipient)->subject($delivery->subject));
                $delivery->update(['status' => 'sent', 'error' => null]);
            } catch (Throwable $exception) {
                report($exception);
                $delivery->update(['status' => 'failed', 'error' => 'Delivery failed; inspect the application mail transport logs.']);
            }
        });
        $this->info('Commerce maintenance completed.');

        return self::SUCCESS;
    }
}
