<?php

namespace Tests\Unit\Cycle;

use App\Cycle\Day;
use App\Cycle\DayKind;
use App\Cycle\Forecast;
use App\Cycle\Span;
use PHPUnit\Framework\TestCase;

class ForecastTest extends TestCase
{
    private int $today;

    protected function setUp(): void
    {
        $this->today = Day::fromDate('2026-12-31');
    }

    private function scenario(string $name, bool $showFertile = true): Forecast
    {
        return new Forecast(PrototypeScenario::build($name, $this->today)['periods'], $this->today, 28, 5, $showFertile);
    }

    public function test_it_averages_the_recent_cycles_and_periods(): void
    {
        $f = $this->scenario('between');

        $this->assertSame([29, 27, 30, 28, 29], $f->cycleLengths);
        $this->assertSame(29, $f->cycle);
        $this->assertSame(5, $f->period);
        $this->assertSame(27, $f->low);
        $this->assertSame(30, $f->high);
        $this->assertFalse($f->active);
        $this->assertSame($this->today + 3, $f->next);
    }

    public function test_it_uses_only_the_last_six_cycles(): void
    {
        $periods = [];
        $start = $this->today - 400;
        foreach ([40, 40, 40, 28, 28, 28, 28, 28, 28] as $length) {
            $periods[] = new Span($start, $start + 4);
            $start += $length;
        }

        $f = new Forecast($periods, $this->today, 28, 5);

        $this->assertSame([40, 28, 28, 28, 28, 28], $f->cycleLengths);
        $this->assertSame(30, $f->cycle);
    }

    public function test_it_falls_back_to_the_usual_lengths_without_history(): void
    {
        $f = new Forecast([new Span($this->today - 9, $this->today - 5)], $this->today, 31, 6);

        $this->assertSame(31, $f->cycle);
        $this->assertSame(6, $f->period, 'One ended period is not enough to replace the usual length.');
        $this->assertSame(29, $f->low);
        $this->assertSame(33, $f->high);
        $this->assertSame($this->today + 22, $f->next);
    }

    public function test_status_before_any_period(): void
    {
        $f = new Forecast([], $this->today, 28, 5);

        $this->assertSame([
            'label' => 'Welcome to Ebb',
            'title' => 'Ready when your period is',
            'subtitle' => 'Log the first day and Ebb will start estimating what comes next.',
        ], $f->status());
        $this->assertSame([], $f->comingUp());
        $this->assertSame([], $f->chartDays());
    }

    public function test_status_between_periods(): void
    {
        $f = $this->scenario('between');

        $this->assertSame([
            'label' => 'Cycle day 27',
            'title' => 'Period likely in 3 days',
            'subtitle' => 'Expected Fri 1 to Mon 4 Jan.',
        ], $f->status());
    }

    public function test_status_says_tomorrow_for_one_day(): void
    {
        $f = new Forecast([new Span($this->today - 27, $this->today - 23)], $this->today, 28, 5);

        $this->assertSame('Period likely tomorrow', $f->status()['title']);
    }

    public function test_status_during_a_period(): void
    {
        $f = $this->scenario('on period');

        $this->assertTrue($f->active);
        $this->assertSame([
            'label' => 'Cycle day 3',
            'title' => 'Day 3 of your period',
            'subtitle' => 'Yours usually lasts about 5 days.',
        ], $f->status());
    }

    public function test_status_when_due_within_the_usual_range(): void
    {
        $f = new Forecast([
            new Span($this->today - 86, $this->today - 82),
            new Span($this->today - 60, $this->today - 56),
            new Span($this->today - 30, $this->today - 26),
        ], $this->today, 28, 5);

        $this->assertSame(28, $f->cycle);
        $this->assertSame([
            'label' => 'Cycle day 31',
            'title' => 'Period due any day now',
            'subtitle' => 'Your cycles run 26 to 30 days, so this is on track.',
        ], $f->status());
    }

    public function test_status_when_late(): void
    {
        $f = $this->scenario('late');

        $this->assertSame([
            'label' => 'Cycle day 34',
            'title' => 'Period is 4 days late',
            'subtitle' => 'Expected around Sun 27 Dec. A late period now and then is common.',
        ], $f->status());
    }

    public function test_kind_of_each_day(): void
    {
        $f = $this->scenario('between');

        $this->assertSame(DayKind::Period, $f->kind($this->today - 26));
        $this->assertSame(DayKind::Period, $f->kind($this->today - 22));
        $this->assertSame(DayKind::Plain, $f->kind($this->today - 21));
        $this->assertSame(DayKind::Fertile, $f->kind($this->today - 16), 'Fertile window of the current cycle');
        $this->assertSame(DayKind::Fertile, $f->kind($this->today - 11));
        $this->assertSame(DayKind::Plain, $f->kind($this->today));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 3));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 7));
        $this->assertSame(DayKind::Plain, $f->kind($this->today + 8));
        $this->assertSame(DayKind::Fertile, $f->kind($this->today + 13));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 32), 'The cycle after next');
    }

    public function test_fertile_days_are_plain_when_hidden(): void
    {
        $f = $this->scenario('between', showFertile: false);

        $this->assertSame(DayKind::Plain, $f->kind($this->today + 13));
        $this->assertSame([['label' => 'Next period', 'value' => '1 to 4 Jan', 'tone' => 'period']], $f->comingUp());
    }

    public function test_a_period_going_on_now_is_predicted_to_its_usual_length(): void
    {
        $f = $this->scenario('on period');

        $this->assertSame(DayKind::Period, $f->kind($this->today));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 1));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 2));
        $this->assertSame(DayKind::Plain, $f->kind($this->today + 3));
    }

    public function test_a_late_period_is_predicted_from_tomorrow(): void
    {
        $f = $this->scenario('late');

        $this->assertSame(DayKind::Plain, $f->kind($this->today));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 1));
        $this->assertSame(DayKind::Predicted, $f->kind($this->today + 5));
        $this->assertSame(DayKind::Plain, $f->kind($this->today + 6));
    }

    public function test_coming_up_between_periods(): void
    {
        $this->assertSame([
            ['label' => 'Next period', 'value' => '1 to 4 Jan', 'tone' => 'period'],
            ['label' => 'Fertile window', 'value' => '13 to 18 Jan', 'tone' => 'fertile'],
        ], $this->scenario('between')->comingUp());
    }

    public function test_coming_up_lists_a_sooner_fertile_window_first(): void
    {
        $f = new Forecast([new Span($this->today - 10, $this->today - 6)], $this->today, 28, 5);

        $this->assertSame([
            ['label' => 'Fertile window', 'value' => '30 Dec to 4 Jan', 'tone' => 'fertile'],
            ['label' => 'Next period', 'value' => '16 to 20 Jan', 'tone' => 'period'],
        ], $f->comingUp());
    }

    public function test_coming_up_when_late(): void
    {
        $this->assertSame('Any day now', $this->scenario('late')->comingUp()[0]['value']);
    }

    public function test_chart_days(): void
    {
        $between = $this->scenario('between');
        $this->assertCount(29 + 5, $between->chartDays());
        $this->assertSame($this->today - 26, $between->chartDays()[0]);

        $this->assertCount(29, $this->scenario('on period')->chartDays());
        $this->assertCount(34, $this->scenario('late')->chartDays(), 'A late cycle runs to today');
    }

    public function test_start_options_are_the_last_week_after_the_last_period(): void
    {
        $none = new Forecast([], $this->today, 28, 5);
        $this->assertSame(range($this->today - 6, $this->today), $none->startOptions());

        $recent = new Forecast([new Span($this->today - 8, $this->today - 4)], $this->today, 28, 5);
        $this->assertSame(range($this->today - 3, $this->today), $recent->startOptions());

        $this->assertSame([], $this->scenario('on period')->startOptions());
    }

    public function test_end_options_run_from_the_period_start_to_today(): void
    {
        $this->assertSame(range($this->today - 2, $this->today), $this->scenario('on period')->endOptions());
        $this->assertSame([], $this->scenario('between')->endOptions());

        $long = new Forecast([new Span($this->today - 10)], $this->today, 28, 5);
        $this->assertSame(range($this->today - 6, $this->today), $long->endOptions());
    }

    public function test_edit_bounds_keep_a_clear_day_between_periods(): void
    {
        $f = new Forecast([
            $a = new Span($this->today - 60, $this->today - 56, 1),
            $b = new Span($this->today - 30, $this->today - 26, 2),
            $c = new Span($this->today - 2, null, 3),
        ], $this->today, 28, 5);

        $this->assertSame(['min_start' => $this->today - 90, 'max_end' => $this->today - 32], $f->editBounds($a));
        $this->assertSame(['min_start' => $this->today - 54, 'max_end' => $this->today - 4], $f->editBounds($b));
        $this->assertSame(['min_start' => $this->today - 24, 'max_end' => $this->today], $f->editBounds($c));
    }

    public function test_describe_a_day(): void
    {
        $f = $this->scenario('between');

        $this->assertSame('Cycle day 27', $f->describe($this->today));
        $this->assertSame('Cycle day 2, day 2 of period', $f->describe($this->today - 25));
        $this->assertSame('Cycle day 11, fertile window', $f->describe($this->today - 16));
        $this->assertSame('Period likely', $f->describe($this->today + 3));
        $this->assertSame('Fertile window', $f->describe($this->today + 13));
        $this->assertSame('Nothing expected', $f->describe($this->today + 9));
        $this->assertSame('Before your first logged period', $f->describe($this->today - 400));
    }

    public function test_a_range_is_free_only_with_a_clear_day_either_side_of_every_period(): void
    {
        $f = new Forecast([new Span($this->today - 20, $this->today - 16)], $this->today, 28, 5);

        $this->assertTrue($f->isFree($this->today - 30, $this->today - 22));
        $this->assertFalse($f->isFree($this->today - 30, $this->today - 21), 'Touches the first day');
        $this->assertFalse($f->isFree($this->today - 15, $this->today - 10), 'Touches the last day');
        $this->assertTrue($f->isFree($this->today - 14, $this->today - 10));
    }

    public function test_it_suggests_periods_before_the_first_one_logged(): void
    {
        $f = $this->scenario('between');

        $suggestions = $f->suggestions($this->today - 364);

        $this->assertCount(6, $suggestions, 'At most six, one usual cycle apart');
        $this->assertEquals(new Span($this->today - 343, $this->today - 339), $suggestions[0]);
        $this->assertEquals(new Span($this->today - 198, $this->today - 194), $suggestions[5]);
        $this->assertCount(2, $f->suggestions($this->today - 230), 'None before the given day');
    }

    public function test_it_suggests_a_period_missing_from_a_long_gap(): void
    {
        $f = new Forecast([new Span($this->today - 90, $this->today - 86), new Span($this->today - 32, $this->today - 28)], $this->today, 28, 5);

        $this->assertEquals(
            [new Span($this->today - 61, $this->today - 57)],
            $f->suggestions($this->today - 100),
        );
    }

    public function test_one_late_cycle_is_not_a_missing_period(): void
    {
        $f = new Forecast([new Span($this->today - 80, $this->today - 76), new Span($this->today - 39, $this->today - 35)], $this->today, 28, 5);

        $this->assertSame([], $f->suggestions($this->today - 80), 'A 41 day gap rounds to one cycle');
    }

    public function test_suggestions_skip_dismissed_days_and_never_reach_today(): void
    {
        $f = new Forecast([new Span($this->today - 4, $this->today - 1)], $this->today, 28, 5);
        $dismissed = [Day::toString($this->today - 32)];

        $this->assertEquals([new Span($this->today - 60, $this->today - 56)], $f->suggestions($this->today - 60, $dismissed));
        $this->assertSame([], (new Forecast([], $this->today, 28, 5))->suggestions($this->today - 300));
    }

    public function test_the_median_cycle_ignores_one_missed_log(): void
    {
        $f = new Forecast([
            new Span($this->today - 140, $this->today - 136),
            new Span($this->today - 112, $this->today - 108),
            new Span($this->today - 84, $this->today - 80),
            new Span($this->today - 28, $this->today - 24),
        ], $this->today, 40, 5);

        $this->assertEquals([new Span($this->today - 56, $this->today - 52)], $f->suggestions($this->today - 140));
    }

    public function test_suggestions_follow_the_logged_cycle_and_period_lengths(): void
    {
        $periods = [];
        foreach ([128, 96, 64, 32] as $daysAgo) {
            $periods[] = new Span($this->today - $daysAgo, $this->today - $daysAgo + 6);
        }

        $suggestions = (new Forecast($periods, $this->today, 28, 5))->suggestions($this->today - 200);

        $this->assertEquals([
            new Span($this->today - 192, $this->today - 186),
            new Span($this->today - 160, $this->today - 154),
        ], $suggestions, 'Every 32 days and 7 days long, not the usual 28 and 5');
    }
}
