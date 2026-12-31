<?php

namespace App\Http\Controllers;

use App\Cycle\Undo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UndoController extends Controller
{
    /** The toast shows for a few seconds. This leaves room for a slow connection. */
    private const WINDOW_SECONDS = 120;

    public function store(Request $request): RedirectResponse
    {
        $undo = $request->session()->pull('undo');

        if ($undo && now()->getTimestamp() - $undo['at'] <= self::WINDOW_SECONDS) {
            Undo::fromArray($undo['changes'])->restore($request->user());
        }

        return back();
    }
}
