<?php

namespace App\Cycle;

/** A logged period. A null end means the period is still going. */
final readonly class Span
{
    public function __construct(
        public int $start,
        public ?int $end = null,
        public ?int $id = null,
    ) {}

    public function isOngoing(): bool
    {
        return $this->end === null;
    }

    public function endOr(int $today): int
    {
        return $this->end ?? $today;
    }

    public function contains(int $day, int $today): bool
    {
        return $day >= $this->start && $day <= $this->endOr($today);
    }
}
