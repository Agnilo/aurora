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
