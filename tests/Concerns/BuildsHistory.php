<?php

namespace Tests\Concerns;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Models\Period;
use App\Models\User;
use Tests\Unit\Cycle\PrototypeScenario;

trait BuildsHistory
{
    /** Today in every feature test: Thursday 31 December 2026, at noon UTC. */
    protected function today(): int
    {
        return Day::fromDate('2026-12-31');
    }

    protected function freezeToday(): void
    {
        $this->travelTo(Day::toDate($this->today())->setTime(12, 0));
    }

    protected function withHistory(User $user, string $scenario = 'between'): User
    {
        $data = PrototypeScenario::build($scenario, $this->today());

        foreach ($data['periods'] as $span) {
            $this->period($user, $span->start, $span->end);
        }
        foreach ($data['logs'] as $day => $entry) {
            $this->log($user, $day, $entry);
        }

        return $user;
    }

    protected function period(User $user, int $start, ?int $end = null): Period
    {
        return $user->periods()->create([
            'starts_on' => Day::toString($start),
            'ends_on' => $end === null ? null : Day::toString($end),
        ]);
    }

    protected function log(User $user, int $day, Entry $entry): void
    {
        $user->dayLogs()->create(['day' => Day::toString($day), ...$entry->toArray()]);
    }

    /** @return list<array{0: string, 1: ?string}> */
    protected function periodsOf(User $user): array
    {
        return $user->periods()->orderBy('starts_on')->get()
            ->map(fn ($p) => [$p->starts_on, $p->ends_on])->all();
    }

    protected function flowOn(User $user, int $day): int
    {
        return $user->entry($day)->flow;
    }
}
