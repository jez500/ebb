<?php

namespace App\Cycle;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * A calendar day as a whole number of days since 1970-01-01.
 *
 * The cycle rules add and compare days constantly, so plain integers keep them readable.
 */
final class Day
{
    private const SECONDS = 86400;

    public static function fromDate(DateTimeInterface|string $date): int
    {
        $date = is_string($date) ? CarbonImmutable::parse($date, 'UTC') : CarbonImmutable::instance($date);

        return intdiv(CarbonImmutable::create($date->year, $date->month, $date->day, 0, 0, 0, 'UTC')->getTimestamp(), self::SECONDS);
    }

    public static function toDate(int $day): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestampUTC($day * self::SECONDS);
    }

    public static function toString(int $day): string
    {
        return self::toDate($day)->format('Y-m-d');
    }

    public static function today(string $timezone): int
    {
        return self::fromDate(CarbonImmutable::now($timezone)->format('Y-m-d'));
    }

    /** "Thursday 31 December" */
    public static function long(int $day): string
    {
        return self::toDate($day)->format('l j F');
    }

    /** "Thu 31 Dec" */
    public static function mid(int $day): string
    {
        return self::toDate($day)->format('D j M');
    }

    /** "31 Dec" */
    public static function short(int $day): string
    {
        return self::toDate($day)->format('j M');
    }

    /** "3 to 7 Jan", or "29 Dec to 2 Jan" across months. */
    public static function range(int $from, int $to): string
    {
        if ($from === $to) {
            return self::short($from);
        }

        return (self::sameMonth($from, $to) ? self::toDate($from)->format('j') : self::short($from)).' to '.self::short($to);
    }

    /** "Sat 3 to Wed 7 Jan", or "Mon 29 Dec to Fri 2 Jan" across months. */
    public static function span(int $from, int $to): string
    {
        if ($from === $to) {
            return self::mid($from);
        }

        return (self::sameMonth($from, $to) ? self::toDate($from)->format('D j') : self::mid($from)).' to '.self::mid($to);
    }

    /** "4 Aug to 31 Dec 2026", with a year on both ends when they differ. */
    public static function rangeWithYear(int $from, int $to): string
    {
        $a = self::toDate($from);
        $b = self::toDate($to);

        if ($a->year !== $b->year) {
            return $a->format('j M Y').' to '.$b->format('j M Y');
        }

        return self::range($from, $to).' '.$b->year;
    }

    public static function plural(int $count, string $word): string
    {
        return $count.' '.$word.($count === 1 ? '' : 's');
    }

    private static function sameMonth(int $a, int $b): bool
    {
        return self::toDate($a)->format('Y-m') === self::toDate($b)->format('Y-m');
    }
}
