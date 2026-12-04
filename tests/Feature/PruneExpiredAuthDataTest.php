<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PruneExpiredAuthDataTest extends TestCase
{
    use RefreshDatabase;

    private function seedRecords(): void
    {
        config([
            'session.driver' => 'database',
            'session.connection' => null,
            'session.table' => 'sessions',
            'session.lifetime' => 120,
            'auth.passwords.users.driver' => 'database',
            'auth.passwords.users.connection' => null,
            'auth.passwords.users.table' => 'password_reset_tokens',
            'auth.passwords.users.expire' => 60,
        ]);
        $this->travelTo(now()->startOfSecond());
        foreach (['expired' => 121, 'active' => 30, 'boundary' => 120] as $id => $age) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => null,
                'payload' => 'test',
                'last_activity' => now()->subMinutes($age)->getTimestamp(),
            ]);
        }
        foreach (['expired' => 61, 'active' => 30, 'boundary' => 60] as $id => $age) {
            DB::table('password_reset_tokens')->insert([
                'email' => $id . '@example.test',
                'token' => 'test-token',
                'created_at' => now()->subMinutes($age),
            ]);
        }
    }

    public function test_preview_does_not_remove_records(): void
    {
        $this->seedRecords();
        $this->artisan('aurora:privacy:prune-auth', ['--dry-run' => true])
            ->expectsOutput('Would delete sessions: 1')
            ->expectsOutput('Would delete password reset tokens: 1')
            ->assertSuccessful();
        $this->assertDatabaseCount('sessions', 3);
        $this->assertDatabaseCount('password_reset_tokens', 3);
    }

    public function test_only_expired_records_are_deleted_and_repeated_runs_are_safe(): void
    {
        $this->seedRecords();
        $user = $this->onboardedUser();
        $this->artisan('aurora:privacy:prune-auth')->assertSuccessful();
        $this->assertDatabaseMissing('sessions', ['id' => 'expired']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'expired@example.test']);
        foreach (['active', 'boundary'] as $id) {
            $this->assertDatabaseHas('sessions', ['id' => $id]);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $id . '@example.test']);
        }
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->artisan('aurora:privacy:prune-auth')
            ->expectsOutput('Deleted sessions: 0')
            ->expectsOutput('Deleted password reset tokens: 0')
            ->assertSuccessful();
    }

    public function test_non_database_session_driver_is_not_pruned(): void
    {
        $this->seedRecords();
        config(['session.driver' => 'array']);
        $this->artisan('aurora:privacy:prune-auth')->assertSuccessful();
        $this->assertDatabaseCount('sessions', 3);
        $this->assertDatabaseCount('password_reset_tokens', 2);
    }

    public function test_invalid_config_prevents_deletion(): void
    {
        $this->seedRecords();
        config(['auth.passwords.users.expire' => 0]);
        $this->artisan('aurora:privacy:prune-auth')->assertFailed();
        $this->assertDatabaseCount('sessions', 3);
        $this->assertDatabaseCount('password_reset_tokens', 3);
    }
}
