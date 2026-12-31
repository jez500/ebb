<?php

namespace Tests\Unit\Cycle;

use App\Cycle\Entry;
use App\Cycle\Span;

/**
 * The sample history from the design prototype, relative to a given today.
 */
final class PrototypeScenario
{
    /**
     * @return array{periods: list<Span>, logs: array<int, Entry>}
     */
    public static function build(string $scenario, int $today): array
    {
        $shift = match ($scenario) {
            'on period' => 24,
            'late' => -7,
            default => 0,
        };
        $last = $today - 26 + $shift;
        $starts = [$last - 143, $last - 114, $last - 87, $last - 57, $last - 29, $last];
        $flows = [[2, 4, 4, 3, 1], [2, 3, 4, 2, 1], [3, 5, 4, 3, 2, 1], [2, 4, 3, 2], [2, 4, 5, 3, 1], [2, 4, 4, 3, 1]];

        $logs = [];
        $periods = [];
        foreach ($starts as $i => $start) {
            if ($start - 2 <= $today) {
                $logs[$start - 2] = new Entry(symptoms: $i % 2 ? ['Bloating', 'Headache'] : ['Bloating'], moods: ['Irritable']);
            }
            foreach ($flows[$i] as $j => $flow) {
                $day = $start + $j;
                if ($day >= $today) {
                    continue;
                }
                $logs[$day] = new Entry(
                    flow: $flow,
                    pain: $j === 0 ? 1 : ($j === 1 ? (in_array($i, [2, 4], true) ? 3 : 2) : 0),
                    relief: $j === 1,
                    symptoms: $j < 2 ? ($i === 3 ? ['Fatigue'] : ['Cramps', 'Fatigue']) : ($j === 2 && $i % 3 === 0 ? ['Back ache'] : []),
                    moods: $j === 1 ? ['Low'] : ($j === 3 ? ['Calm'] : []),
                );
            }
            $end = $start + count($flows[$i]) - 1;
            $periods[] = new Span($start, $end >= $today ? null : $end);
        }

        return ['periods' => $periods, 'logs' => $logs];
    }
}
