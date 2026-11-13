<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterVendorRequest;
use App\Models\PlatformSetting;
use App\Models\StoreType;
use App\Models\User;
use App\Services\OnboardVendorStore;
use App\Services\PublicThemePreview;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VendorRegistrationController extends Controller
{
    public function create(Request $request, OnboardVendorStore $onboarding, PublicThemePreview $preview): Response
    {
        $types = StoreType::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $defaults = DB::table('store_type_theme_defaults')->pluck('theme_id', 'store_type_id');
        $themes = $onboarding->availableThemes()->with(['family', 'storeTypes', 'sectionTemplates'])
            ->whereHas('storeTypes', fn ($query) => $query->whereIn('store_types.id', $types->modelKeys()))
            ->orderBy('name')->orderByDesc('released_at')->get();
        $selectedTheme = $themes->firstWhere('id', $request->integer('theme_id'));

        return Inertia::render('Vendor/Register', [
            'types' => $types->map(fn ($type) => $type->toArray() + ['default_theme_id' => $defaults[$type->id] ?? null]),
            'themes' => $themes->map(fn ($theme) => $preview->card($theme) + ['store_type_ids' => $theme->storeTypes->whereIn('id', $types->modelKeys())->pluck('id')->values()]),
            'selectedThemeId' => $selectedTheme?->id,
            'introductoryPlan' => $onboarding->basicPlan()?->only('name', 'amount_minor', 'currency'),
            'registrationEnabled' => PlatformSetting::current()->vendor_registration_enabled,
            'centralDomain' => config('tenancy.central_domain'),
            'existingStore' => $request->user('web')?->store,
        ]);
    }

    public function store(RegisterVendorRequest $request, OnboardVendorStore $onboarding): RedirectResponse
    {
        abort_unless(PlatformSetting::current()->vendor_registration_enabled, 403, 'Vendor registration is temporarily closed.');
        if ($request->user('web')?->store()->exists()) {
            throw ValidationException::withMessages(['store_name' => 'You already own a store. Open your dashboard to manage it.']);
        }
        $data = $request->validated();
        $new = ! $request->user('web');
        try {
            $user = DB::transaction(function () use ($request, $data, $onboarding) {
                $user = $request->user('web') ?? User::create(collect($data)->only(['name', 'email', 'password'])->all());
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($user->store()->exists()) {
                    throw ValidationException::withMessages(['store_name' => 'You already own a store.']);
                }
                $onboarding->handle($user, $data);

                return $user;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'This account or subdomain was just registered. Sign in or choose another.']);
        }
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        if ($new) {
            event(new Registered($user));
        }

        return redirect()->route('dashboard')->with('success', $user->requiresEmailVerification() ? 'Your store is live with your selected theme and one free month of Basic. Verify your email to access your dashboard.' : 'Your store is live with your selected theme and one free month of Basic.');
    }
}
