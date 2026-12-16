<?php

namespace Tests\Feature;

use App\Models\{MascotItem, UserMascot, UserMascotItem};
use App\Models\Localization\Language;
use App\Services\Admin\MascotItemAdminService;
use App\Services\MascotAssetUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class MascotCatalogCoverageTest extends AuroraModuleTestCase
{
    private string $originalPublic;
    private string $temporaryPublic;
    private MascotItem $hair;
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0ioAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPublic = public_path();
        $this->temporaryPublic = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aurora-catalog-test-' . Str::uuid();
        File::ensureDirectoryExists($this->temporaryPublic . '/images/mascot');
        $this->app->usePublicPath($this->temporaryPublic);
        $path = 'images/mascot/test.png';
        file_put_contents(public_path($path), base64_decode(self::PNG, true));
        config(['mascot.canvas' => [1, 1]]);
        // Keep the editable test item separate from the actual starter hairstyles.
        $starter = MascotItem::create([
            'slot' => 'hair',
            'key' => 'catalog_test_starter',
            'translation_key' => 'mascot.test.catalog_starter',
            'layers' => ['hair-back' => $path, 'hair-front' => $path],
            'hair_base_color' => 'pink',
            'compatibility' => 'mixed',
            'price' => 0,
            'active' => true,
            'sort_order' => 0,
        ]);
        foreach (['female', 'male'] as $character) {
            \Illuminate\Support\Facades\DB::table('mascot_character_defaults')->updateOrInsert(
                ['character' => $character, 'slot' => 'hair'],
                ['item_key' => $starter->key]
            );
        }
        $this->hair = MascotItem::create(['slot' => 'hair', 'key' => 'coverage_hair', 'translation_key' => 'mascot.coverage.hair', 'layers' => ['hair-back' => $path, 'hair-front' => $path], 'hair_base_color' => 'pink', 'price' => 0, 'active' => true, 'sort_order' => 10]);
        foreach (['lt', 'en'] as $locale)
            Language::updateOrCreate(['code' => $locale], ['name' => $locale, 'is_active' => true, 'is_default' => $locale === 'lt']);
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    protected function tearDown(): void
    {
        if (isset($this->originalPublic))
            $this->app->usePublicPath($this->originalPublic);
        if (isset($this->temporaryPublic))
            File::deleteDirectory($this->temporaryPublic);
        parent::tearDown();
    }

    private function baseInput(array $overrides = []): array
    {
        return array_replace(['slot' => 'hair', 'name_lt' => 'Plaukai', 'name_en' => 'Hair', 'price' => 0, 'sort_order' => 10, 'active' => 1, 'hair_base_color' => 'pink'], $overrides);
    }

    public function test_mascot_slot_options_and_listing_use_translated_ascending_order(): void
    {
        $labels = [
            'lt' => ['hair' => 'Plaukai', 'body' => 'Odos atspalvis', 'accessory' => 'Aksesuarai', 'eye_color' => 'Akių spalva', 'shoes' => 'Batai', 'outfit' => 'Apranga', 'top' => 'Viršutinė apranga', 'bottom' => 'Apatinė apranga', 'background' => 'Kambario fonas', 'expression' => 'Išraiška', 'blush' => 'Skaistalai'],
            'en' => ['hair' => 'Hair', 'body' => 'Skin tone', 'accessory' => 'Accessories', 'eye_color' => 'Eye colour', 'shoes' => 'Shoes', 'outfit' => 'Outfit', 'top' => 'Top', 'bottom' => 'Bottom', 'background' => 'Room', 'expression' => 'Expression', 'blush' => 'Blush'],
        ];
        foreach ($labels as $locale => $options) {
            foreach ($options as $slot => $label) {
                \App\Models\Localization\Translation::updateOrCreate(['group' => 'mascot', 'key' => 'slot.' . $slot, 'language_code' => $locale], ['value' => $label]);
            }
        }
        app(\App\Services\TranslationService::class)->flushCache();
        foreach (['accessory', 'eye_color'] as $slot) {
            MascotItem::create(['slot' => $slot, 'key' => 'coverage_sort_' . $slot, 'translation_key' => 'mascot.test.sort_' . $slot, 'layers' => [], 'price' => 0, 'active' => false, 'sort_order' => 10]);
        }
        $expected = [
            'lt' => ['eye_color', 'accessory', 'bottom', 'outfit', 'shoes', 'expression', 'background', 'body', 'hair', 'blush', 'top'],
            'en' => ['accessory', 'blush', 'bottom', 'expression', 'eye_color', 'hair', 'outfit', 'background', 'shoes', 'body', 'top'],
        ];
        foreach ($expected as $locale => $order) {
            app()->setLocale($locale);
            $this->assertSame($order, array_keys(MascotItemAdminService::slotOptions()));
            $items = app(MascotItemAdminService::class)->listing(['per_page' => 100]);
            $actual = array_values(array_unique(array_map(static fn(MascotItem $item): string => $item->slot, $items->items())));
            $this->assertSame(array_values(array_intersect($order, $actual)), $actual);
        }
    }

    public function test_admin_catalog_price_change_preserves_saved_free_item_for_existing_user(): void
    {
        UserMascot::create(['user_id' => $this->owner->id, 'selection' => ['hair' => $this->hair->key]]);
        $other = $this->onboardedUser();
        $base = '/lt/admin/gamification/mascot-items';
        $this->post($base . '/bulk', ['ids' => [$this->hair->id], 'action' => 'price', 'price' => 30])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(30, $this->hair->fresh()->price);
        $this->assertDatabaseHas('user_mascot_items', ['user_id' => $this->owner->id, 'mascot_item_id' => $this->hair->id, 'price_paid' => 0]);
        $this->assertDatabaseMissing('user_mascot_items', ['user_id' => $other->id, 'mascot_item_id' => $this->hair->id]);
        $this->assertSame(1, UserMascotItem::where('mascot_item_id', $this->hair->id)->count());
        $this->postJson($base . '/bulk', ['ids' => [$this->hair->id], 'action' => 'delete'])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->assertNotNull($this->hair->fresh());
    }

    public function test_admin_catalog_filters_and_bulk_draft_publish_delete(): void
    {
        $base = '/lt/admin/gamification/mascot-items';
        $this->get($base . '?slot=hair&status=published')->assertOk()->assertViewHas('items', fn($items) => $items->contains('id', $this->hair->id));
        $this->post($base . '/bulk', ['ids' => [$this->hair->id], 'action' => 'draft'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse((bool) $this->hair->fresh()->active);
        $this->get($base . '?slot=hair&status=published')->assertOk()->assertViewHas('items', fn($items) => !$items->contains('id', $this->hair->id));
        $this->post($base . '/bulk', ['ids' => [$this->hair->id], 'action' => 'publish'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue((bool) $this->hair->fresh()->active);
        $this->delete($base . '/' . $this->hair->id)->assertRedirect();
        $this->assertDatabaseMissing('mascot_items', ['id' => $this->hair->id]);
    }

    public function test_catalog_update_preserves_layers_and_translates_both_languages(): void
    {
        $base = '/lt/admin/gamification/mascot-items/' . $this->hair->id;
        $oldLayers = $this->hair->layers;
        $this->get($base . '/edit')->assertOk();
        $this->put($base, $this->baseInput(['price' => 12, 'sort_order' => 20, 'active' => 0]))->assertSessionHasNoErrors()->assertRedirect();
        $updated = $this->hair->fresh();
        $this->assertSame($oldLayers, $updated->layers);
        $this->assertEquals(12, $updated->price);
        $this->assertFalse((bool) $updated->active);
        $this->assertDatabaseHas('translations', ['group' => 'mascot', 'key' => 'coverage.hair', 'language_code' => 'lt', 'value' => 'Plaukai']);
        $this->assertDatabaseHas('translations', ['group' => 'mascot', 'key' => 'coverage.hair', 'language_code' => 'en', 'value' => 'Hair']);
        $this->putJson($base, $this->baseInput(['slot' => 'body']))->assertUnprocessable()->assertJsonValidationErrors('slot');
        $this->assertSame('hair', $this->hair->fresh()->slot);
    }

    public function test_extra_inactive_language_can_be_edited_and_cleared_without_affecting_core_names(): void
    {
        Language::updateOrCreate(['code' => 'fr'], ['name' => 'French', 'is_active' => false, 'is_default' => false]);
        $base = '/lt/admin/gamification/mascot-items/' . $this->hair->id;
        $identity = ['group' => 'mascot', 'key' => 'coverage.hair', 'language_code' => 'fr'];
        $this->get($base . '/edit')->assertOk()->assertSee('name="name_fr"', false);
        $this->put($base, $this->baseInput(['name_fr' => 'Cheveux']))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', $identity + ['value' => 'Cheveux']);
        $this->put($base, $this->baseInput())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('translations', $identity + ['value' => 'Cheveux']);
        $this->put($base, $this->baseInput(['name_fr' => '']))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseMissing('translations', $identity);
        $this->assertDatabaseHas('translations', ['group' => 'mascot', 'key' => 'coverage.hair', 'language_code' => 'lt', 'value' => 'Plaukai']);
    }

    public function test_compatibility_is_editable_filterable_and_validated(): void
    {
        $base = '/lt/admin/gamification/mascot-items';
        $this->assertSame('mixed', $this->hair->fresh()->compatibility);
        $this->put($base . '/' . $this->hair->id, $this->baseInput(['compatibility' => 'male']))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('male', $this->hair->fresh()->compatibility);
        $this->get($base . '?compatibility=male')->assertOk()->assertViewHas('items', fn($items) => $items->contains('id', $this->hair->id));
        $this->get($base . '?compatibility=female')->assertOk()->assertViewHas('items', fn($items) => !$items->contains('id', $this->hair->id));
        $this->putJson($base . '/' . $this->hair->id, $this->baseInput(['compatibility' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('compatibility');
        $this->postJson($base . '/bulk', ['ids' => [$this->hair->id], 'action' => 'compatibility', 'compatibility' => 'female'])
            ->assertRedirect();
        $this->assertSame('female', $this->hair->fresh()->compatibility);
        $this->postJson($base . '/bulk', ['ids' => [$this->hair->id], 'action' => 'compatibility', 'compatibility' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('compatibility');
        $this->assertSame('female', $this->hair->fresh()->compatibility);
    }

    public function test_character_catalog_can_filter_without_changing_existing_catalog(): void
    {
        $service = app(\App\Services\MascotService::class);
        $this->hair->update(['compatibility' => 'male']);
        $this->assertArrayHasKey($this->hair->key, $service->catalog()['hair']);
        $this->assertArrayHasKey($this->hair->key, $service->catalog(null, 'male')['hair']);
        $this->assertArrayNotHasKey($this->hair->key, $service->catalog(null, 'female')['hair']);
        $this->hair->update(['compatibility' => 'mixed']);
        $this->assertArrayHasKey($this->hair->key, $service->catalog(null, 'female')['hair']);
        $this->assertArrayHasKey($this->hair->key, $service->catalog(null, 'male')['hair']);
    }

    public function test_invalid_bulk_publish_is_atomic_even_when_first_item_is_valid(): void
    {
        $this->hair->update(['active' => false]);
        $broken = MascotItem::create(['slot' => 'hair', 'key' => 'coverage_broken', 'translation_key' => 'mascot.coverage.broken', 'layers' => ['hair-front' => 'images/mascot/missing.png'], 'hair_base_color' => 'pink', 'price' => 0, 'active' => false, 'sort_order' => 11]);
        $this->postJson('/lt/admin/gamification/mascot-items/bulk', ['ids' => [$this->hair->id, $broken->id], 'action' => 'publish'])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->assertFalse((bool) $this->hair->fresh()->active);
        $this->assertFalse((bool) $broken->fresh()->active);
    }

    public function test_default_item_and_body_cannot_be_priced(): void
    {
        \Illuminate\Support\Facades\DB::table('mascot_character_defaults')->updateOrInsert(
            ['character' => 'female', 'slot' => 'hair'],
            ['item_key' => $this->hair->key]
        );
        $body = MascotItem::create(['slot' => 'body', 'key' => 'coverage_body', 'translation_key' => 'mascot.coverage.body', 'layers' => ['body' => 'images/mascot/test.png'], 'price' => 0, 'active' => true, 'sort_order' => 11]);
        $base = '/lt/admin/gamification/mascot-items/bulk';
        $this->postJson($base, ['ids' => [$this->hair->id], 'action' => 'draft'])->assertUnprocessable()->assertJsonValidationErrors('active');
        foreach ([$this->hair, $body] as $item) {
            $this->postJson($base, ['ids' => [$item->id], 'action' => 'price', 'price' => 1])->assertUnprocessable()->assertJsonValidationErrors('price');
            $this->assertEquals(0, $item->fresh()->price);
            $this->assertTrue((bool) $item->fresh()->active);
        }
    }

    public function test_new_hair_requires_both_layers(): void
    {
        $this->postJson('/lt/admin/gamification/mascot-items', $this->baseInput())->assertUnprocessable()->assertJsonValidationErrors('hair-back');
        $this->assertSame(1, MascotItem::where('key', 'like', 'coverage_%')->count());
    }

    // Small synthetic PNGs cover the pixel/alpha rules without touching real assets.
    private function png(string $kind): UploadedFile
    {
        if (!extension_loaded('gd'))
            $this->markTestSkipped('GD is required for PNG alpha validation.');
        $image = imagecreatetruecolor(2, 2);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $clear = imagecolorallocatealpha($image, 0, 0, 0, 127);
        $ink = imagecolorallocatealpha($image, 120, 80, 40, 0);
        imagefill($image, 0, 0, $kind === 'opaque' ? $ink : $clear);
        if ($kind === 'mixed')
            imagesetpixel($image, 0, 0, $ink);
        ob_start();
        try {
            imagepng($image);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }
        return UploadedFile::fake()->createWithContent('asset.png', $bytes);
    }

    public static function alphaCases(): array
    {
        return ['valid layer' => ['hair-back', 'mixed', true], 'opaque layer' => ['hair-back', 'opaque', false], 'empty layer' => ['hair-back', 'clear', false], 'opaque background' => ['background', 'opaque', true], 'transparent background' => ['background', 'mixed', false]];
    }

    #[DataProvider('alphaCases')]
    public function test_asset_upload_checks_alpha_and_canvas(string $field, string $kind, bool $valid): void
    {
        config(['mascot.canvas' => [2, 2]]);
        $file = $this->png($kind);
        if (!$valid) {
            try {
                app(MascotAssetUploadService::class)->store($file, $field);
                $this->fail('Invalid alpha channel accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
            $this->assertFalse(is_dir(public_path('images/mascot/catalog')));
            return;
        }
        $path = app(MascotAssetUploadService::class)->store($file, $field);
        $this->assertFileExists(public_path($path));
        $this->assertSame([2, 2, IMAGETYPE_PNG], array_slice(getimagesize(public_path($path)), 0, 3));
    }

    public function test_new_asset_and_translation_are_saved_together_with_service(): void
    {
        config(['mascot.canvas' => [2, 2]]);
        $data = ['slot' => 'accessory', 'name_lt' => 'Naujas aksesuaras', 'name_en' => 'New accessory', 'price' => 10, 'sort_order' => 30, 'active' => true, 'accessory' => $this->png('mixed')];
        app(MascotItemAdminService::class)->save(new MascotItem(), $data);
        $item = MascotItem::where('slot', 'accessory')->where('price', 10)->firstOrFail();
        $this->assertFileExists(public_path($item->layers['accessory']));
        [$group, $key] = explode('.', $item->translation_key, 2);
        $this->assertDatabaseHas('translations', ['group' => $group, 'key' => $key, 'language_code' => 'lt', 'value' => 'Naujas aksesuaras']);
        $this->assertDatabaseHas('translations', ['group' => $group, 'key' => $key, 'language_code' => 'en', 'value' => 'New accessory']);
    }
}
