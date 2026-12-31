<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SuggestionDismissalController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $start = $request->validate(['start' => ['required', 'date_format:Y-m-d']])['start'];

        $request->user()->dismissSuggestion($start);
        Inertia::flash('toast', ['message' => 'Suggestion hidden', 'undo' => false]);

        return back();
    }
}
