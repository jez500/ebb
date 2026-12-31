<?php

namespace App\Http\Controllers;

use App\Cycle\CsvFile;
use App\Cycle\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ImportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'extensions:csv', 'max:2048']],
            ['file.*' => 'Pick a CSV file smaller than 2 MB.'],
        );
        $data = CsvFile::read($request->file('file')->get(), $request->user()->today());
        $journal = Journal::for($request->user());
        $message = $journal->import($data['periods'], $data['days']);

        if ($journal->undo->isEmpty()) {
            Inertia::flash('toast', ['message' => $message, 'undo' => false]);

            return back();
        }

        return $this->confirm($journal, $message);
    }
}
