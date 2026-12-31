<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Cycle\Journal;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PeriodController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'day' => ['required', 'date_format:Y-m-d'],
            'flow' => ['nullable', 'integer', 'between:0,'.(count(Entry::FLOW) - 1)],
        ]);
        $journal = Journal::for($request->user());

        return $this->confirm($journal, $journal->startPeriod(Day::fromDate($data['day']), (int) ($data['flow'] ?? 0)));
    }

    public function update(Request $request, Period $period): RedirectResponse
    {
        $this->authorizeOwner($request, $period);
        $data = $request->validate([
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $journal = Journal::for($request->user());
        $end = $data['ends_on'] ?? null;

        return $this->confirm($journal, $journal->updatePeriod(
            $period,
            Day::fromDate($data['starts_on']),
            $end === null ? null : Day::fromDate($end),
        ));
    }

    public function destroy(Request $request, Period $period): RedirectResponse
    {
        $this->authorizeOwner($request, $period);
        $journal = Journal::for($request->user());

        return $this->confirm($journal, $journal->removePeriod($period));
    }

    private function authorizeOwner(Request $request, Period $period): void
    {
        abort_unless($period->user_id === $request->user()->id, 404);
    }
}
