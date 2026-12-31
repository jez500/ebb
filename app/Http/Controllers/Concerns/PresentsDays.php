<?php

namespace App\Http\Controllers\Concerns;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Cycle\Forecast;
use App\Cycle\Span;

trait PresentsDays
{
    /**
     * A day the start and end sheets offer as a choice.
     *
     * @return array{date: string, weekday: string, number: int, label: string}
     */
    protected function dayOption(int $day, int $today): array
    {
        return [
            'date' => Day::toString($day),
            'weekday' => $day === $today ? 'Today' : Day::toDate($day)->format('D'),
            'number' => (int) Day::toDate($day)->format('j'),
            'label' => Day::long($day),
        ];
    }

    /** The title of the log sheet: "Today" or "Tuesday 29 Dec". */
    protected function logTitle(int $day, int $today): string
    {
        return $day === $today ? 'Today' : Day::toDate($day)->format('l j M');
    }

    /**
     * Everything the period dates and whole-period sheets need for one period.
     *
     * @param  array<int, Entry>  $entries  keyed by day, covering the period
     * @param  list<int>  $typicalFlows
     * @return array<string, mixed>
     */
    protected function periodSheet(Forecast $forecast, Span $span, ?string $note, array $entries, array $typicalFlows): array
    {
        $bounds = $forecast->editBounds($span);
        $last = $span->endOr($forecast->today);

        return [
            'id' => $span->id,
            'start' => Day::toString($span->start),
            'end' => $span->end === null ? null : Day::toString($span->end),
            'min_start' => Day::toString($bounds['min_start']),
            'max_end' => Day::toString($bounds['max_end']),
            'range' => Day::range($span->start, $last),
            'note' => $note ?? '',
            'typical_flows' => $typicalFlows,
            'days' => array_map(fn (int $d) => [
                'date' => Day::toString($d),
                'label' => Day::toDate($d)->format('D j'),
                'long' => Day::long($d),
                'flow' => ($entries[$d] ?? new Entry)->flow,
                'symptoms' => ($entries[$d] ?? new Entry)->symptoms,
                'moods' => ($entries[$d] ?? new Entry)->moods,
            ], range($span->start, $last)),
        ];
    }
}
