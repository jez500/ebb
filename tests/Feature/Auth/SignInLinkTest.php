<?php

namespace Tests\Feature\Auth;

use App\Models\LoginLink;
use App\Models\User;
use App\Notifications\SignInLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SignInLinkTest extends TestCase
{
    use RefreshDatabase;

    private function requestLink(User $user): string
    {
        Notification::fake();
        $this->post('/sign-in', ['email' => $user->email])->assertRedirect('/check-email');

        $token = null;
        Notification::assertSentTo($user, SignInLink::class, function (SignInLink $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        return $token;
    }

    public function test_guests_see_the_welcome_screen_and_signed_in_people_go_to_today(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Welcome'));
        $this->get('/today')->assertRedirect('/');

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect('/today');
    }

    public function test_the_emailed_link_ignores_a_forged_host(): void
    {
        config(['app.url' => 'https://ebb.example.com']);
        $user = User::factory()->create();
        Notification::fake();

        $this->withHeaders(['X-Forwarded-Host' => 'evil.example'])->post('http://evil.example/sign-in', ['email' => $user->email]);

        Notification::assertSentTo($user, SignInLink::class, fn (SignInLink $n) => $n->toMail($user)->actionUrl === "https://ebb.example.com/sign-in/{$n->token}");
    }

    public function test_pages_behind_an_https_proxy_link_to_https(): void
    {
        $location = $this->get('/today', ['X-Forwarded-Proto' => 'https'])->headers->get('Location');

        $this->assertStringStartsWith('https://', $location);
    }

    public function test_a_known_email_gets_a_link_that_signs_in_once(): void
    {
        $user = User::factory()->create(['email' => 'sam@example.com']);
        $token = $this->requestLink($user);

        $this->get('/check-email')->assertInertia(fn (Assert $page) => $page->component('CheckEmail')->where('email', 'sam@example.com'));

        $this->get("/sign-in/{$token}")
            ->assertInertia(fn (Assert $page) => $page->component('ConfirmSignIn')->where('valid', true));
        $this->assertGuest();

        $this->post("/sign-in/{$token}")->assertRedirect('/today');
        $this->assertAuthenticatedAs($user);

        $this->delete('/session')->assertRedirect('/');
        $this->assertGuest();

        $this->post("/sign-in/{$token}")->assertRedirect("/sign-in/{$token}");
        $this->assertGuest();
        $this->get("/sign-in/{$token}")->assertInertia(fn (Assert $page) => $page->where('valid', false));
    }

    public function test_opening_the_link_does_not_use_it_up(): void
    {
        $user = User::factory()->create();
        $token = $this->requestLink($user);

        $this->get("/sign-in/{$token}");
        $this->get("/sign-in/{$token}");

        $this->post("/sign-in/{$token}")->assertRedirect('/today');
        $this->assertAuthenticatedAs($user);
    }

    public function test_links_expire_after_fifteen_minutes(): void
    {
        $user = User::factory()->create();
        $token = $this->requestLink($user);

        $this->travel(LoginLink::LIFETIME_MINUTES + 1)->minutes();

        $this->post("/sign-in/{$token}");
        $this->assertGuest();
    }

    public function test_an_unknown_email_gets_the_same_reply_and_no_email(): void
    {
        Notification::fake();

        $this->post('/sign-in', ['email' => 'nobody@example.com'])->assertRedirect('/check-email');

        Notification::assertNothingSent();
    }

    public function test_only_a_hash_of_the_token_is_stored(): void
    {
        $user = User::factory()->create();
        $token = $this->requestLink($user);

        $this->assertDatabaseMissing('login_links', ['token_hash' => $token]);
        $this->assertDatabaseHas('login_links', ['token_hash' => hash('sha256', $token)]);
    }

    public function test_signing_in_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $this->requestLink($user);

        $this->post("/sign-in/{$token}");

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_link_requests_are_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/sign-in', ['email' => $user->email])->assertRedirect();
        }

        $this->post('/sign-in', ['email' => $user->email])->assertTooManyRequests();
    }

    public function test_confirming_links_is_limited_per_address_not_shared_by_everyone(): void
    {
        foreach (range(1, 6) as $i) {
            $user = User::factory()->create();
            $token = $this->requestLink($user);
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post("/sign-in/{$token}")->assertRedirect('/today');
            $this->delete('/session');
        }
    }

    public function test_old_links_are_pruned(): void
    {
        $user = User::factory()->create();
        $this->requestLink($user);
        $this->travel(2)->days();
        $this->requestLink($user);

        $this->artisan('model:prune', ['--model' => LoginLink::class]);

        $this->assertSame(1, LoginLink::count());
    }
}
