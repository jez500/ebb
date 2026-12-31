<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Cycle\Journal;
use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodLogController extends Controller
{
    public function update(Request $request, Period $period): RedirectResponse
    {
        abort_unless($period->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'flows' => ['present', 'array'],
            'flows.*' => ['integer', 'between:0,'.(count(Entry::FLOW) - 1)],
            'add_symptoms' => ['present', 'array'],
            'add_symptoms.*' => [Rule::in(Entry::SYMPTOMS)],
            'remove_symptoms' => ['present', 'array'],
            'remove_symptoms.*' => [Rule::in(Entry::SYMPTOMS)],
            'add_moods' => ['present', 'array'],
            'add_moods.*' => [Rule::in(Entry::MOODS)],
            'remove_moods' => ['present', 'array'],
            'remove_moods.*' => [Rule::in(Entry::MOODS)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $flows = [];
        foreach ($data['flows'] as $date => $flow) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
                return back()->withErrors(['flows' => 'Flow can only be logged for days in this period.']);
            }
            $flows[Day::fromDate($date)] = (int) $flow;
        }

        $journal = Journal::for($request->user());

        return $this->confirm($journal, $journal->logPeriod(
            $period,
            $flows,
            ['add' => $data['add_symptoms'], 'remove' => $data['remove_symptoms']],
            ['add' => $data['add_moods'], 'remove' => $data['remove_moods']],
            $data['note'] ?? null,
        ));
    }
}
