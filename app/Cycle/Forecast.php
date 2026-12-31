<?php

namespace App\Cycle;

/**
 * Estimates from logged periods: usual lengths, the next period, and what each day is likely to be.
 */
final class Forecast
{
    /** How many recent cycles and periods the averages use. */
    public const RECENT = 6;

    /** How many predicted cycles to project past the current one. */
    private const PROJECTED = 4;

    /** The fertile window runs from 19 to 14 days before the next period starts. */
    private const FERTILE_FROM = 19;

    private const FERTILE_TO = 14;

    /** @var list<Span> */
    public readonly array $periods;

    public readonly ?Span $last;

    /** @var list<int> */
    public readonly array $cycleLengths;

    public readonly int $cycle;

    public readonly int $period;

    public readonly int $low;

    public readonly int $high;

    public readonly bool $active;

    public readonly ?int $next;

    /** @var list<array{start: int, next: int, predicted: bool}> */
    public readonly array $cycles;

    /**
     * @param  list<Span>  $periods
     */
    public function __construct(
        array $periods,
        public readonly int $today,
        private readonly int $usualCycle,
        int $usualPeriod,
        public readonly bool $showFertile = true,
    ) {
        usort($periods, fn (Span $a, Span $b) => $a->start <=> $b->start);
        $this->periods = $periods;
        $this->last = $periods === [] ? null : $periods[array_key_last($periods)];

        $lengths = [];
        for ($i = 1; $i < count($periods); $i++) {
            $lengths[] = $periods[$i]->start - $periods[$i - 1]->start;
        }
        $this->cycleLengths = array_slice($lengths, -self::RECENT);

        $ended = array_values(array_map(
            fn (Span $p) => $p->end - $p->start + 1,
            array_filter($periods, fn (Span $p) => ! $p->isOngoing()),
        ));
        $ended = array_slice($ended, -self::RECENT);

        $this->cycle = $this->cycleLengths === [] ? $usualCycle : self::mean($this->cycleLengths);
        $this->period = count($ended) > 1 ? self::mean($ended) : $usualPeriod;
        $this->low = count($this->cycleLengths) > 1 ? min($this->cycleLengths) : $this->cycle - 2;
        $this->high = count($this->cycleLengths) > 1 ? max($this->cycleLengths) : $this->cycle + 2;
        $this->active = $this->last?->isOngoing() ?? false;
        $this->next = $this->last ? $this->last->start + $this->cycle : null;
        $this->cycles = $this->buildCycles();
    }

    public function periodAt(int $day): ?Span
    {
        foreach ($this->periods as $period) {
            if ($period->contains($day, $this->today)) {
                return $period;
            }
        }

        return null;
    }

    public function kind(int $day): DayKind
    {
        if ($this->periodAt($day)) {
            return DayKind::Period;
        }

        if ($day > $this->today && $this->active && $day < $this->last->start + $this->period) {
            return DayKind::Predicted;
        }

        foreach ($this->cycles as $cycle) {
            if ($cycle['predicted'] && $day >= $this->today && $day >= $cycle['start'] && $day < $cycle['start'] + $this->period) {
                return DayKind::Predicted;
            }
            if ($this->showFertile && $day >= $cycle['next'] - self::FERTILE_FROM && $day <= $cycle['next'] - self::FERTILE_TO) {
                return DayKind::Fertile;
            }
        }

        return DayKind::Plain;
    }

    public function cycleDay(): ?int
    {
        return $this->last ? $this->today - $this->last->start + 1 : null;
    }

    /** Days until the next period is expected. Negative once it is overdue. */
    public function daysUntilNext(): int
    {
        return $this->next === null ? 0 : $this->next - $this->today;
    }

    /**
     * The headline on the Today screen.
     *
     * @return array{label: string, title: string, subtitle: string}
     */
    public function status(): array
    {
        if (! $this->last) {
            return [
                'label' => 'Welcome to Ebb',
                'title' => 'Ready when your period is',
                'subtitle' => 'Log the first day and Ebb will start estimating what comes next.',
            ];
        }

        $label = 'Cycle day '.$this->cycleDay();
        $until = $this->daysUntilNext();

        if ($this->active) {
            return [
                'label' => $label,
                'title' => 'Day '.$this->cycleDay().' of your period',
                'subtitle' => 'Yours usually lasts about '.Day::plural($this->period, 'day').'.',
            ];
        }

        if ($until > 0) {
            return [
                'label' => $label,
                'title' => $until === 1 ? 'Period likely tomorrow' : 'Period likely in '.$until.' days',
                'subtitle' => 'Expected '.Day::span($this->earliestNext(), $this->latestNext()).'.',
            ];
        }

        if ($this->today <= $this->latestNext()) {
            return [
                'label' => $label,
                'title' => 'Period due any day now',
                'subtitle' => 'Your cycles run '.$this->low.' to '.$this->high.' days, so this is on track.',
            ];
        }

        return [
            'label' => $label,
            'title' => 'Period is '.Day::plural(-$until, 'day').' late',
            'subtitle' => 'Expected around '.Day::mid($this->next).'. A late period now and then is common.',
        ];
    }

    /**
     * The days the Today chart shows, from the start of the last period.
     *
     * @return list<int>
     */
    public function chartDays(): array
    {
        if (! $this->last) {
            return [];
        }

        $total = $this->active || $this->daysUntilNext() < 0
            ? max($this->cycle, $this->cycleDay())
            : $this->cycle + $this->period;

        return range($this->last->start, $this->last->start + $total - 1);
    }

    /**
     * The "Coming up" list: the next period, and the next fertile window when shown.
     *
     * @return list<array{label: string, value: string, tone: string}>
     */
    public function comingUp(): array
    {
        if (! $this->last) {
            return [];
        }

        $items = [[
            'label' => 'Next period',
            'value' => $this->active || $this->daysUntilNext() > 0
                ? Day::range($this->earliestNext(), $this->latestNext())
                : 'Any day now',
            'tone' => 'period',
        ]];

        $fertile = $this->nextFertileWindow();
        if ($this->showFertile && $fertile !== null) {
            $window = ['label' => 'Fertile window', 'value' => Day::range($fertile, $fertile + 5), 'tone' => 'fertile'];
            if ($fertile < $this->earliestNext()) {
                array_unshift($items, $window);
            } else {
                $items[] = $window;
            }
        }

        return $items;
    }

    /** The first day of the first fertile window that has not ended yet. */
    public function nextFertileWindow(): ?int
    {
        foreach ($this->cycles as $cycle) {
            $start = $cycle['next'] - self::FERTILE_FROM;
            if ($start + 5 >= $this->today) {
                return $start;
            }
        }

        return null;
    }

    /**
     * The days someone can pick as a new period's first day: the last week, after the last period.
     *
     * @return list<int>
     */
    public function startOptions(): array
    {
        $free = $this->last ? $this->last->endOr($this->today) + 1 : $this->today - 6;

        return self::days(max($free, $this->today - 6), $this->today);
    }

    /**
     * The days someone can pick as the last day of the period that is going on now.
     *
     * @return list<int>
     */
    public function endOptions(): array
    {
        if (! $this->active) {
            return [];
        }

        return self::days(max($this->last->start, $this->today - 6), $this->today);
    }

    /**
     * How far a period's dates can move: at least one clear day from its neighbours, and never past today.
     *
     * @return array{min_start: int, max_end: int}
     */
    public function editBounds(Span $period): array
    {
        $before = null;
        $after = null;
        foreach ($this->periods as $other) {
            if ($other->start < $period->start) {
                $before = $other;
            } elseif ($other->start > $period->start && $after === null) {
                $after = $other;
            }
        }

        return [
            'min_start' => $before ? $before->endOr($this->today) + 2 : $period->start - 30,
            'max_end' => min($this->today, $after ? $after->start - 2 : $this->today),
        ];
    }

    /**
     * Whether a new period could cover these days: it must leave a clear day either side of every logged period.
     */
    public function isFree(int $start, int $end): bool
    {
        foreach ($this->periods as $period) {
            if ($start <= $period->endOr($this->today) + 1 && $end >= $period->start - 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Likely periods that were never logged: in gaps that span more than one usual cycle, and before the first logged period.
     *
     * Each suggestion lasts the usual period length, ends before today, and starts on or after the given day.
     *
     * @param  list<string>  $dismissed  first days (Y-m-d) the person said were not periods
     * @return list<Span>
     */
    public function suggestions(int $from, array $dismissed = []): array
    {
        if ($this->periods === []) {
            return [];
        }

        $typical = $this->typicalCycle();
        $starts = [];

        for ($i = 1; $i < count($this->periods); $i++) {
            $gap = $this->periods[$i]->start - $this->periods[$i - 1]->start;
            $missing = (int) round($gap / $typical) - 1;
            for ($k = 1; $k <= $missing; $k++) {
                $starts[] = $this->periods[$i - 1]->start + (int) round($k * $gap / ($missing + 1));
            }
        }

        $start = $this->periods[0]->start - $typical;
        for ($k = 0; $k < self::RECENT && $start >= $from; $k++) {
            $starts[] = $start;
            $start -= $typical;
        }

        $suggestions = [];
        foreach ($starts as $start) {
            $end = $start + $this->period - 1;
            if ($start >= $from && $end < $this->today && $this->isFree($start, $end) && ! in_array(Day::toString($start), $dismissed, true)) {
                $suggestions[] = new Span($start, $end);
            }
        }

        usort($suggestions, fn (Span $a, Span $b) => $a->start <=> $b->start);

        return $suggestions;
    }

    /**
     * The cycle length used to spot missing periods. A missed log doubles one cycle,
     * so this uses the median of three or more cycles and otherwise the usual length.
     */
    private function typicalCycle(): int
    {
        if (count($this->cycleLengths) < 3) {
            return $this->usualCycle;
        }

        $sorted = $this->cycleLengths;
        sort($sorted);
        $middle = intdiv(count($sorted), 2);

        return count($sorted) % 2 ? $sorted[$middle] : (int) round(($sorted[$middle - 1] + $sorted[$middle]) / 2);
    }

    /** A short description of a day, such as "Cycle day 12, fertile window". */
    public function describe(int $day): string
    {
        $owner = null;
        foreach ($this->periods as $period) {
            if ($period->start <= $day) {
                $owner = $period;
            }
        }

        $bits = [];
        if ($owner && $day <= $this->today) {
            $bits[] = 'Cycle day '.($day - $owner->start + 1);
        }
        if ($period = $this->periodAt($day)) {
            $bits[] = 'day '.($day - $period->start + 1).' of period';
        }

        $kind = $this->kind($day);
        if ($kind === DayKind::Predicted) {
            $bits[] = 'Period likely';
        }
        if ($kind === DayKind::Fertile) {
            $bits[] = $bits === [] ? 'Fertile window' : 'fertile window';
        }

        if ($bits !== []) {
            return implode(', ', $bits);
        }

        return $day > $this->today ? 'Nothing expected' : 'Before your first logged period';
    }

    private function earliestNext(): int
    {
        return max($this->today, $this->last->start + $this->low);
    }

    private function latestNext(): int
    {
        return $this->last->start + $this->high;
    }

    /** @return list<array{start: int, next: int, predicted: bool}> */
    private function buildCycles(): array
    {
        $cycles = [];
        for ($i = 1; $i < count($this->periods); $i++) {
            $cycles[] = ['start' => $this->periods[$i - 1]->start, 'next' => $this->periods[$i]->start, 'predicted' => false];
        }

        if (! $this->last) {
            return $cycles;
        }

        $cycles[] = ['start' => $this->last->start, 'next' => $this->next, 'predicted' => false];

        // An overdue period is projected from tomorrow, so the estimate never sits in the past.
        $start = $this->active ? $this->next : max($this->next, $this->today + ($this->next < $this->today ? 1 : 0));
        for ($i = 0; $i < self::PROJECTED; $i++) {
            $cycles[] = ['start' => $start, 'next' => $start + $this->cycle, 'predicted' => true];
            $start += $this->cycle;
        }

        return $cycles;
    }

    /** @return list<int> */
    private static function days(int $from, int $to): array
    {
        return $from > $to ? [] : range($from, $to);
    }

    /** @param  list<int>  $values */
    private static function mean(array $values): int
    {
        return (int) round(array_sum($values) / count($values));
    }
}
