<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CheckEmailController extends Controller
{
    public function show(): Response|RedirectResponse
    {
        if (! session()->has('sent_to')) {
            return to_route('login');
        }

        session()->keep('sent_to');

        return Inertia::render('CheckEmail', ['email' => session('sent_to')]);
    }
}
