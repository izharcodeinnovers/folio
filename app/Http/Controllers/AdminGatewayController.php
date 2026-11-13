<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminGatewayRequest;
use App\Models\GatewayAccount;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminGatewayController extends Controller
{
    public function index(Request $request): Response
    {
        app(AccessService::class)->platform('billing');
        $request->validate(['search' => 'nullable|string|max:120']);

        return Inertia::render('Admin/Gateways', ['accounts' => GatewayAccount::whereNull('store_id')->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))->latest('id')->paginate(15)->withQueryString(), 'filters' => $request->only('search')]);
    }

    public function store(AdminGatewayRequest $request): RedirectResponse
    {
        return $this->save($request, new GatewayAccount);
    }

    public function update(AdminGatewayRequest $request, GatewayAccount $gateway): RedirectResponse
    {
        abort_unless($gateway->store_id === null, 404);

        return $this->save($request, $gateway);
    }

    private function save(AdminGatewayRequest $request, GatewayAccount $gateway): RedirectResponse
    {
        app(AccessService::class)->platform('billing');
        $data = $request->validated();
        DB::transaction(function () use ($gateway, $data): void {
            $credentials = $gateway->credentials ?? [];
            foreach (['api_key', 'webhook_secret'] as $key) {
                if (filled($data[$key] ?? null)) {
                    $credentials[$key] = $data[$key];
                }
            }
            $gateway->fill(collect($data)->only(['name', 'provider', 'environment'])->all());
            $gateway->credentials = $credentials;
            $gateway->save();
            app(AccessService::class)->audit(null, 'admin.gateway_credentials_saved', (string) $gateway->id, ['provider' => $gateway->provider, 'environment' => $gateway->environment]);
        });

        return back()->with('success', 'Encrypted credentials saved. Payment processing is enabled only by an installed, verified provider integration.');
    }

    public function destroy(GatewayAccount $gateway): RedirectResponse
    {
        app(AccessService::class)->platform('billing');
        abort_unless($gateway->store_id === null, 404);
        $gateway->delete();
        app(AccessService::class)->audit(null, 'admin.gateway_credentials_deleted', (string) $gateway->id);

        return back()->with('success', 'Stored gateway credentials deleted.');
    }
}
