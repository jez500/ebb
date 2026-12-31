<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\SignInLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
        Notification::fake();
    }

    private function answers(array $overrides = []): array
    {
        return [
            'email' => 'Alex@Example.com',
            'last_period_start' => '2026-12-22',
            'usual_period' => 5,
            'usual_cycle' => 30,
            'timezone' => 'Europe/London',
            ...$overrides,
        ];
    }

    public function test_the_onboarding_screen_offers_three_months(): void
    {
        $this->get('/start')->assertInertia(fn (Assert $page) => $page->component('Onboarding')->where('earliest_month', '2026-10'));
    }

    public function test_onboarding_creates_the_account_and_first_period_then_emails_a_link(): void
    {
        $this->post('/start', $this->answers())->assertRedirect('/check-email');

        $user = User::sole();
        $this->assertSame('alex@example.com', $user->email);
        $this->assertSame(30, $user->usual_cycle);
        $this->assertSame('Europe/London', $user->timezone);
        $this->assertNull($user->email_verified_at);
        $this->assertSame([['2026-12-22', '2026-12-26']], $this->periodsOf($user));
        $this->assertGuest();
        Notification::assertSentTo($user, SignInLink::class);
    }

    public function test_a_recent_first_day_starts_a_period_that_is_still_going(): void
    {
        $this->post('/start', $this->answers(['last_period_start' => '2026-12-29']));

        $this->assertSame([['2026-12-29', null]], $this->periodsOf(User::sole()));
    }

    public function test_the_first_day_is_optional(): void
    {
        $this->post('/start', $this->answers(['last_period_start' => null]))->assertRedirect('/check-email');

        $this->assertSame([], $this->periodsOf(User::sole()));
    }

    public function test_answers_are_checked(): void
    {
        $this->post('/start', $this->answers(['last_period_start' => '2027-01-01']))->assertSessionHasErrors('last_period_start');
        $this->post('/start', $this->answers(['last_period_start' => '2026-09-30']))->assertSessionHasErrors('last_period_start');
        $this->post('/start', $this->answers(['usual_cycle' => 61]))->assertSessionHasErrors('usual_cycle');
        $this->post('/start', $this->answers(['usual_period' => 0]))->assertSessionHasErrors('usual_period');
        $this->post('/start', $this->answers(['timezone' => 'Mars/Base']))->assertSessionHasErrors('timezone');
        $this->assertSame(0, User::count());
    }

    public function test_an_existing_email_gets_a_link_and_keeps_its_data(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.com', 'usual_cycle' => 26]);

        $this->post('/start', $this->answers())->assertRedirect('/check-email');

        $this->assertSame(1, User::count());
        $this->assertSame(26, $user->fresh()->usual_cycle);
        $this->assertSame([], $this->periodsOf($user));
        Notification::assertSentTo($user, SignInLink::class);
    }
}
