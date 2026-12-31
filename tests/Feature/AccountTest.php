<?php

namespace Tests\Feature;

use App\Cycle\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    public function test_settings_change_one_toggle_at_a_time(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/settings', ['remind_daily' => true])->assertRedirect();

        $this->assertTrue($user->fresh()->remind_daily);
        $this->assertTrue($user->fresh()->discreet);
        $this->actingAs($user)->patch('/settings', ['discreet' => 'loud'])->assertSessionHasErrors('discreet');
    }

    public function test_deleting_the_account_removes_all_data_and_signs_out(): void
    {
        $user = User::factory()->create();
        $this->period($user, 20000, 20004);
        $this->log($user, 20000, new Entry(flow: 3));

        $this->actingAs($user)->delete('/account')->assertRedirect('/');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('periods', 0);
        $this->assertDatabaseCount('day_logs', 0);
    }
}
