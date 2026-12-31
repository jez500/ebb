<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class LoggingTest extends TestCase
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

    private function entry(array $overrides = []): array
    {
        return ['flow' => 0, 'pain' => 0, 'relief' => false, 'symptoms' => [], 'moods' => [], 'note' => '', ...$overrides];
    }

    public function test_logging_a_day_confirms_with_undo(): void
    {
        $this->from('/today')
            ->put('/days/2026-12-31', $this->entry(['flow' => 3, 'pain' => 2, 'relief' => true, 'symptoms' => ['Cramps'], 'moods' => ['Low'], 'note' => ' Long day ']))
            ->assertRedirect('/today')
            ->assertInertiaFlash('toast', ['message' => 'Saved. New period started 31 Dec', 'undo' => true]);

        $entry = $this->user->entry($this->today());
        $this->assertSame(3, $entry->flow);
        $this->assertSame('Long day', $entry->note);
        $this->assertSame([['2026-12-31', null]], $this->periodsOf($this->user));
    }

    public function test_day_logs_are_validated(): void
    {
        $this->put('/days/2026-12-31', $this->entry(['flow' => 6]))->assertSessionHasErrors('flow');
        $this->put('/days/2026-12-31', $this->entry(['symptoms' => ['Hiccups']]))->assertSessionHasErrors('symptoms.0');
        $this->put('/days/2026-12-31', $this->entry(['moods' => ['Calm', 'Calm']]))->assertSessionHasErrors('moods.0');
        $this->put('/days/2027-01-01', $this->entry(['flow' => 2]))->assertSessionHasErrors('day');
        $this->assertSame(0, $this->user->dayLogs()->count());
    }

    public function test_undo_reverses_the_last_change(): void
    {
        $this->from('/today')->put('/days/2026-12-31', $this->entry(['flow' => 3]));

        $this->from('/today')->post('/undo')->assertRedirect('/today');

        $this->assertSame([], $this->periodsOf($this->user));
        $this->assertSame(0, $this->user->dayLogs()->count());
    }

    public function test_undo_works_once_and_only_for_a_short_time(): void
    {
        $this->put('/days/2026-12-30', $this->entry(['symptoms' => ['Acne']]));
        $this->post('/undo');
        $this->put('/days/2026-12-30', $this->entry(['symptoms' => ['Acne']]));
        $this->post('/undo');
        $this->post('/undo');
        $this->assertSame(0, $this->user->dayLogs()->count());

        $this->put('/days/2026-12-30', $this->entry(['symptoms' => ['Acne']]));
        $this->travel(3)->minutes();
        $this->post('/undo');
        $this->assertSame(1, $this->user->dayLogs()->count());
    }

    public function test_starting_and_ending_a_period(): void
    {
        $this->post('/periods', ['day' => '2026-12-29', 'flow' => 2])
            ->assertInertiaFlash('toast', ['message' => 'Period started 29 Dec', 'undo' => true]);
        $this->assertSame([['2026-12-29', null]], $this->periodsOf($this->user));

        $this->post('/periods/end', ['day' => '2026-12-31'])
            ->assertInertiaFlash('toast', ['message' => 'Period ended today', 'undo' => true]);
        $this->assertSame([['2026-12-29', '2026-12-31']], $this->periodsOf($this->user));
    }

    public function test_start_and_end_days_are_checked(): void
    {
        $this->post('/periods', ['day' => '2026-12-20'])->assertSessionHasErrors('day');
        $this->post('/periods/end', ['day' => '2026-12-31'])->assertSessionHasErrors('day');
        $this->assertSame([], $this->periodsOf($this->user));
    }

    public function test_editing_and_removing_a_period(): void
    {
        $period = $this->period($this->user, $this->today() - 10, $this->today() - 6);

        $this->patch("/periods/{$period->id}", ['starts_on' => '2026-12-20', 'ends_on' => '2026-12-26'])
            ->assertInertiaFlash('toast', ['message' => 'Period dates updated', 'undo' => true]);
        $this->assertSame([['2026-12-20', '2026-12-26']], $this->periodsOf($this->user));

        $this->patch("/periods/{$period->id}", ['starts_on' => '2026-12-20', 'ends_on' => '2027-01-02'])->assertSessionHasErrors('starts_on');

        $this->delete("/periods/{$period->id}")->assertInertiaFlash('toast', ['message' => 'Period removed', 'undo' => true]);
        $this->assertSame([], $this->periodsOf($this->user));

        $this->post('/undo');
        $this->assertSame([['2026-12-20', '2026-12-26']], $this->periodsOf($this->user));
    }

    public function test_other_peoples_periods_are_out_of_reach(): void
    {
        $other = User::factory()->create();
        $period = $this->period($other, $this->today() - 10, $this->today() - 6);

        $this->patch("/periods/{$period->id}", ['starts_on' => '2026-12-21', 'ends_on' => '2026-12-25'])->assertNotFound();
        $this->delete("/periods/{$period->id}")->assertNotFound();
        $this->assertSame([['2026-12-21', '2026-12-25']], $this->periodsOf($other));
    }
}
