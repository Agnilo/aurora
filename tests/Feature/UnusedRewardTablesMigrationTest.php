<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UnusedRewardTablesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations-archive/2026_12_05_221823_drop_unused_reward_tables.php');
    }

    public function test_fresh_migrations_remove_only_unused_reward_tables(): void
    {
        $this->assertFalse(Schema::hasTable('apply_xp_rewards'));
        $this->assertFalse(Schema::hasTable('goal_bonuses'));

        foreach (['bonuses', 'bonus_contexts', 'xp_rules', 'points_log', 'levels', 'user_coin_awards', 'goals'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    public function test_rollback_restores_legacy_columns_and_empty_tables_can_be_removed_again(): void
    {
        $migration = $this->migration();
        $migration->down();

        $this->assertSame(
            ['id', 'created_at', 'updated_at'],
            Schema::getColumnListing('apply_xp_rewards')
        );
        $this->assertSame(
            ['id', 'condition_type', 'condition_value', 'bonus_xp', 'active', 'created_at', 'updated_at'],
            Schema::getColumnListing('goal_bonuses')
        );

        $migration->up();
        $this->assertFalse(Schema::hasTable('apply_xp_rewards'));
        $this->assertFalse(Schema::hasTable('goal_bonuses'));
    }

    public function test_nonempty_apply_xp_rewards_prevents_both_drops(): void
    {
        $migration = $this->migration();
        $migration->down();
        DB::table('apply_xp_rewards')->insert(['id' => 1]);

        $this->assertRefusesNonemptyTable($migration, 'apply_xp_rewards');
    }

    public function test_nonempty_goal_bonuses_prevents_both_drops(): void
    {
        $migration = $this->migration();
        $migration->down();
        DB::table('goal_bonuses')->insert([
            'condition_type' => 'legacy',
            'bonus_xp' => 10,
        ]);

        $this->assertRefusesNonemptyTable($migration, 'goal_bonuses');
    }

    private function assertRefusesNonemptyTable(Migration $migration, string $table): void
    {
        try {
            $migration->up();
            $this->fail('A non-empty table must not be dropped.');
        } catch (\RuntimeException $error) {
            $this->assertSame("Refusing to drop non-empty legacy table: {$table}", $error->getMessage());
        }

        $this->assertTrue(Schema::hasTable('apply_xp_rewards'));
        $this->assertTrue(Schema::hasTable('goal_bonuses'));
        $this->assertSame(1, DB::table($table)->count());
    }
}
