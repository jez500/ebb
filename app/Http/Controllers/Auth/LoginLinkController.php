<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoginLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('SignIn');
    }

    /**
     * Emails a sign-in link. The reply is the same whether or not the address has an account.
     */
    public function store(Request $request): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'email', 'max:255']])['email'];

        User::where('email', strtolower($email))->first()?->sendLoginLink();

        return to_route('check-email')->with('sent_to', $email);
    }
}
