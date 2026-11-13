<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class InvitationRegistrationController extends Controller
{
    private function invitation(string $token): Invitation
    {
        return Invitation::where('token_hash', hash('sha256', $token))->whereNull('accepted_at')->where('expires_at', '>', now())->firstOrFail();
    }

    public function create(Request $request, string $token): Response|RedirectResponse
    {
        $invitation = $this->invitation($token);
        if ($request->user('web')) {
            return redirect()->route('invitations.accept', $token);
        }
        $request->session()->put('url.intended', route('invitations.accept', $token));

        return Inertia::render('Auth/JoinTeam', ['token' => $token, 'email' => $invitation->email, 'existingAccount' => User::where('email', $invitation->email)->exists()]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitation($token);
        $data = $request->validate(['name' => 'required|string|max:120', 'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers(), 'max:255'], 'email' => ['required', Rule::in([$invitation->email]), Rule::unique('users')]]);
        $user = DB::transaction(function () use ($data, $token) {
            Invitation::where('token_hash', hash('sha256', $token))->whereNull('accepted_at')->where('expires_at', '>', now())->lockForUpdate()->firstOrFail();

            return User::create($data);
        });
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return redirect()->route('invitations.accept', $token);
    }
}
