<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\SupportTicket;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function index(Request $request, ?Store $store = null): Response
    {
        if ($store) {
            app(AccessService::class)->store($request->user(), $store, 'support');
        } else {
            app(AccessService::class)->platform('support');
        }
        $query = SupportTicket::query()->when($store, fn ($q) => $q->where('store_id', $store->id), fn ($q) => $q->whereNull('customer_id'));
        $tickets = $query->when($request->filled('search'), fn ($q) => $q->where('subject', 'like', '%'.$request->string('search')->substr(0, 120).'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest()->paginate(15)->withQueryString();

        $tickets->getCollection()->each(fn ($ticket) => $ticket->load(['messages' => fn ($q) => $q->when($store && $ticket->customer_id === null, fn ($q) => $q->where('internal', false))]));

        return Inertia::render('Shared/Support', ['store' => $store, 'platform' => $store === null, 'tickets' => $tickets, 'filters' => $request->only('search', 'status')]);
    }

    public function reply(Request $request, Store $store, SupportTicket $ticket): RedirectResponse
    {
        return $this->sendReply($request, $ticket, $store);
    }

    public function platformReply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        return $this->sendReply($request, $ticket, null);
    }

    private function sendReply(Request $request, SupportTicket $ticket, ?Store $store): RedirectResponse
    {
        if ($store) {
            app(AccessService::class)->store($request->user(), $store, 'support');
            abort_unless($ticket->store_id === $store->id, 404);
        } else {
            app(AccessService::class)->platform('support');
            abort_unless($ticket->customer_id === null, 404);
        }
        $data = $request->validate(['body' => 'required|string|min:1|max:10000', 'internal' => 'required|boolean', 'status' => 'required|in:open,in_progress,resolved,closed']);
        abort_if($store && $ticket->customer_id === null && $data['internal'], 403, 'Private platform notes are restricted to platform staff.');
        $ticket->messages()->create(['body' => $data['body'], 'internal' => $data['internal'], 'author' => $store ? $request->user()->name : Auth::guard('platform')->user()->name]);
        $ticket->update(['status' => $data['status']]);
        app(AccessService::class)->audit($store, 'support.replied', (string) $ticket->id, ['internal' => $data['internal']]);

        return back()->with('success', $data['internal'] ? 'Internal note saved.' : 'Reply sent.');
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'support');
        $data = $request->validate(['subject' => 'required|string|max:200', 'body' => 'required|string|min:5|max:10000', 'priority' => 'required|in:low,normal,high,urgent']);
        SupportTicket::create($data + ['tenant_id' => $store->tenant_id, 'store_id' => $store->id, 'user_id' => $request->user()->id]);

        return back()->with('success', 'Platform support request created.');
    }
}
