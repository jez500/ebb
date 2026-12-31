<?php

namespace Tests\Feature\Cycle;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Cycle\Journal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    private User $user;

    private int $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
        $this->t = $this->today();
        $this->user = User::factory()->create();
    }

    private function journal(): Journal
    {
        return Journal::for($this->user);
    }

    private function d(int $offset): string
    {
        return Day::toString($this->t + $offset);
    }

    public function test_saving_a_day_without_period_flow_changes_no_period(): void
    {
        $message = $this->journal()->saveDay($this->t, new Entry(flow: 1, symptoms: ['Cramps']));

        $this->assertSame('Saved for today', $message);
        $this->assertSame([], $this->periodsOf($this->user));
        $this->assertSame(['Cramps'], $this->user->entry($this->t)->symptoms);
    }

    public function test_light_flow_today_starts_a_period_that_is_still_going(): void
    {
        $message = $this->journal()->saveDay($this->t, new Entry(flow: 2));

        $this->assertSame('Saved. New period started 31 Dec', $message);
        $this->assertSame([[$this->d(0), null]], $this->periodsOf($this->user));
    }

    public function test_light_flow_on_a_past_day_starts_a_one_day_period(): void
    {
        $this->journal()->saveDay($this->t - 10, new Entry(flow: 3));

        $this->assertSame([[$this->d(-10), $this->d(-10)]], $this->periodsOf($this->user));
    }

    public function test_flow_up_to_two_days_after_a_period_extends_its_end(): void
    {
        $this->period($this->user, $this->t - 10, $this->t - 6);

        $message = $this->journal()->saveDay($this->t - 4, new Entry(flow: 2));

        $this->assertSame('Saved. Period now ends 27 Dec', $message);
        $this->assertSame([[$this->d(-10), $this->d(-4)]], $this->periodsOf($this->user));
    }

    public function test_flow_up_to_two_days_before_a_period_moves_its_start(): void
    {
        $this->period($this->user, $this->t - 10, $this->t - 6);

        $message = $this->journal()->saveDay($this->t - 12, new Entry(flow: 4));

        $this->assertSame('Saved. Period now starts 19 Dec', $message);
        $this->assertSame([[$this->d(-12), $this->d(-6)]], $this->periodsOf($this->user));
    }

    public function test_flow_three_days_away_starts_a_separate_period(): void
    {
        $this->period($this->user, $this->t - 10, $this->t - 6);

        $this->journal()->saveDay($this->t - 3, new Entry(flow: 2));

        $this->assertSame([[$this->d(-10), $this->d(-6)], [$this->d(-3), $this->d(-3)]], $this->periodsOf($this->user));
    }

    public function test_flow_inside_a_period_changes_no_dates(): void
    {
        $this->period($this->user, $this->t - 10, $this->t - 6);

        $message = $this->journal()->saveDay($this->t - 8, new Entry(flow: 5));

        $this->assertSame('Saved for 23 Dec', $message);
        $this->assertSame([[$this->d(-10), $this->d(-6)]], $this->periodsOf($this->user));
    }

    public function test_future_days_cannot_be_logged(): void
    {
        $this->expectException(ValidationException::class);

        $this->journal()->saveDay($this->t + 1, new Entry(flow: 2));
    }

    public function test_an_empty_entry_removes_the_log(): void
    {
        $this->log($this->user, $this->t, new Entry(symptoms: ['Acne']));

        $this->journal()->saveDay($this->t, new Entry);

        $this->assertSame(0, $this->user->dayLogs()->count());
    }

    public function test_starting_a_period_records_the_optional_flow(): void
    {
        $this->log($this->user, $this->t - 1, new Entry(moods: ['Low']));

        $message = $this->journal()->startPeriod($this->t - 1, 3);

        $this->assertSame('Period started 30 Dec', $message);
        $this->assertSame([[$this->d(-1), null]], $this->periodsOf($this->user));
        $this->assertSame(3, $this->flowOn($this->user, $this->t - 1));
        $this->assertSame(['Low'], $this->user->entry($this->t - 1)->moods);
    }

    public function test_a_period_cannot_start_during_or_before_the_last_one(): void
    {
        $this->period($this->user, $this->t - 8, $this->t - 4);

        $this->expectException(ValidationException::class);

        $this->journal()->startPeriod($this->t - 5);
    }

    public function test_a_period_cannot_start_while_one_is_going_on(): void
    {
        $this->period($this->user, $this->t - 2);

        $this->expectException(ValidationException::class);

        $this->journal()->startPeriod($this->t);
    }

    public function test_ending_a_period_clears_flow_logged_after_the_last_day(): void
    {
        $this->period($this->user, $this->t - 4);
        foreach (range(-4, 0) as $o) {
            $this->log($this->user, $this->t + $o, new Entry(flow: 2, symptoms: $o === 0 ? ['Acne'] : []));
        }

        $message = $this->journal()->endPeriod($this->t - 2);

        $this->assertSame('Period ended 29 Dec', $message);
        $this->assertSame([[$this->d(-4), $this->d(-2)]], $this->periodsOf($this->user));
        $this->assertSame(2, $this->flowOn($this->user, $this->t - 2));
        $this->assertSame(0, $this->flowOn($this->user, $this->t - 1));
        $this->assertSame(0, $this->flowOn($this->user, $this->t));
        $this->assertSame(['Acne'], $this->user->entry($this->t)->symptoms, 'Other details stay.');
        $this->assertSame(4, $this->user->dayLogs()->count(), 'A log left empty is removed.');
    }

    public function test_ending_needs_a_period_going_on(): void
    {
        $this->period($this->user, $this->t - 8, $this->t - 4);

        $this->expectException(ValidationException::class);

        $this->journal()->endPeriod($this->t);
    }

    public function test_moving_period_dates_clears_flow_outside_them(): void
    {
        $period = $this->period($this->user, $this->t - 10, $this->t - 6);
        foreach (range(-10, -6) as $o) {
            $this->log($this->user, $this->t + $o, new Entry(flow: 3));
        }

        $this->journal()->updatePeriod($period, $this->t - 9, $this->t - 7);

        $this->assertSame([[$this->d(-9), $this->d(-7)]], $this->periodsOf($this->user));
        $this->assertSame(0, $this->flowOn($this->user, $this->t - 10));
        $this->assertSame(3, $this->flowOn($this->user, $this->t - 9));
        $this->assertSame(0, $this->flowOn($this->user, $this->t - 6));
    }

    public function test_period_dates_keep_a_clear_day_from_neighbours(): void
    {
        $this->period($this->user, $this->t - 40, $this->t - 36);
        $period = $this->period($this->user, $this->t - 10, $this->t - 6);

        $this->journal()->updatePeriod($period, $this->t - 34, $this->t - 6);
        $this->assertSame($this->d(-34), $period->fresh()->starts_on);

        $this->expectException(ValidationException::class);
        $this->journal()->updatePeriod($period, $this->t - 35, $this->t - 6);
    }

    public function test_period_dates_cannot_reach_past_today_or_reopen_an_ended_period(): void
    {
        $period = $this->period($this->user, $this->t - 10, $this->t - 6);

        foreach ([[$this->t - 10, $this->t + 1], [$this->t - 10, null], [$this->t - 5, $this->t - 6]] as [$start, $end]) {
            try {
                $this->journal()->updatePeriod($period, $start, $end);
                $this->fail('Expected the dates to be refused.');
            } catch (ValidationException) {
                $this->assertSame([[$this->d(-10), $this->d(-6)]], $this->periodsOf($this->user));
            }
        }
    }

    public function test_removing_a_period_clears_its_flow(): void
    {
        $period = $this->period($this->user, $this->t - 10, $this->t - 9);
        $this->log($this->user, $this->t - 10, new Entry(flow: 3, pain: 2));
        $this->log($this->user, $this->t - 9, new Entry(flow: 2));

        $this->assertSame('Period removed', $this->journal()->removePeriod($period));

        $this->assertSame([], $this->periodsOf($this->user));
        $this->assertSame(0, $this->flowOn($this->user, $this->t - 10));
        $this->assertSame(2, $this->user->entry($this->t - 10)->pain);
        $this->assertSame(1, $this->user->dayLogs()->count());
    }

    public function test_undo_reverses_each_kind_of_change(): void
    {
        $this->withHistory($this->user);
        $before = [$this->periodsOf($this->user), $this->user->dayLogs()->orderBy('day')->get(['day', 'flow', 'symptoms'])->toArray()];

        $changes = [
            fn (Journal $j) => $j->saveDay($this->t, new Entry(flow: 2)),
            fn (Journal $j) => $j->saveDay($this->t - 20, new Entry(flow: 3)),
            fn (Journal $j) => $j->startPeriod($this->t - 1, 4),
            fn (Journal $j) => $j->updatePeriod($this->user->periods()->orderByDesc('starts_on')->first(), $this->t - 25, $this->t - 24),
            fn (Journal $j) => $j->removePeriod($this->user->periods()->orderByDesc('starts_on')->first()),
        ];

        foreach ($changes as $change) {
            $journal = $this->journal();
            $change($journal);
            $journal->undo->restore($this->user);

            $this->assertSame($before, [$this->periodsOf($this->user), $this->user->dayLogs()->orderBy('day')->get(['day', 'flow', 'symptoms'])->toArray()]);
        }
    }

    public function test_adding_a_past_period(): void
    {
        $this->period($this->user, $this->t - 10, $this->t - 6);

        $this->assertSame('Period added: 13 to 17 Nov', $this->journal()->addPeriods([[$this->t - 48, $this->t - 44]]));

        $this->assertSame([[$this->d(-48), $this->d(-44)], [$this->d(-10), $this->d(-6)]], $this->periodsOf($this->user));
    }

    public function test_adding_several_past_periods_at_once(): void
    {
        $message = $this->journal()->addPeriods([[$this->t - 40, $this->t - 36], [$this->t - 70, $this->t - 66], [$this->t - 34, $this->t - 33]]);

        $this->assertSame('3 periods added', $message);
        $this->assertCount(3, $this->periodsOf($this->user));
    }

    public function test_past_periods_must_end_before_today_and_leave_a_clear_day(): void
    {
        $this->period($this->user, $this->t - 10, $this->t - 6);

        $refused = [
            [[$this->t - 4, $this->t]],
            [[$this->t - 15, $this->t - 11]],
            [[$this->t - 20, $this->t - 22]],
            [[$this->t - 40, $this->t - 36], [$this->t - 35, $this->t - 33]],
            [[$this->t - 60, $this->t - 56], [$this->t - 15, $this->t - 11]],
        ];
        foreach ($refused as $ranges) {
            try {
                $this->journal()->addPeriods($ranges);
                $this->fail('Expected the periods to be refused.');
            } catch (ValidationException) {
                $this->assertCount(1, $this->periodsOf($this->user), 'Nothing is added when any range is refused');
            }
        }
    }

    public function test_logging_a_whole_period(): void
    {
        $period = $this->period($this->user, $this->t - 10, $this->t - 8);
        $this->log($this->user, $this->t - 10, new Entry(flow: 2, pain: 2, symptoms: ['Acne', 'Cramps'], note: 'First day'));
        $this->log($this->user, $this->t - 9, new Entry(flow: 4, moods: ['Low']));

        $message = $this->journal()->logPeriod(
            $period,
            [$this->t - 9 => 5, $this->t - 8 => 1],
            ['add' => ['Fatigue', 'Cramps'], 'remove' => ['Acne']],
            ['add' => [], 'remove' => ['Low']],
            '  Heavier than usual ',
        );

        $this->assertSame('Period log saved', $message);
        $first = $this->user->entry($this->t - 10);
        $this->assertSame(2, $first->flow, 'Days without new flow keep theirs');
        $this->assertSame(2, $first->pain);
        $this->assertSame('First day', $first->note);
        $this->assertSame(['Cramps', 'Fatigue'], $first->symptoms);
        $this->assertSame(5, $this->flowOn($this->user, $this->t - 9));
        $this->assertSame([], $this->user->entry($this->t - 9)->moods);
        $this->assertSame(['Cramps', 'Fatigue'], $this->user->entry($this->t - 8)->symptoms);
        $this->assertSame('Heavier than usual', $period->fresh()->note);
    }

    public function test_a_period_log_only_covers_days_in_the_period(): void
    {
        $period = $this->period($this->user, $this->t - 10, $this->t - 8);

        $this->expectException(ValidationException::class);

        $this->journal()->logPeriod($period, [$this->t - 7 => 3], ['add' => [], 'remove' => []], ['add' => [], 'remove' => []], null);
    }

    public function test_undo_reverses_a_whole_period_log(): void
    {
        $period = $this->period($this->user, $this->t - 10, $this->t - 8);
        $this->log($this->user, $this->t - 10, new Entry(flow: 2));

        $journal = $this->journal();
        $journal->logPeriod($period, [$this->t - 10 => 4, $this->t - 9 => 3], ['add' => ['Cramps'], 'remove' => []], ['add' => [], 'remove' => []], 'Note');
        $journal->undo->restore($this->user);

        $this->assertSame(2, $this->flowOn($this->user, $this->t - 10));
        $this->assertSame([], $this->user->entry($this->t - 10)->symptoms);
        $this->assertSame(1, $this->user->dayLogs()->count());
        $this->assertNull($period->fresh()->note);
    }
}
