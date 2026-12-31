<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Forecast;
use App\Cycle\Insights;
use App\Http\Controllers\Concerns\PresentsDays;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    use PresentsDays;

    public function show(Request $request): Response
    {
        $user = $request->user();
        $today = $user->today();
        $forecast = $user->forecast($today);
        $days = $forecast->chartDays();
        $entries = $days === [] ? [] : $user->entries($days[0], end($days));
        $entry = $user->entry($today);
        $periodSheet = null;
        if ($forecast->active) {
            $recent = array_slice($forecast->periods, -Forecast::RECENT);
            $history = $user->entries($recent[0]->start, $today);
            $periodSheet = $this->periodSheet(
                $forecast,
                $forecast->last,
                $user->periods()->whereKey($forecast->last->id)->value('note'),
                $history,
                (new Insights($forecast, $history))->typicalFlows(),
            );
        }

        return Inertia::render('Today', [
            'date' => Day::toString($today),
            'date_label' => Day::long($today),
            'status' => $forecast->status(),
            'active' => $forecast->active,
            'show_fertile' => $user->show_fertile,
            'chart' => array_map(fn (int $d) => [
                'kind' => $forecast->kind($d)->value,
                'flow' => $entries[$d]->flow ?? 0,
                'today' => $d === $today,
            ], $days),
            'coming_up' => $forecast->comingUp(),
            'entry' => $entry->toArray(),
            'has_entry' => $entry->summary() !== [],
            'in_period' => $forecast->periodAt($today) !== null,
            'log_title' => $this->logTitle($today, $today),
            'start_options' => array_map(fn (int $d) => $this->dayOption($d, $today), $forecast->startOptions()),
            'end_options' => array_map(fn (int $d) => $this->dayOption($d, $today), $forecast->endOptions()),
            'period_start' => $forecast->active ? Day::toString($forecast->last->start) : null,
            'period' => $periodSheet,
        ]);
    }
}
