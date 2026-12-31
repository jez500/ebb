<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
        $this->user = $this->withHistory(User::factory()->create());
        $this->actingAs($this->user);
    }

    public function test_today_between_periods(): void
    {
        $this->get('/today')->assertInertia(fn (Assert $page) => $page
            ->component('Today')
            ->where('date_label', 'Thursday 31 December')
            ->where('status.title', 'Period likely in 3 days')
            ->where('active', false)
            ->has('chart', 34)
            ->where('chart.0', ['kind' => 'period', 'flow' => 2, 'today' => false])
            ->where('chart.26.today', true)
            ->where('coming_up.0.value', '1 to 4 Jan')
            ->where('coming_up.1.label', 'Fertile window')
            ->has('start_options', 7)
            ->where('start_options.6', ['date' => '2026-12-31', 'weekday' => 'Today', 'number' => 31, 'label' => 'Thursday 31 December'])
            ->where('end_options', [])
            ->where('has_entry', false)
            ->where('vocab.flow.2', 'Light'));
    }

    public function test_today_uses_the_users_timezone(): void
    {
        $this->user->update(['timezone' => 'Pacific/Kiritimati']);

        $this->get('/today')->assertInertia(fn (Assert $page) => $page->where('date', '2027-01-01'));
    }

    public function test_today_during_a_period(): void
    {
        $user = $this->withHistory(User::factory()->create(), 'on period');

        $this->actingAs($user)->get('/today')->assertInertia(fn (Assert $page) => $page
            ->where('status.title', 'Day 3 of your period')
            ->where('active', true)
            ->where('in_period', true)
            ->where('period_start', '2026-12-29')
            ->has('end_options', 3));
    }

    public function test_today_with_no_history(): void
    {
        $this->actingAs(User::factory()->create())->get('/today')->assertInertia(fn (Assert $page) => $page
            ->where('status.title', 'Ready when your period is')
            ->where('chart', [])
            ->where('coming_up', []));
    }

    public function test_calendar_month(): void
    {
        $this->get('/calendar')->assertInertia(fn (Assert $page) => $page
            ->component('Calendar')
            ->where('title', 'December 2026')
            ->where('lead', 1)
            ->where('prev', '2026-11')
            ->where('next', '2027-01')
            ->where('picked', '2026-12-31')
            ->has('cells', 31)
            ->where('cells.4.kind', 'period')
            ->where('cells.4.label', 'Saturday 5 December, period, Light flow, has notes')
            ->where('cells.4.description', 'Cycle day 1, day 1 of period')
            ->where('cells.4.summary.0', ['label' => 'Flow', 'value' => 'Light'])
            ->where('cells.30.title', 'Today, 31 Dec')
            ->where('cells.30.log_title', 'Today')
            ->where('cells.29.log_title', 'Wednesday 30 Dec')
            ->has('periods', 1)
            ->where('periods', fn ($periods) => collect($periods)->first()['min_start'] === '2026-11-12'));
    }

    public function test_calendar_stays_within_its_range(): void
    {
        $this->get('/calendar?month=2027-03&day=2027-03-10')->assertInertia(fn (Assert $page) => $page
            ->where('title', 'March 2027')
            ->where('next', null)
            ->where('picked', '2027-03-10')
            ->where('cells.9.is_future', true)
            ->where('cells.0.kind', 'plain')
            ->where('cells.1.kind', 'predicted'));

        $this->get('/calendar?month=2026-01')->assertInertia(fn (Assert $page) => $page->where('prev', null));
        $this->get('/calendar?month=2025-12')->assertInertia(fn (Assert $page) => $page->where('title', 'December 2026'));
        $this->get('/calendar?month=nonsense')->assertInertia(fn (Assert $page) => $page->where('title', 'December 2026'));
    }

    public function test_insights(): void
    {
        $this->get('/insights')->assertInertia(fn (Assert $page) => $page
            ->component('Insights')
            ->where('enough', true)
            ->where('cycle', 29)
            ->where('period', 5)
            ->where('cycle_range', 'Between 27 and 30')
            ->where('heavy_days', 'Usually 2 heavy days')
            ->has('cycles', 6)
            ->where('common_symptoms.0', ['label' => 'Bloating', 'count' => 6, 'of' => 6]));
    }

    public function test_insights_wait_for_three_periods(): void
    {
        $this->actingAs(User::factory()->create())->get('/insights')->assertInertia(fn (Assert $page) => $page->where('enough', false));
    }

    public function test_doctor_report(): void
    {
        $this->get('/insights/report')->assertInertia(fn (Assert $page) => $page
            ->component('Report')
            ->where('range', '15 Jul to 31 Dec 2026')
            ->has('rows', 6)
            ->where('rows.0.cycle', 'Current'));
    }

    public function test_settings(): void
    {
        $this->get('/settings')->assertInertia(fn (Assert $page) => $page
            ->component('Settings')
            ->where('settings', ['remind_period' => true, 'remind_daily' => false, 'discreet' => true, 'show_fertile' => true]));
    }

    public function test_hiding_the_fertile_window_removes_it_everywhere(): void
    {
        $this->patch('/settings', ['show_fertile' => false])->assertRedirect();

        $this->get('/today')->assertInertia(fn (Assert $page) => $page->has('coming_up', 1)->where('show_fertile', false));
        $this->get('/calendar')->assertInertia(fn (Assert $page) => $page->where('cells.14.kind', 'plain'));
    }
}
