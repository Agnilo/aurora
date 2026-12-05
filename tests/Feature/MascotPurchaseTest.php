<?php

namespace Tests\Feature;

use App\Models\{MascotItem, UserMascot, UserMascotItem};
use App\Services\{MascotService, MascotAssetUploadService};
use App\Services\Admin\MascotItemAdminService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class MascotPurchaseTest extends AuroraModuleTestCase
{
    private string $originalPublic;
    private string $temporaryPublic;
    private array $selection;
    private MascotItem $paidHair;
    private MascotService $mascot;
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0ioAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPublic = public_path();
        $this->temporaryPublic = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aurora-test-' . Str::uuid();
        File::ensureDirectoryExists($this->temporaryPublic . '/images/mascot');
        $this->app->usePublicPath($this->temporaryPublic);
        $path = 'images/mascot/test.png';
        file_put_contents(public_path($path), base64_decode(self::PNG, true));
        $this->assertSame([1, 1], array_slice(getimagesize(public_path($path)), 0, 2));
        config(['mascot.canvas' => [1, 1]]);
        $slots = ['hair' => ['hair-back', 'hair-front'], 'top' => ['top'], 'bottom' => ['bottom'], 'outfit' => ['outfit'], 'shoes' => ['shoes'], 'body' => ['body'], 'accessory' => ['accessory'], 'background' => ['background'], 'eye_color' => ['eyes'], 'expression' => ['expression'], 'blush' => ['blush']];
        $defaults = [];
        foreach ($slots as $slot => $layers) {
            $defaults[$slot] = 'test_default';
            MascotItem::create(['slot' => $slot, 'key' => 'test_default', 'translation_key' => 'mascot.test.' . $slot, 'layers' => array_fill_keys($layers, $path), 'price' => 0, 'active' => true, 'sort_order' => 0, 'hair_base_color' => $slot === 'hair' ? 'pink' : null]);
        }
        config(['mascot.defaults' => $defaults]);
        $hairLayers = ['hair-back' => $path, 'hair-front' => $path];
        $this->paidHair = MascotItem::create(['slot' => 'hair', 'key' => 'test_paid', 'translation_key' => 'mascot.test.paid', 'layers' => $hairLayers, 'hair_base_color' => 'pink', 'hair_colors' => ['brown' => $hairLayers], 'price' => 30, 'active' => true, 'sort_order' => 1]);
        $this->selection = $defaults + ['clothing_mode' => 'separate', 'hair_color' => 'pink'];
        $this->mascot = app(MascotService::class);
        $this->owner->gameDetails()->update(['coins' => 50]);
        $this->owner->unsetRelation('gameDetails');
    }

    protected function tearDown(): void
    {
        if (isset($this->originalPublic))
            $this->app->usePublicPath($this->originalPublic);
        if (isset($this->temporaryPublic))
            File::deleteDirectory($this->temporaryPublic);
        parent::tearDown();
    }

    private function purchase(array $patch = [], bool $buy = true, ?int $price = 30): void
    {
        $this->mascot->saveSelection($this->owner, array_replace($this->selection, ['hair' => 'test_paid'], $patch), $buy, $price);
    }

    public function test_display_scene_reuses_catalog_and_defaults_without_changing_output(): void
    {
        $expected = $this->mascot->render($this->mascot->forUser($this->owner));
        \Illuminate\Support\Facades\DB::flushQueryLog();
        \Illuminate\Support\Facades\DB::enableQueryLog();
        try {
            $actual = $this->mascot->renderForDisplay($this->owner);
            $queries = \Illuminate\Support\Facades\DB::getQueryLog();
        } finally {
            \Illuminate\Support\Facades\DB::disableQueryLog();
            \Illuminate\Support\Facades\DB::flushQueryLog();
        }
        $this->assertSame('layered', $actual['mode']);
        $this->assertSame($expected, $actual);
        $catalogReads = 0;
        $defaultReads = 0;
        foreach ($queries as $query) {
            if (str_contains($query['query'], '"mascot_items"')) {
                $catalogReads++;
            }
            if (str_contains($query['query'], '"mascot_character_defaults"')) {
                $defaultReads++;
            }
        }
        $this->assertSame(1, $catalogReads);
        $this->assertSame(1, $defaultReads);
    }

    public function test_display_scene_does_not_keep_stale_asset_checks(): void
    {
        $this->assertSame('layered', $this->mascot->renderForDisplay($this->owner)['mode']);
        $path = public_path('images/mascot/test.png');
        unlink($path);
        $this->assertSame('fallback', $this->mascot->renderForDisplay($this->owner)['mode']);
        file_put_contents($path, base64_decode(self::PNG, true));
        $this->assertSame('layered', $this->mascot->renderForDisplay($this->owner)['mode']);
    }

    public function test_free_default_selection_saves_without_spending_coins(): void
    {
        $this->mascot->saveSelection($this->owner, $this->selection, false, null);
        $this->assertSame('layered', $this->mascot->render($this->mascot->forUser($this->owner))['mode']);
        $this->assertEquals(50, $this->owner->gameDetails()->value('coins'));
        $this->assertSame(0, UserMascotItem::where('user_id', $this->owner->id)->count());
    }

    public function test_purchase_charges_exact_price_and_grants_ownership_once(): void
    {
        $this->purchase();
        $this->assertEquals(20, $this->owner->gameDetails()->value('coins'));
        $this->assertDatabaseHas('user_mascot_items', ['user_id' => $this->owner->id, 'mascot_item_id' => $this->paidHair->id, 'price_paid' => 30]);
        $this->purchase([], false, null);
        $this->assertEquals(20, $this->owner->gameDetails()->value('coins'));
        $this->assertSame(1, UserMascotItem::where('user_id', $this->owner->id)->count());
    }

    public function test_owned_hair_color_change_is_free(): void
    {
        $this->purchase();
        $this->purchase(['hair_color' => 'brown'], false, null);
        $this->assertSame('brown', $this->mascot->forUser($this->owner)['hair_color']);
        $this->assertEquals(20, $this->owner->gameDetails()->value('coins'));
    }

    #[DataProvider('rejectedPurchases')]
    public function test_rejected_purchase_does_not_change_balance_or_selection(array $patch, bool $buy, ?int $price, int $balance, bool $active, string $field): void
    {
        $this->owner->gameDetails()->update(['coins' => $balance]);
        $this->paidHair->update(['active' => $active]);
        try {
            $this->purchase($patch, $buy, $price);
            $this->fail('Invalid purchase accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
        $this->assertEquals($balance, $this->owner->gameDetails()->value('coins'));
        $this->assertFalse(UserMascot::where('user_id', $this->owner->id)->exists());
        $this->assertFalse(UserMascotItem::where('user_id', $this->owner->id)->exists());
    }

    public static function rejectedPurchases(): array
    {
        return ['insufficient coins' => [[], true, 30, 29, true, 'mascot'], 'stale quote' => [[], true, 29, 50, true, 'mascot'], 'no confirmation' => [[], false, null, 50, true, 'mascot'], 'draft item' => [[], true, 30, 50, false, 'mascot'], 'unknown color' => [['hair_color' => 'green'], true, 30, 50, true, 'hair_color'], 'invalid clothing' => [['clothing_mode' => 'invalid'], true, 30, 50, true, 'mascot']];
    }

    public function test_full_and_separate_clothing_are_mutually_exclusive(): void
    {
        $full = $this->mascot->render(array_replace($this->selection, ['clothing_mode' => 'full']));
        $separate = $this->mascot->render($this->selection);
        $this->assertSame('layered', $full['mode']);
        $this->assertArrayHasKey('outfit', $full['layers']);
        $this->assertArrayNotHasKey('top', $full['layers']);
        $this->assertArrayNotHasKey('bottom', $full['layers']);
        $this->assertArrayHasKey('top', $separate['layers']);
        $this->assertArrayHasKey('bottom', $separate['layers']);
        $this->assertArrayNotHasKey('outfit', $separate['layers']);
    }

    public function test_character_switch_preserves_balance_and_purchased_items(): void
    {
        $this->purchase();
        $this->paidHair->update(['compatibility' => 'female']);
        $boyHair = MascotItem::create([
            'slot' => 'hair',
            'key' => 'test_boy',
            'translation_key' => 'mascot.test.boy',
            'layers' => $this->paidHair->layers,
            'hair_base_color' => 'brown',
            'compatibility' => 'male',
            'price' => 0,
            'active' => true,
            'sort_order' => 10,
        ]);
        $preview = $this->mascot->forUser($this->owner, 'male');
        $this->assertSame('male', $preview['character']);
        $this->assertSame($boyHair->key, $preview['hair']);
        $this->assertSame('female', $this->mascot->forUser($this->owner)['character']);
        $this->assertSame('layered', $this->mascot->render($preview)['mode']);
        $this->mascot->saveSelection($this->owner, $preview, false, null);
        $this->assertSame('male', $this->mascot->forUser($this->owner)['character']);
        $this->assertEquals(20, $this->owner->gameDetails()->value('coins'));
        $this->assertDatabaseHas('user_mascot_items', ['user_id' => $this->owner->id, 'mascot_item_id' => $this->paidHair->id]);
        $this->assertArrayNotHasKey($this->paidHair->key, $this->mascot->catalog($this->owner, 'male')['hair']);
        $this->assertArrayHasKey($this->paidHair->key, $this->mascot->catalog($this->owner, 'female')['hair']);
        $this->assertArrayHasKey($this->selection['top'], $this->mascot->catalog($this->owner, 'male')['top']);
    }

    public function test_incompatible_item_is_rejected_before_charging_coins(): void
    {
        $this->paidHair->update(['compatibility' => 'female']);
        try {
            $this->purchase(['character' => 'male']);
            $this->fail('Incompatible item accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('mascot', $error->errors());
        }
        $this->assertEquals(50, $this->owner->gameDetails()->value('coins'));
        $this->assertFalse(UserMascot::where('user_id', $this->owner->id)->exists());
        $this->assertFalse(UserMascotItem::where('user_id', $this->owner->id)->exists());
    }

    public function test_character_defaults_override_shared_clothing_on_switch(): void
    {
        $this->mascot->saveSelection($this->owner, $this->selection, false, null);
        $boyTop = MascotItem::create([
            'slot' => 'top',
            'key' => 'boy_top',
            'translation_key' => 'mascot.test.boy_top',
            'layers' => ['top' => 'images/mascot/test.png'],
            'compatibility' => 'mixed',
            'price' => 0,
            'active' => true,
            'sort_order' => 1,
        ]);
        \Illuminate\Support\Facades\DB::table('mascot_character_defaults')->insert([
            'character' => 'male',
            'slot' => 'top',
            'item_key' => $boyTop->key,
        ]);
        $this->assertSame($boyTop->key, $this->mascot->defaultsForCharacter('male')['top']);
        $this->assertSame($boyTop->key, $this->mascot->forUser($this->owner, 'male')['top']);
        $this->assertSame($this->selection['top'], $this->mascot->forUser($this->owner)['top']);
        $boyTop->update(['price' => 5]);
        $this->assertSame($this->selection['top'], $this->mascot->defaultsForCharacter('male')['top']);
    }

    public function test_catalog_rejects_missing_image_layer(): void
    {
        $this->paidHair->update(['layers' => ['hair-front' => 'images/mascot/test.png', 'hair-back' => 'images/mascot/nonexistent.png']]);
        $this->assertArrayNotHasKey('test_paid', $this->mascot->catalog($this->owner)['hair']);
    }

    public function test_purchased_item_cannot_be_deleted_by_admin(): void
    {
        $this->purchase();
        try {
            app(MascotItemAdminService::class)->applyAction([$this->paidHair->id], 'delete', null);
            $this->fail('Used item deleted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ids', $e->errors());
        }
        $this->assertNotNull($this->paidHair->fresh());
        $this->assertDatabaseHas('user_mascot_items', ['mascot_item_id' => $this->paidHair->id]);
    }

    public function test_character_defaults_replace_original_protection_for_both_characters(): void
    {
        $admin = app(MascotItemAdminService::class);
        $original = MascotItem::where('slot', 'top')->where('key', 'test_default')->firstOrFail();
        $new = MascotItem::create([
            'slot' => 'top',
            'key' => 'new_starter_top',
            'translation_key' => 'mascot.test.new_starter_top',
            'layers' => $original->layers,
            'compatibility' => 'mixed',
            'price' => 0,
            'active' => true,
            'sort_order' => 10,
        ]);
        foreach (['female', 'male'] as $character) {
            \Illuminate\Support\Facades\DB::table('mascot_character_defaults')->updateOrInsert(
                ['character' => $character, 'slot' => 'top'],
                ['item_key' => $new->key]
            );
            $this->assertContains($character, $admin->protectedDefaultKeys()['top'][$new->key]);
            if ($character === 'female') {
                $this->assertContains('male', $admin->protectedDefaultKeys()['top'][$original->key]);
            }
        }
        $this->assertArrayNotHasKey($original->key, $admin->protectedDefaultKeys()['top']);
        $admin->applyAction([$original->id], 'delete', null);
        $this->assertDatabaseMissing('mascot_items', ['id' => $original->id]);
        foreach ([['delete', null, null, 'ids'], ['draft', null, null, 'active'], ['price', 5, null, 'price'], ['compatibility', null, 'female', 'compatibility']] as [$action, $price, $compatibility, $field]) {
            try {
                $admin->applyAction([$new->id], $action, $price, $compatibility);
                $this->fail('Protected starter changed: ' . $action);
            } catch (ValidationException $error) {
                $this->assertArrayHasKey($field, $error->errors());
            }
        }
        $this->assertDatabaseHas('mascot_items', ['id' => $new->id, 'active' => true, 'price' => 0, 'compatibility' => 'mixed']);
    }

    public function test_male_only_default_cannot_be_deleted_or_made_female_only(): void
    {
        $admin = app(MascotItemAdminService::class);
        $hair = MascotItem::create([
            'slot' => 'hair',
            'key' => 'male_starter_hair',
            'translation_key' => 'mascot.test.male_starter_hair',
            'layers' => $this->paidHair->layers,
            'hair_base_color' => 'brown',
            'compatibility' => 'male',
            'price' => 0,
            'active' => true,
            'sort_order' => 10,
        ]);
        \Illuminate\Support\Facades\DB::table('mascot_character_defaults')->updateOrInsert(
            ['character' => 'male', 'slot' => 'hair'],
            ['item_key' => $hair->key]
        );
        $this->assertSame(['male'], $admin->protectedDefaultKeys()['hair'][$hair->key]);
        $this->assertTrue($admin->formData($hair)['isDefault']);
        try {
            $admin->save($hair, [
                'slot' => 'hair',
                'price' => 0,
                'sort_order' => 10,
                'active' => true,
                'compatibility' => 'female',
                'hair_base_color' => 'brown',
                'name_lt' => 'Test',
                'name_en' => 'Test'
            ]);
            $this->fail('Incompatible starter edit accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('compatibility', $error->errors());
        }
        $this->expectException(ValidationException::class);
        $admin->applyAction([$hair->id], 'delete', null);
    }

    public function test_default_item_cannot_be_deleted(): void
    {
        $id = MascotItem::where('slot', 'hair')->where('key', 'test_default')->value('id');
        $this->expectException(ValidationException::class);
        app(MascotItemAdminService::class)->applyAction([$id], 'delete', null);
    }

    public function test_invalid_upload_never_creates_public_asset(): void
    {
        if (!extension_loaded('gd'))
            $this->markTestSkipped('GD is required to exercise PNG decoding.');
        $file = UploadedFile::fake()->createWithContent('invalid.png', 'Not a PNG');
        try {
            app(MascotAssetUploadService::class)->store($file, 'hair-back');
            $this->fail('Invalid PNG accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('hair-back', $e->errors());
        }
        $this->assertFalse(is_dir(public_path('images/mascot/catalog')));
    }
}
