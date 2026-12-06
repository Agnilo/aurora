<?php

namespace Tests\Feature;

use Database\Seeders\MascotCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

final class MascotCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_baseline_installs_current_catalog(): void
    {
        $this->assertDatabaseCount('mascot_items', 35);
        $this->seed(MascotCatalogSeeder::class);
        $data = json_decode(file_get_contents(database_path('data/mascot-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data as $table => $rows) {
            $this->assertDatabaseCount($table, count($rows));
            foreach ($rows as $row) {
                $this->assertDatabaseHas($table, $row);
            }
        }
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_mascot_items', 0);
        $this->assertDatabaseCount('user_mascots', 0);
    }

    public function test_reseed_preserves_admin_changes_and_purchases(): void
    {
        $this->seed(MascotCatalogSeeder::class);
        $user = \App\Models\User::factory()->create();
        DB::table('mascot_items')->where('id', 1)->update(['price' => 17, 'active' => false]);
        DB::table('user_mascot_items')->insert(['user_id' => $user->id, 'mascot_item_id' => 1, 'price_paid' => 17]);
        DB::table('mascot_character_defaults')->where('character', 'male')->where('slot', 'top')->update(['item_key' => 'default']);
        $before = $this->snapshot();
        $this->seed(MascotCatalogSeeder::class);
        $this->assertEquals($before, $this->snapshot());
    }

    public function test_modified_legacy_catalog_is_not_replaced(): void
    {
        DB::table('mascot_items')->where('id', 1)->update(['price' => 77]);
        $before = $this->snapshot();
        try {
            $this->seed(MascotCatalogSeeder::class);
            $this->fail('Modified legacy catalog must not be replaced.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Legacy mascot catalog was modified', $error->getMessage());
        }
        $this->assertEquals($before, $this->snapshot());
    }

    public function test_catalog_with_users_is_not_replaced(): void
    {
        \App\Models\User::factory()->create();
        $before = $this->snapshot();
        try {
            $this->seed(MascotCatalogSeeder::class);
            $this->fail('In-use catalog must not be replaced.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('partially configured or in use', $error->getMessage());
        }
        $this->assertEquals($before, $this->snapshot());
    }

    private function snapshot(): array
    {
        return [
            DB::table('mascot_items')->orderBy('id')->get()->toArray(),
            DB::table('mascot_character_defaults')->orderBy('character')->orderBy('slot')->get()->toArray(),
            DB::table('user_mascot_items')->orderBy('id')->get()->toArray(),
            DB::table('user_mascots')->orderBy('id')->get()->toArray(),
        ];
    }
}
