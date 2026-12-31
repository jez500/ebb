<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    private const TOGGLES = ['remind_period', 'remind_daily', 'discreet', 'show_fertile'];

    public function edit(Request $request): Response
    {
        return Inertia::render('Settings', [
            'email' => $request->user()->email,
            'settings' => $request->user()->only(self::TOGGLES),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(array_fill_keys(self::TOGGLES, ['sometimes', 'boolean']));

        $request->user()->update($data);

        return back();
    }
}
