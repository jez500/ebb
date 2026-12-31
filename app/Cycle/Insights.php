<?php

namespace App\Cycle;

/**
 * Patterns across recent periods, for the Insights screen and the doctor's summary.
 */
final class Insights
{
    /** The chart rows are scaled against at least this many days. */
    private const MIN_CHART_DAYS = 28;

    /** Symptoms in the days just before a period count as "around" it. */
    private const LEAD_DAYS = 3;

    /** @var list<Span> */
    private readonly array $recent;

    /**
     * @param  array<int, Entry>  $logs  keyed by day
     */
    public function __construct(
        private readonly Forecast $forecast,
        private readonly array $logs,
    ) {
        $this->recent = array_slice($forecast->periods, -Forecast::RECENT);
    }

    /** Patterns show once there are three periods, which makes two full cycles. */
    public function hasEnough(): bool
    {
        return count($this->forecast->cycleLengths) >= 2;
    }

    public function cycleRange(): string
    {
        $f = $this->forecast;

        return $f->low === $f->high ? 'Always '.$f->low : 'Between '.$f->low.' and '.$f->high;
    }

    public function heavyDays(): string
    {
        if ($this->recent === []) {
            return '';
        }

        $counts = array_map(
            fn (Span $p) => count(array_filter($this->daysOf($p), fn (int $d) => $this->flow($d) >= Entry::HEAVY_FLOW)),
            $this->recent,
        );

        return 'Usually '.Day::plural((int) round(array_sum($counts) / count($counts)), 'heavy day');
    }

    /**
     * One row per recent cycle, newest first, with a bar for each day.
     *
     * @return list<array{start: string, label: string, length: string, width: float, days: list<array{kind: string, flow: int}>}>
     */
    public function cycles(): array
    {
        $today = $this->forecast->today;
        $lengths = [];
        foreach ($this->recent as $i => $period) {
            $next = $this->recent[$i + 1] ?? null;
            $lengths[$i] = $next ? $next->start - $period->start : $today - $period->start + 1;
        }
        $longest = max(self::MIN_CHART_DAYS, ...($lengths ?: [0]));

        $rows = [];
        foreach ($this->recent as $i => $period) {
            $length = $lengths[$i];
            $complete = isset($this->recent[$i + 1]);
            $rows[] = [
                'start' => Day::toString($period->start),
                'label' => Day::short($period->start),
                'length' => $complete ? $length.' days' : 'Day '.$length,
                'width' => round($length / $longest * 100, 1),
                'days' => array_map(
                    fn (int $d) => ['kind' => $this->forecast->kind($d)->value, 'flow' => $this->flow($d)],
                    range($period->start, $period->start + $length - 1),
                ),
            ];
        }

        return array_reverse($rows);
    }

    /**
     * The symptoms logged most often around a period, with how many of the recent periods had them.
     *
     * @return list<array{label: string, count: int, of: int}>
     */
    public function commonSymptoms(): array
    {
        $found = [];
        foreach (Entry::SYMPTOMS as $symptom) {
            $count = count(array_filter($this->recent, function (Span $period) use ($symptom) {
                for ($d = $period->start - self::LEAD_DAYS; $d <= $period->endOr($this->forecast->today); $d++) {
                    if (in_array($symptom, $this->logs[$d]->symptoms ?? [], true)) {
                        return true;
                    }
                }

                return false;
            }));

            if ($count > 0) {
                $found[] = ['label' => $symptom, 'count' => $count, 'of' => count($this->recent)];
            }
        }

        usort($found, fn ($a, $b) => $b['count'] <=> $a['count']);

        return array_slice($found, 0, 4);
    }

    /**
     * The doctor's summary table, newest first.
     *
     * @return list<array{start: string, length: string, cycle: string, heaviest: string, pain: string}>
     */
    public function report(): array
    {
        $rows = [];
        foreach ($this->recent as $i => $period) {
            $next = $this->recent[$i + 1] ?? null;
            $flow = 0;
            $pain = 0;
            foreach ($this->daysOf($period) as $d) {
                $flow = max($flow, $this->logs[$d]->flow ?? 0);
                $pain = max($pain, $this->logs[$d]->pain ?? 0);
            }

            $rows[] = [
                'start' => Day::short($period->start),
                'length' => $period->isOngoing() ? 'Now' : (string) ($period->end - $period->start + 1),
                'cycle' => $next ? (string) ($next->start - $period->start) : 'Current',
                'heaviest' => $flow > 0 ? Entry::FLOW[$flow] : 'Not logged',
                'pain' => Entry::PAIN[$pain],
            ];
        }

        return array_reverse($rows);
    }

    /**
     * The usual flow on each day of a period, from recent ended periods that have flow logged.
     *
     * @return list<int> flow level by day of the period, starting with the first day
     */
    public function typicalFlows(): array
    {
        $byDay = [];
        foreach ($this->recent as $period) {
            if ($period->isOngoing()) {
                continue;
            }
            $flows = array_map(fn (int $d) => $this->flow($d), $this->daysOf($period));
            if (max($flows) === 0) {
                continue;
            }
            foreach ($flows as $i => $flow) {
                $byDay[$i][] = $flow;
            }
        }

        return array_map(fn (array $flows) => (int) round(array_sum($flows) / count($flows)), $byDay);
    }

    public function reportRange(): string
    {
        return $this->recent === [] ? '' : Day::rangeWithYear($this->recent[0]->start, $this->forecast->today);
    }

    /** @return list<int> */
    private function daysOf(Span $period): array
    {
        return range($period->start, $period->endOr($this->forecast->today));
    }

    private function flow(int $day): int
    {
        return $this->logs[$day]->flow ?? 0;
    }
}
