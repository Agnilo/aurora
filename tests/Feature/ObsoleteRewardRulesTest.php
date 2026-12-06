<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ObsoleteRewardRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class ObsoleteRewardRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_fresh_catalog_contains_only_supported_default_rules(): void
    {
        $this->assertSame(['task_difficulty_high', 'task_difficulty_low', 'task_difficulty_medium'], DB::table('xp_rules')->orderBy('key')->pluck('key')->all());
        $this->assertDatabaseCount('bonuses', 13);
        foreach (['focus_boost', 'general_bonuses_testas'] as $key) {
            $this->assertDatabaseMissing('bonuses', ['key' => $key]);
        }
        $this->assertDatabaseHas('bonuses', ['key' => 'streak_7', 'value' => 15]);
        $this->assertDatabaseHas('coin_reward_settings', ['key' => 'streak_7', 'coins' => 5]);
    }

    private function restoreOldRules(): void
    {
        foreach (['task_complete', 'milestone_complete', 'goal_complete', 'daily_streak'] as $key) {
            DB::table('xp_rules')->insert(['key' => $key, 'label' => $key, 'xp' => 10, 'active' => true]);
        }
        $context = DB::table('bonus_contexts')->where('key', 'general_bonuses')->value('id');
        foreach (['focus_boost', 'general_bonuses_testas'] as $key) {
            DB::table('bonuses')->insert(['key' => $key, 'label' => $key, 'type' => 'flat', 'value' => 22, 'active' => true, 'bonus_context_id' => $context]);
        }
    }

    public function test_cleanup_is_idempotent_and_preserves_existing_rewards_and_active_configuration(): void
    {
        $user = $this->onboardedUser();
        $user->gameDetails()->update(['coins' => 40, 'xp' => 55]);
        DB::table('user_coin_awards')->insert(['user_id' => $user->id, 'award_type' => 'task_completed', 'awardable_id' => 1, 'coins' => 40, 'awarded_at' => now()]);
        DB::table('points_log')->insert(['user_id' => $user->id, 'type' => 'streak', 'points' => 55, 'amount' => 55]);
        DB::table('xp_rules')->where('key', 'task_difficulty_low')->update(['xp' => 17]);
        $tables = ['xp_rules', 'bonuses', 'bonus_contexts', 'coin_reward_settings', 'user_game_details', 'user_coin_awards', 'points_log'];
        $snapshot = static function () use ($tables): array {
            $result = [];
            foreach ($tables as $table) {
                $result[$table] = DB::table($table)->orderBy($table === 'coin_reward_settings' ? 'key' : 'id')->get()->map(static fn($row): array => (array) $row)->all();
            }
            return $result;
        };
        $expected = $snapshot();
        $this->restoreOldRules();
        $this->seed(ObsoleteRewardRulesSeeder::class);
        $this->assertSame($expected, $snapshot());
        $this->seed(ObsoleteRewardRulesSeeder::class);
        $this->assertSame($expected, $snapshot());
    }

    public function test_repurposed_bonus_stops_cleanup_without_deleting_rules(): void
    {
        $this->restoreOldRules();
        $context = DB::table('bonus_contexts')->where('key', 'streak')->value('id');
        DB::table('bonuses')->where('key', 'focus_boost')->update(['bonus_context_id' => $context]);
        try {
            $this->seed(ObsoleteRewardRulesSeeder::class);
            $this->fail('Repurposed bonus must not be deleted.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('repurposed', $error->getMessage());
        }
        $this->assertDatabaseHas('xp_rules', ['key' => 'daily_streak']);
        $this->assertDatabaseHas('bonuses', ['key' => 'focus_boost']);
    }
}
