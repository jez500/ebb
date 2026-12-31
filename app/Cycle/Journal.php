<?php

namespace App\Cycle;

use App\Models\DayLog;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records what someone logs, and keeps their periods in step with the flow they log.
 *
 * Each method returns the confirmation to show. The undo property holds what the change replaced.
 */
final class Journal
{
    /** Flow logged this close to a period joins it instead of starting a new one. */
    private const JOIN_GAP = 2;

    /** An imported period with no last day is still going on only if it started this recently. */
    private const ONGOING_DAYS = 14;

    public Undo $undo;

    public function __construct(
        private readonly User $user,
        private readonly int $today,
    ) {
        $this->undo = new Undo;
    }

    public static function for(User $user): self
    {
        return new self($user, $user->today());
    }

    /**
     * Light flow or more outside a period starts one, or joins the one next to it. Spotting never does.
     */
    public function saveDay(int $day, Entry $entry): string
    {
        if ($day > $this->today) {
            throw ValidationException::withMessages(['day' => 'You can log this day once it arrives.']);
        }

        return DB::transaction(function () use ($day, $entry) {
            $this->putEntry($day, $entry);

            $message = 'Saved for '.$this->dayName($day);
            $forecast = $this->forecast();

            if ($entry->flow < Entry::PERIOD_FLOW || $forecast->periodAt($day)) {
                return $message;
            }

            foreach ($forecast->periods as $span) {
                if (! $span->isOngoing() && $day > $span->end && $day - $span->end <= self::JOIN_GAP) {
                    $this->changePeriod($span->id, ['ends_on' => Day::toString($day)]);

                    return 'Saved. Period now ends '.Day::short($day);
                }
            }

            foreach ($forecast->periods as $span) {
                if ($day < $span->start && $span->start - $day <= self::JOIN_GAP) {
                    $this->changePeriod($span->id, ['starts_on' => Day::toString($day)]);

                    return 'Saved. Period now starts '.Day::short($day);
                }
            }

            $this->createPeriod($day, $day === $this->today ? null : $day);

            return 'Saved. New period started '.Day::short($day);
        });
    }

    public function startPeriod(int $day, int $flow = 0): string
    {
        $forecast = $this->forecast();

        if ($forecast->active || ! in_array($day, $forecast->startOptions(), true)) {
            throw ValidationException::withMessages(['day' => 'Pick a day in the last week, after your last period.']);
        }

        return DB::transaction(function () use ($day, $flow) {
            $this->createPeriod($day, null);

            if ($flow > 0) {
                $entry = $this->user->entry($day);
                $this->putEntry($day, new Entry($flow, $entry->pain, $entry->relief, $entry->symptoms, $entry->moods, $entry->note));
            }

            return 'Period started '.$this->dayName($day);
        });
    }

    /**
     * Adds periods that have already ended, such as ones from before someone started using Ebb. All are added, or none.
     *
     * @param  list<array{0: int, 1: int}>  $ranges  first and last day of each period
     */
    public function addPeriods(array $ranges): string
    {
        usort($ranges, fn (array $a, array $b) => $a[0] <=> $b[0]);
        $forecast = $this->forecast();

        foreach ($ranges as $i => [$start, $end]) {
            if ($start > $end || $end >= $this->today) {
                throw ValidationException::withMessages(['periods' => 'Pick days before today.']);
            }

            $previous = $ranges[$i - 1] ?? null;
            if (! $forecast->isFree($start, $end) || ($previous && $start <= $previous[1] + 1)) {
                throw ValidationException::withMessages(['periods' => Day::range($start, $end).' is too close to another period. Leave at least one day between periods.']);
            }
        }

        DB::transaction(function () use ($ranges) {
            foreach ($ranges as [$start, $end]) {
                $this->createPeriod($start, $end);
            }
        });

        return count($ranges) === 1
            ? 'Period added: '.Day::range($ranges[0][0], $ranges[0][1])
            : count($ranges).' periods added';
    }

    /**
     * Adds the periods and days from an export. Anything already logged for the same dates stays as it is.
     *
     * @param  list<array{start: int, end: ?int, note: ?string}>  $periods  in date order
     * @param  array<int, Entry>  $days  in date order
     */
    public function import(array $periods, array $days): string
    {
        $before = $this->forecast();
        $logged = $this->user->dayLogs()->pluck('day')->flip();
        $addedPeriods = 0;
        $addedDays = 0;

        DB::transaction(function () use ($periods, $days, $before, $logged, &$addedPeriods, &$addedDays) {
            foreach ($periods as $i => ['start' => $start, 'end' => $end, 'note' => $note]) {
                $next = $periods[$i + 1]['start'] ?? null;
                $latest = $next === null && ($before->last === null || $before->last->start < $start);
                if ($end === null && ! ($latest && $this->today - $start < self::ONGOING_DAYS)) {
                    $end = min($start + $before->period - 1, $this->today, ($next ?? PHP_INT_MAX) - 1);
                }
                if ($before->isFree($start, $end ?? $this->today)) {
                    $this->createPeriod($start, $end, $note);
                    $addedPeriods++;
                }
            }

            $forecast = $this->forecast();
            foreach ($days as $day => $entry) {
                if ($logged->has(Day::toString($day))) {
                    continue;
                }
                if ($entry->flow >= Entry::PERIOD_FLOW && ! $forecast->periodAt($day)) {
                    $this->saveDay($day, $entry);
                } else {
                    $this->putEntry($day, $entry);
                }
                $addedDays++;
            }
        });

        $skipped = count($periods) - $addedPeriods + count($days) - $addedDays;
        if ($addedPeriods + $addedDays === 0) {
            return $skipped === 0 ? 'That file has nothing to import' : 'Everything in that file is already in Ebb';
        }

        return 'Imported '.Day::plural($addedPeriods, 'period').' and '.Day::plural($addedDays, 'day')
            .($skipped > 0 ? ". Skipped {$skipped} already in Ebb" : '');
    }

    /**
     * Logs a whole period at once: flow for each day, symptoms and moods for every day, and a note for the period.
     *
     * Symptoms and moods are added to or removed from every day. Days keep anything else they had.
     *
     * @param  array<int, int>  $flows  flow level by day
     * @param  array{add: list<string>, remove: list<string>}  $symptoms
     * @param  array{add: list<string>, remove: list<string>}  $moods
     */
    public function logPeriod(Period $period, array $flows, array $symptoms, array $moods, ?string $note): string
    {
        $span = $period->toSpan();
        $days = range($span->start, $span->endOr($this->today));

        if (array_diff(array_keys($flows), $days) !== []) {
            throw ValidationException::withMessages(['flows' => 'Flow can only be logged for days in this period.']);
        }

        DB::transaction(function () use ($period, $days, $flows, $symptoms, $moods, $note) {
            foreach ($days as $day) {
                $entry = $this->user->entry($day);
                $updated = new Entry(
                    $flows[$day] ?? $entry->flow,
                    $entry->pain,
                    $entry->relief,
                    self::adjust($entry->symptoms, $symptoms, Entry::SYMPTOMS),
                    self::adjust($entry->moods, $moods, Entry::MOODS),
                    $entry->note,
                );
                if ($updated != $entry) {
                    $this->putEntry($day, $updated);
                }
            }

            $note = $note === null || trim($note) === '' ? null : trim($note);
            if ($note !== $period->note) {
                $this->undo->period($period);
                $period->update(['note' => $note]);
            }
        });

        return 'Period log saved';
    }

    public function endPeriod(int $day): string
    {
        $forecast = $this->forecast();

        if (! in_array($day, $forecast->endOptions(), true)) {
            throw ValidationException::withMessages(['day' => 'Pick a day between the first day of this period and today.']);
        }

        $this->moveDates($forecast->last, $forecast->last->start, $day);

        return 'Period ended '.$this->dayName($day);
    }

    /**
     * Moves a period's first and last days. Flow logged on days the period no longer covers is cleared.
     */
    public function updatePeriod(Period $period, int $start, ?int $end): string
    {
        $forecast = $this->forecast();
        $span = $period->toSpan();
        $bounds = $forecast->editBounds($span);

        $valid = $start >= $bounds['min_start']
            && $start <= ($end ?? $this->today)
            && ($end ?? $this->today) <= $bounds['max_end']
            && ($end !== null || $span->isOngoing());

        if (! $valid) {
            throw ValidationException::withMessages(['starts_on' => 'Those dates overlap another period or go past today.']);
        }

        $this->moveDates($span, $start, $end);

        return 'Period dates updated';
    }

    public function removePeriod(Period $period): string
    {
        $span = $period->toSpan();

        DB::transaction(function () use ($period, $span) {
            $this->clearFlow(range($span->start, $span->endOr($this->today)));
            $this->undo->period($period);
            $period->delete();
        });

        return 'Period removed';
    }

    /**
     * @param  list<string>  $current
     * @param  array{add: list<string>, remove: list<string>}  $change
     * @param  list<string>  $order  the order the choices appear in
     * @return list<string>
     */
    private static function adjust(array $current, array $change, array $order): array
    {
        $kept = array_diff(array_unique([...$current, ...$change['add']]), $change['remove']);

        return array_values(array_filter($order, fn (string $choice) => in_array($choice, $kept, true)));
    }

    private function moveDates(Span $span, int $start, ?int $end): void
    {
        DB::transaction(function () use ($span, $start, $end) {
            $kept = range($start, $end ?? $this->today);
            $this->clearFlow(array_diff(range($span->start, $span->endOr($this->today)), $kept));
            $this->changePeriod($span->id, [
                'starts_on' => Day::toString($start),
                'ends_on' => $end === null ? null : Day::toString($end),
            ]);
        });
    }

    /** @param  iterable<int>  $days */
    private function clearFlow(iterable $days): void
    {
        foreach ($days as $day) {
            $entry = $this->user->entry($day);
            if ($entry->flow > 0) {
                $this->putEntry($day, new Entry(0, $entry->pain, $entry->relief, $entry->symptoms, $entry->moods, $entry->note));
            }
        }
    }

    private function putEntry(int $day, Entry $entry): void
    {
        $date = Day::toString($day);
        $log = $this->user->dayLogs()->where('day', $date)->first();
        $this->undo->day($log, $date);

        if ($entry->flow === 0 && ! $entry->hasDetails() && ! $entry->relief) {
            $log?->delete();

            return;
        }

        $log ??= new DayLog(['day' => $date]);
        $log->user()->associate($this->user);
        $log->fill($entry->toArray())->save();
    }

    /** @param  array<string, ?string>  $changes */
    private function changePeriod(int $id, array $changes): void
    {
        $period = $this->user->periods()->findOrFail($id);
        $this->undo->period($period);
        $period->update($changes);
    }

    private function createPeriod(int $start, ?int $end, ?string $note = null): void
    {
        $period = $this->user->periods()->create([
            'starts_on' => Day::toString($start),
            'ends_on' => $end === null ? null : Day::toString($end),
            'note' => $note,
        ]);
        $this->undo->newPeriod($period);
    }

    private function forecast(): Forecast
    {
        return $this->user->forecast($this->today);
    }

    private function dayName(int $day): string
    {
        return $day === $this->today ? 'today' : Day::short($day);
    }
}
