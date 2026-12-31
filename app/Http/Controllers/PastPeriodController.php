<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PastPeriodController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periods' => ['required', 'array', 'min:1', 'max:24'],
            'periods.*.starts_on' => ['required', 'date_format:Y-m-d'],
            'periods.*.ends_on' => ['required', 'date_format:Y-m-d'],
        ]);
        $journal = Journal::for($request->user());

        return $this->confirm($journal, $journal->addPeriods(array_map(
            fn (array $period) => [Day::fromDate($period['starts_on']), Day::fromDate($period['ends_on'])],
            $data['periods'],
        )));
    }
}
