<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    /**
     * Asks for a tap before signing in. Mail scanners open links, and a plain GET would use up the one-time token.
     */
    public function create(string $token): Response
    {
        return Inertia::render('ConfirmSignIn', [
            'token' => $token,
            'valid' => LoginLink::findUsable($token) !== null,
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $link = LoginLink::findUsable($token);

        if (! $link) {
            return to_route('session.create', $token);
        }

        $link->update(['used_at' => now()]);
        $user = $link->user;
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('today'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('welcome');
    }
}
