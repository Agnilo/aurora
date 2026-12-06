<?php

namespace Tests\Feature;

use Database\Seeders\CoreSeedData;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LookupSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class CoreSystemSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function rows(string $table): array
    {
        $rows = DB::table($table)->get()->map(static function ($row): array {
            $values = (array) $row;
            ksort($values);
            return $values;
        })->all();
        usort($rows, static fn(array $a, array $b): int => strcmp(json_encode($a), json_encode($b)));
        return $rows;
    }

    public function test_fresh_core_configuration_matches_snapshot(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (CoreSeedData::read() as $table => $rows) {
            foreach ($rows as &$row) {
                if ($table === 'coin_reward_settings') {
                    unset($row['created_at']);
                }
                ksort($row);
            }
            unset($row);
            $actual = $this->rows($table);
            if ($table === 'coin_reward_settings') {
                foreach ($actual as &$row) {
                    unset($row['created_at']);
                }
                unset($row);
            }
            $this->assertEqualsCanonicalizing($rows, $actual, $table);
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('model_has_roles', 0);
        $this->assertDatabaseCount('model_has_permissions', 0);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_reseed_preserves_modified_configuration(): void
    {
        $this->seed(DatabaseSeeder::class);
        DB::table('categories')->where('id', 1)->update(['color' => '#123456']);
        DB::table('xp_rules')->where('key', 'task_difficulty_low')->update(['xp' => 777]);
        DB::table('coin_reward_settings')->where('key', 'goal_completed')->update(['coins' => 99]);
        DB::table('languages')->where('code', 'en')->update(['is_active' => 0]);
        DB::table('assessment_questions')->where('id', 1)->update(['text' => 'Custom question']);
        DB::table('users')->insert(['name' => 'Synthetic', 'email' => 'core@example.test', 'password' => 'not-a-real-password']);
        $before = [];
        foreach (array_merge(array_keys(CoreSeedData::read()), ['users', 'model_has_roles', 'model_has_permissions']) as $table) {
            $before[$table] = $this->rows($table);
        }
        $this->seed(DatabaseSeeder::class);
        foreach ($before as $table => $rows) {
            $this->assertSame($rows, $this->rows($table), $table);
        }
    }

    public function test_role_seed_does_not_elevate_existing_user(): void
    {
        DB::table('users')->insert(['name' => 'Synthetic', 'email' => 'role@example.test', 'password' => 'not-a-real-password']);
        $this->seed(RolePermissionSeeder::class);
        $this->assertDatabaseCount('roles', 1);
        $this->assertDatabaseCount('permissions', 3);
        $this->assertDatabaseCount('role_has_permissions', 3);
        $this->assertDatabaseCount('model_has_roles', 0);
        $this->assertDatabaseCount('model_has_permissions', 0);
    }

    public function test_partial_lookup_group_is_not_overwritten(): void
    {
        DB::table('categories')->insert(['name' => 'Custom', 'color' => '#123456', 'order' => 1]);
        try {
            $this->seed(LookupSeeder::class);
            $this->fail('Partial group must be rejected.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Partially configured seed group', $error->getMessage());
        }
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseHas('categories', ['name' => 'Custom', 'color' => '#123456']);
        $this->assertDatabaseCount('goal_statuses', 0);
    }
}
