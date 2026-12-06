<?php

namespace Tests\Feature;

use Database\Seeders\BadgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class BadgeCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_install_preserves_catalog_and_icon_bytes(): void
    {
        $data = json_decode(file_get_contents(database_path('data/badge-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->seed(BadgeSeeder::class);
        foreach ($data as $table => $rows) {
            $this->assertDatabaseCount($table, count($rows));
            foreach ($rows as $row) {
                $this->assertDatabaseHas($table, $row);
            }
        }
        foreach ($data['badges'] as $badge) {
            $this->assertSame(file_get_contents(database_path('data/badge-icons/' . $badge['key'] . '.png')), Storage::disk('public')->get($badge['icon_path']));
        }
        $this->assertDatabaseCount('badge_user', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_reseed_does_not_change_admin_edits_or_restore_deleted_badges(): void
    {
        $this->seed(BadgeSeeder::class);
        DB::table('badges')->where('key', 'task_first')->update(['active' => false, 'name' => 'Custom', 'icon_path' => 'badges/custom.png']);
        DB::table('badges')->where('key', 'goal_1')->delete();
        $this->seed(BadgeSeeder::class);
        $this->assertDatabaseCount('badges', 26);
        $this->assertDatabaseHas('badges', ['key' => 'task_first', 'active' => false, 'name' => 'Custom', 'icon_path' => 'badges/custom.png']);
        $this->assertDatabaseMissing('badges', ['key' => 'goal_1']);
    }

    public function test_partial_catalog_is_rejected_without_overwriting(): void
    {
        DB::table('badge_categories')->insert(['key' => 'custom', 'label' => 'Custom']);
        try {
            $this->seed(BadgeSeeder::class);
            $this->fail('Partial catalog must be rejected.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Partially configured badge catalog', $error->getMessage());
        }
        $this->assertDatabaseCount('badge_categories', 1);
        $this->assertDatabaseCount('badges', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_conflicting_icon_is_not_overwritten(): void
    {
        $data = json_decode(file_get_contents(database_path('data/badge-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        $path = $data['badges'][0]['icon_path'];
        Storage::disk('public')->put($path, 'existing content');
        try {
            $this->seed(BadgeSeeder::class);
            $this->fail('Conflicting icon must be rejected.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Different badge icon already exists', $error->getMessage());
        }
        $this->assertSame('existing content', Storage::disk('public')->get($path));
        $this->assertDatabaseCount('badges', 0);
        $this->assertDatabaseCount('badge_categories', 0);
    }
}
