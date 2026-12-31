<?php

namespace Tests\Feature;

use App\Cycle\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class PastPeriodsTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function noChange(): array
    {
        return ['add_symptoms' => [], 'remove_symptoms' => [], 'add_moods' => [], 'remove_moods' => []];
    }

    public function test_the_calendar_suggests_missing_periods(): void
    {
        $this->period($this->user, $this->today() - 32, $this->today() - 28);

        $this->get('/calendar?month=2026-11')->assertInertia(fn (Assert $page) => $page
            ->where('suggestions.5', ['start' => '2026-11-01', 'end' => '2026-11-05', 'range' => '1 to 5 Nov'])
            ->where('cells.0.suggestion', 5)
            ->where('cells.0.label', 'Sunday 1 November, possible past period')
            ->where('cells.5.suggestion', null)
            ->where('earliest', '2026-01-01')
            ->where('usual_period', 5)
            ->where('logged.0', ['start' => '2026-11-29', 'end' => '2026-12-03']));

        $this->get('/insights')->assertInertia(fn (Assert $page) => $page
            ->where('suggestion_count', 6)
            ->where('first_suggestion', '2026-06-14'));
    }

    public function test_accepting_a_suggestion_adds_the_period(): void
    {
        $this->period($this->user, $this->today() - 32, $this->today() - 28);

        $this->post('/periods/past', ['periods' => [['starts_on' => '2026-11-01', 'ends_on' => '2026-11-05']]])
            ->assertInertiaFlash('toast', ['message' => 'Period added: 1 to 5 Nov', 'undo' => true]);

        $this->assertSame([['2026-11-01', '2026-11-05'], ['2026-11-29', '2026-12-03']], $this->periodsOf($this->user));
        $this->get('/calendar?month=2026-11')->assertInertia(fn (Assert $page) => $page->where('cells.0.suggestion', null)->where('cells.0.kind', 'period'));
    }

    public function test_several_past_periods_save_together_with_one_undo(): void
    {
        $this->period($this->user, $this->today() - 32, $this->today() - 28);

        $this->post('/periods/past', ['periods' => [
            ['starts_on' => '2026-11-01', 'ends_on' => '2026-11-05'],
            ['starts_on' => '2026-10-04', 'ends_on' => '2026-10-08'],
        ]])->assertInertiaFlash('toast', ['message' => '2 periods added', 'undo' => true]);
        $this->assertCount(3, $this->periodsOf($this->user));

        $this->post('/undo');
        $this->assertCount(1, $this->periodsOf($this->user));
    }

    public function test_past_periods_are_checked(): void
    {
        $this->period($this->user, $this->today() - 32, $this->today() - 28);

        $this->post('/periods/past', ['periods' => [['starts_on' => '2026-11-25', 'ends_on' => '2026-11-28']]])->assertSessionHasErrors('periods');
        $this->post('/periods/past', ['periods' => [['starts_on' => '2026-12-30', 'ends_on' => '2026-12-31']]])->assertSessionHasErrors('periods');
        $this->post('/periods/past', ['periods' => [['starts_on' => '2026-11-05']]])->assertSessionHasErrors('periods.0.ends_on');
        $this->post('/periods/past', ['periods' => []])->assertSessionHasErrors('periods');
        $this->assertCount(1, $this->periodsOf($this->user));
    }

    public function test_dismissing_a_suggestion_hides_it(): void
    {
        $this->period($this->user, $this->today() - 32, $this->today() - 28);

        $this->post('/suggestions/dismissals', ['start' => '2026-11-01'])->assertInertiaFlash('toast', ['message' => 'Suggestion hidden', 'undo' => false]);

        $this->get('/calendar?month=2026-11')->assertInertia(fn (Assert $page) => $page
            ->where('cells.0.suggestion', null)
            ->where('suggestions', fn ($s) => ! collect($s)->contains('start', '2026-11-01')));
    }

    public function test_the_calendar_and_today_offer_the_whole_period_log(): void
    {
        $this->period($this->user, $this->today() - 60, $this->today() - 57);
        $this->log($this->user, $this->today() - 60, new Entry(flow: 3));
        $this->log($this->user, $this->today() - 59, new Entry(flow: 5));
        $current = $this->period($this->user, $this->today() - 1);
        $current->update(['note' => 'Started early']);
        $this->log($this->user, $this->today() - 1, new Entry(flow: 2, symptoms: ['Cramps']));

        $this->get('/calendar')->assertInertia(fn (Assert $page) => $page
            ->where("periods.{$current->id}.note", 'Started early')
            ->where("periods.{$current->id}.range", '30 to 31 Dec')
            ->where("periods.{$current->id}.typical_flows", [3, 5, 0, 0])
            ->where("periods.{$current->id}.days.0", ['date' => '2026-12-30', 'label' => 'Wed 30', 'long' => 'Wednesday 30 December', 'flow' => 2, 'symptoms' => ['Cramps'], 'moods' => []]));

        $this->get('/today')->assertInertia(fn (Assert $page) => $page->where('period.id', $current->id)->has('period.days', 2));
    }

    public function test_logging_a_whole_period_with_undo(): void
    {
        $period = $this->period($this->user, $this->today() - 10, $this->today() - 9);

        $this->put("/periods/{$period->id}/log", [
            ...$this->noChange(),
            'flows' => ['2026-12-21' => 4, '2026-12-22' => 2],
            'add_symptoms' => ['Cramps'],
            'note' => 'Painful',
        ])->assertInertiaFlash('toast', ['message' => 'Period log saved', 'undo' => true]);

        $this->assertSame(4, $this->flowOn($this->user, $this->today() - 10));
        $this->assertSame(['Cramps'], $this->user->entry($this->today() - 9)->symptoms);
        $this->assertSame('Painful', $period->fresh()->note);

        $this->post('/undo');
        $this->assertSame(0, $this->user->dayLogs()->count());
        $this->assertNull($period->fresh()->note);
    }

    public function test_whole_period_logs_are_validated(): void
    {
        $period = $this->period($this->user, $this->today() - 10, $this->today() - 9);

        $this->put("/periods/{$period->id}/log", [...$this->noChange(), 'flows' => ['2026-12-21' => 6]])->assertSessionHasErrors('flows.2026-12-21');
        $this->put("/periods/{$period->id}/log", [...$this->noChange(), 'flows' => [], 'add_moods' => ['Sleepy']])->assertSessionHasErrors('add_moods.0');
        $this->put("/periods/{$period->id}/log", [...$this->noChange(), 'flows' => ['2026-12-25' => 2]])->assertSessionHasErrors('flows');
        $this->put("/periods/{$period->id}/log", [...$this->noChange(), 'flows' => ['yesterday' => 2]])->assertSessionHasErrors('flows');
        $this->assertSame(0, $this->user->dayLogs()->count());
    }

    public function test_other_peoples_periods_cannot_be_logged(): void
    {
        $period = $this->period(User::factory()->create(), $this->today() - 10, $this->today() - 9);

        $this->put("/periods/{$period->id}/log", [...$this->noChange(), 'flows' => ['2026-12-21' => 3]])->assertNotFound();
    }
}
