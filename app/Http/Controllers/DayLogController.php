<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Journal;
use App\Http\Requests\DayLogRequest;
use Illuminate\Http\RedirectResponse;

class DayLogController extends Controller
{
    public function update(DayLogRequest $request, string $date): RedirectResponse
    {
        $journal = Journal::for($request->user());

        return $this->confirm($journal, $journal->saveDay(Day::fromDate($date), $request->entry()));
    }
}
