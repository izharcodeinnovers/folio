<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminSettingsRequest;
use App\Models\PlatformSetting;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    public function edit(): Response
    {
        app(AccessService::class)->platform('operations');

        return Inertia::render('Admin/Settings', ['settings' => PlatformSetting::current()]);
    }

    public function update(AdminSettingsRequest $request): RedirectResponse
    {
        $settings = PlatformSetting::query()->first() ?? new PlatformSetting;
        $data = $request->validated();
        if (array_key_exists('exchange_rates', $data) && $data['exchange_rates'] != $settings->exchange_rates) {
            $settings->exchange_rates_updated_at = now();
        }
        $settings->fill($data)->save();
        app(AccessService::class)->audit(null, 'admin.settings_updated', '1', $request->validated());

        return back()->with('success', 'Platform settings saved.');
    }
}
