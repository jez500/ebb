<?php

namespace App\Cycle;

use App\Models\DayLog;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The state of each row a change touched, as it was before the change, so the change can be reversed.
 */
final class Undo
{
    /** @var array<int, array<string, mixed>|null> period id => attributes, or null when the change created it */
    private array $periods = [];

    /** @var array<string, array<string, mixed>|null> Y-m-d => attributes, or null when there was no log */
    private array $days = [];

    public function period(Period $period): void
    {
        if (! array_key_exists($period->id, $this->periods)) {
            $this->periods[$period->id] = $period->only(['starts_on', 'ends_on', 'note']);
        }
    }

    public function newPeriod(Period $period): void
    {
        $this->periods[$period->id] ??= null;
    }

    public function day(?DayLog $log, string $day): void
    {
        if (! array_key_exists($day, $this->days)) {
            $this->days[$day] = $log?->only(['flow', 'pain', 'relief', 'symptoms', 'moods', 'note']);
        }
    }

    public function isEmpty(): bool
    {
        return $this->periods === [] && $this->days === [];
    }

    /** @return array{periods: array<int, mixed>, days: array<string, mixed>} */
    public function toArray(): array
    {
        return ['periods' => $this->periods, 'days' => $this->days];
    }

    /** @param  array{periods: array<int, mixed>, days: array<string, mixed>}  $data */
    public static function fromArray(array $data): self
    {
        $undo = new self;
        $undo->periods = $data['periods'];
        $undo->days = $data['days'];

        return $undo;
    }

    public function restore(User $user): void
    {
        DB::transaction(function () use ($user) {
            foreach ($this->periods as $id => $before) {
                if ($before === null) {
                    $user->periods()->whereKey($id)->delete();

                    continue;
                }

                $period = $user->periods()->find($id) ?? tap(new Period, fn (Period $p) => $p->forceFill(['id' => $id, 'user_id' => $user->id]));
                $period->fill($before)->save();
            }

            foreach ($this->days as $day => $before) {
                if ($before === null) {
                    $user->dayLogs()->where('day', $day)->delete();
                } else {
                    $user->dayLogs()->updateOrCreate(['day' => $day], $before);
                }
            }
        });
    }
}
