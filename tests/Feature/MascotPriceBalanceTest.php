<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MascotCatalogSeeder;
use Database\Seeders\MascotPriceBalanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class MascotPriceBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_repricing_preserves_purchases_defaults_and_custom_prices(): void
    {
        $this->seed(MascotCatalogSeeder::class);
        $rules = json_decode(file_get_contents(database_path('data/mascot-price-balance.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rules as $rule) {
            DB::table('mascot_items')->where('slot', $rule['slot'])->where('key', $rule['key'])->update(['price' => $rule['old']]);
        }
        $user = User::factory()->create();
        $user->gameDetails()->update(['coins' => 80]);
        $mint = DB::table('mascot_items')->where('slot', 'top')->where('key', 'mint')->first();
        DB::table('user_mascot_items')->insert(['user_id' => $user->id, 'mascot_item_id' => $mint->id, 'price_paid' => 40]);
        DB::table('mascot_items')->where('slot', 'top')->where('key', 'rose')->update(['price' => 99]);
        $defaults = DB::table('mascot_character_defaults')->orderBy('character')->orderBy('slot')->get()->toArray();
        $this->seed(MascotPriceBalanceSeeder::class);
        foreach ($rules as $rule) {
            $expected = $rule['slot'] === 'top' && $rule['key'] === 'rose' ? 99 : $rule['new'];
            $this->assertDatabaseHas('mascot_items', ['slot' => $rule['slot'], 'key' => $rule['key'], 'price' => $expected]);
        }
        $this->assertDatabaseHas('user_mascot_items', ['user_id' => $user->id, 'mascot_item_id' => $mint->id, 'price_paid' => 40]);
        $this->assertEquals(80, $user->gameDetails()->value('coins'));
        $this->assertEquals($defaults, DB::table('mascot_character_defaults')->orderBy('character')->orderBy('slot')->get()->toArray());
        $before = DB::table('mascot_items')->orderBy('id')->get()->toArray();
        $this->seed(MascotPriceBalanceSeeder::class);
        $this->assertEquals($before, DB::table('mascot_items')->orderBy('id')->get()->toArray());
    }

    public function test_fresh_catalog_has_balanced_prices_and_free_identity_options(): void
    {
        $this->seed(MascotCatalogSeeder::class);
        $rules = json_decode(file_get_contents(database_path('data/mascot-price-balance.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rules as $rule) {
            $this->assertDatabaseHas('mascot_items', ['slot' => $rule['slot'], 'key' => $rule['key'], 'price' => $rule['new']]);
        }
        $this->assertFalse(DB::table('mascot_items')->whereIn('slot', ['body', 'eye_color', 'expression'])->where('price', '>', 0)->exists());
        foreach (DB::table('mascot_character_defaults')->get() as $default) {
            $this->assertDatabaseHas('mascot_items', ['slot' => $default->slot, 'key' => $default->item_key, 'price' => 0]);
        }
    }
}
