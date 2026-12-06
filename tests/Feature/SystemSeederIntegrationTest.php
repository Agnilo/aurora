<?php

namespace Tests\Feature;

use Database\Seeders\CoreSeedData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class SystemSeederIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_combined_catalog_installs_without_user_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $data = CoreSeedData::read();
        $badges = json_decode(file_get_contents(database_path('data/badge-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        $mascot = json_decode(file_get_contents(database_path('data/mascot-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        $translations = json_decode(file_get_contents(database_path('data/translation-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data + $badges + $mascot + $translations as $table => $rows) {
            $this->assertDatabaseCount($table, count($rows));
            foreach ($rows as $row) {
                if ($table === 'coin_reward_settings') {
                    unset($row['created_at']);
                }
                $this->assertDatabaseHas($table, $row);
            }
        }
        foreach ($badges['badges'] as $badge) {
            $this->assertSame(file_get_contents(database_path('data/badge-icons/' . $badge['key'] . '.png')), Storage::disk('public')->get($badge['icon_path']));
        }
        foreach (['users', 'model_has_roles', 'model_has_permissions', 'goals', 'tasks', 'habits', 'badge_user', 'points_log', 'user_coin_awards', 'user_assessments', 'user_mascot_items'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        $this->assertSame('ok', DB::selectOne('PRAGMA integrity_check')->integrity_check);
    }

    public function test_combined_reseed_preserves_configuration_and_user_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        DB::table('badges')->where('key', 'task_first')->update(['active' => false, 'name' => 'Custom badge']);
        DB::table('coin_reward_settings')->where('key', 'goal_completed')->update(['coins' => 77]);
        DB::table('translations')->where('group', 'dashboard')->where('key', 'you_can')->where('language_code', 'lt')->update(['value' => 'Custom translation']);
        DB::table('users')->insert(['name' => 'Synthetic', 'email' => 'integration@example.test', 'password' => 'not-a-real-password']);
        $tables = array_merge(array_keys(CoreSeedData::read()), ['badge_categories', 'badges', 'mascot_items', 'mascot_character_defaults', 'translation_groups', 'translations', 'users', 'model_has_roles', 'model_has_permissions']);
        $snapshot = static function () use ($tables): array {
            $data = [];
            foreach ($tables as $table) {
                $rows = DB::table($table)->get()->map(static function ($row): string {
                    $values = (array) $row;
                    ksort($values);
                    return json_encode($values, JSON_THROW_ON_ERROR);
                })->all();
                sort($rows, SORT_STRING);
                $data[$table] = $rows;
            }
            return $data;
        };
        $before = $snapshot();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($before, $snapshot());
        $this->assertDatabaseCount('model_has_roles', 0);
        $this->assertDatabaseCount('model_has_permissions', 0);
    }

    public function test_badge_catalog_failure_rolls_back_core_installation(): void
    {
        DB::table('badge_categories')->insert(['key' => 'custom', 'label' => 'Custom']);
        $coins = DB::table('coin_reward_settings')->orderBy('key')->get()->toArray();
        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('Partial catalog must be rejected.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Partially configured badge catalog', $error->getMessage());
        }
        foreach (array_keys(CoreSeedData::read()) as $table) {
            if ($table !== 'coin_reward_settings') {
                $this->assertDatabaseCount($table, 0);
            }
        }
        $this->assertEquals($coins, DB::table('coin_reward_settings')->orderBy('key')->get()->toArray());
        $this->assertDatabaseCount('badge_categories', 1);
        $this->assertDatabaseCount('badges', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
