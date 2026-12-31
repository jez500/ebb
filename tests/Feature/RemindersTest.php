<?php

namespace Tests\Feature;

use App\Cycle\Day;
use App\Models\User;
use App\Notifications\DailyLogReminder;
use App\Notifications\PeriodReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class RemindersTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function at(string $time): void
    {
        $this->travelTo(Day::toDate($this->today())->setTimeFromTimeString($time));
    }

    public function test_the_daily_reminder_goes_at_8_pm_local_time(): void
    {
        $user = User::factory()->create(['remind_daily' => true, 'timezone' => 'America/New_York']);

        $this->at('20:00');
        $this->artisan('ebb:send-reminders');
        Notification::assertNothingSent();

        $this->at('01:00');
        $this->artisan('ebb:send-reminders');
        Notification::assertSentTo($user, DailyLogReminder::class);
    }

    public function test_the_period_reminder_goes_two_days_before_the_expected_start(): void
    {
        $user = User::factory()->create();
        $this->period($user, $this->today() - 26, $this->today() - 22);

        $this->at('09:00');
        $this->artisan('ebb:send-reminders');
        Notification::assertSentTo($user, PeriodReminder::class);
    }

    public function test_no_period_reminder_on_other_days_or_when_turned_off(): void
    {
        $user = User::factory()->create();
        $this->period($user, $this->today() - 25, $this->today() - 21);
        $off = User::factory()->create(['remind_period' => false]);
        $this->period($off, $this->today() - 26, $this->today() - 22);
        $unverified = User::factory()->unverified()->create();
        $this->period($unverified, $this->today() - 26, $this->today() - 22);

        $this->at('09:00');
        $this->artisan('ebb:send-reminders');

        Notification::assertNothingSent();
    }

    public function test_discreet_wording_hides_the_subject(): void
    {
        $discreet = User::factory()->make(['discreet' => true]);
        $plain = User::factory()->make(['discreet' => false]);

        $this->assertSame('You have a reminder', (new PeriodReminder)->toMail($discreet)->subject);
        $this->assertSame('Period likely in 2 days', (new PeriodReminder)->toMail($plain)->subject);
        $this->assertSame('You have a reminder', (new DailyLogReminder)->toMail($discreet)->subject);
    }
}
