<?php

namespace App\Http\Controllers;

use App\Cycle\Journal;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

abstract class Controller
{
    /**
     * Shows a confirmation and keeps what the change replaced, so the next request can undo it.
     */
    protected function confirm(Journal $journal, string $message): RedirectResponse
    {
        session()->put('undo', ['changes' => $journal->undo->toArray(), 'at' => now()->getTimestamp()]);
        Inertia::flash('toast', ['message' => $message, 'undo' => true]);

        return back();
    }
}
