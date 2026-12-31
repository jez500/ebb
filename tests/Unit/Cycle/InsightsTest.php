<?php

namespace Tests\Unit\Cycle;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Cycle\Forecast;
use App\Cycle\Insights;
use App\Cycle\Span;
use PHPUnit\Framework\TestCase;

class InsightsTest extends TestCase
{
    private int $today;

    protected function setUp(): void
    {
        $this->today = Day::fromDate('2026-12-31');
    }

    private function between(): Insights
    {
        $data = PrototypeScenario::build('between', $this->today);

        return new Insights(new Forecast($data['periods'], $this->today, 28, 5), $data['logs']);
    }

    public function test_patterns_need_three_periods(): void
    {
        $two = new Forecast([new Span($this->today - 40, $this->today - 36), new Span($this->today - 12, $this->today - 8)], $this->today, 28, 5);

        $this->assertFalse((new Insights($two, []))->hasEnough());
        $this->assertTrue($this->between()->hasEnough());
    }

    public function test_summary_figures(): void
    {
        $insights = $this->between();

        $this->assertSame('Between 27 and 30', $insights->cycleRange());
        $this->assertSame('Usually 2 heavy days', $insights->heavyDays());
    }

    public function test_cycle_range_when_every_cycle_matches(): void
    {
        $f = new Forecast([
            new Span($this->today - 56, $this->today - 52),
            new Span($this->today - 28, $this->today - 24),
            new Span($this->today, null),
        ], $this->today, 28, 5);

        $this->assertSame('Always 28', (new Insights($f, []))->cycleRange());
    }

    public function test_cycle_rows_are_newest_first_and_scaled_to_the_longest(): void
    {
        $rows = $this->between()->cycles();

        $this->assertCount(6, $rows);
        $this->assertSame('5 Dec', $rows[0]['label']);
        $this->assertSame('Day 27', $rows[0]['length']);
        $this->assertSame('2026-12-05', $rows[0]['start']);
        $this->assertCount(27, $rows[0]['days']);
        $this->assertSame(['kind' => 'period', 'flow' => 2], $rows[0]['days'][0]);
        $this->assertSame('30 days', $rows[3]['length']);
        $this->assertSame(100.0, $rows[3]['width']);
        $this->assertSame(96.7, $rows[1]['width']);
        $this->assertSame('fertile', $rows[1]['days'][29 - 19]['kind']);
    }

    public function test_common_symptoms_around_each_period(): void
    {
        $this->assertSame([
            ['label' => 'Bloating', 'count' => 6, 'of' => 6],
            ['label' => 'Fatigue', 'count' => 6, 'of' => 6],
            ['label' => 'Cramps', 'count' => 5, 'of' => 6],
            ['label' => 'Headache', 'count' => 3, 'of' => 6],
        ], $this->between()->commonSymptoms());
    }

    public function test_doctor_report(): void
    {
        $insights = $this->between();
        $rows = $insights->report();

        $this->assertSame(['start' => '5 Dec', 'length' => '5', 'cycle' => 'Current', 'heaviest' => 'Heavy', 'pain' => 'Moderate'], $rows[0]);
        $this->assertSame(['start' => '6 Nov', 'length' => '5', 'cycle' => '29', 'heaviest' => 'Very heavy', 'pain' => 'Severe'], $rows[1]);
        $this->assertSame('15 Jul to 31 Dec 2026', $insights->reportRange());
    }

    public function test_report_marks_a_period_going_on_now(): void
    {
        $f = new Forecast([new Span($this->today - 1)], $this->today, 28, 5);

        $this->assertSame(['start' => '30 Dec', 'length' => 'Now', 'cycle' => 'Current', 'heaviest' => 'Not logged', 'pain' => 'None'], (new Insights($f, []))->report()[0]);
    }

    public function test_typical_flow_for_each_day_of_a_period(): void
    {
        $this->assertSame([2, 4, 4, 3, 1, 1], $this->between()->typicalFlows());
    }

    public function test_typical_flow_skips_periods_without_flow_and_the_current_one(): void
    {
        $f = new Forecast([new Span($this->today - 40, $this->today - 38), new Span($this->today - 1)], $this->today, 28, 5);

        $this->assertSame([], (new Insights($f, [$this->today - 1 => new Entry(flow: 3)]))->typicalFlows());
    }
}
