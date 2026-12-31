<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PeriodEndController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $day = $request->validate(['day' => ['required', 'date_format:Y-m-d']])['day'];
        $journal = Journal::for($request->user());

        return $this->confirm($journal, $journal->endPeriod(Day::fromDate($day)));
    }
}
