<?php

namespace Tests\Unit\Cycle;

use App\Cycle\Day;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class DayTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
    }

    public function test_it_round_trips_dates(): void
    {
        $day = Day::fromDate('2026-12-31');

        $this->assertSame('2026-12-31', Day::toString($day));
        $this->assertSame($day + 1, Day::fromDate('2027-01-01'));
    }

    public function test_today_follows_the_users_timezone(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 12:00', 'UTC'));

        $this->assertSame(Day::fromDate('2026-12-31'), Day::today('UTC'));
        $this->assertSame(Day::fromDate('2027-01-01'), Day::today('Pacific/Auckland'));
        $this->assertSame(Day::fromDate('2026-12-31'), Day::today('America/Los_Angeles'));
    }

    public function test_it_words_days_and_ranges(): void
    {
        $d = Day::fromDate('2026-12-31');

        $this->assertSame('Thursday 31 December', Day::long($d));
        $this->assertSame('Thu 31 Dec', Day::mid($d));
        $this->assertSame('31 Dec', Day::short($d));
        $this->assertSame('31 Dec', Day::range($d, $d));
        $this->assertSame('27 to 31 Dec', Day::range($d - 4, $d));
        $this->assertSame('31 Dec to 4 Jan', Day::range($d, $d + 4));
        $this->assertSame('Fri 1 to Mon 4 Jan', Day::span($d + 1, $d + 4));
        $this->assertSame('Thu 31 Dec to Fri 1 Jan', Day::span($d, $d + 1));
        $this->assertSame('4 Aug to 31 Dec 2026', Day::rangeWithYear(Day::fromDate('2026-08-04'), $d));
        $this->assertSame('4 Aug 2026 to 1 Jan 2027', Day::rangeWithYear(Day::fromDate('2026-08-04'), $d + 1));
        $this->assertSame('1 day', Day::plural(1, 'day'));
        $this->assertSame('2 days', Day::plural(2, 'day'));
    }
}
