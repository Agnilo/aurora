<?php

namespace Tests\Feature;

use App\Services\MascotAssetUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MascotPngCompressionTest extends TestCase
{
    private string $originalPublic;
    private string $temporaryPublic;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('GD is required for PNG compression.');
        }
        $this->originalPublic = public_path();
        $this->temporaryPublic = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aurora-png-compression-' . Str::uuid();
        File::ensureDirectoryExists($this->temporaryPublic);
        $this->app->usePublicPath($this->temporaryPublic);
        config(['mascot.canvas' => [96, 96]]);
    }

    protected function tearDown(): void
    {
        if (isset($this->originalPublic)) {
            $this->app->usePublicPath($this->originalPublic);
        }
        if (isset($this->temporaryPublic)) {
            File::deleteDirectory($this->temporaryPublic);
        }
        parent::tearDown();
    }

    public static function assetCases(): array
    {
        return ['transparent layer' => ['hair-front'], 'opaque background' => ['background']];
    }

    #[DataProvider('assetCases')]
    public function test_upload_preserves_gd_pixels_and_never_exceeds_standard_encoding(string $field): void
    {
        $source = imagecreatetruecolor(96, 96);
        $this->assertInstanceOf(\GdImage::class, $source);
        imagealphablending($source, false);
        imagesavealpha($source, true);
        // Include transparent, partially transparent and opaque pixels in layers.
        for ($y = 0; $y < 96; $y++) {
            for ($x = 0; $x < 96; $x++) {
                $alpha = $field === 'background' ? 0 : [0, 37, 127][intdiv($x, 32)];
                $color = ($alpha << 24) | ((intdiv($x, 8) * 17) << 16) | ((intdiv($y, 8) * 19) << 8) | (($x + $y) % 256);
                imagesetpixel($source, $x, $y, $color);
            }
        }
        $input = $this->temporaryPublic . '/input.png';
        $this->assertTrue(imagepng($source, $input, 0));
        imagedestroy($source);

        // Compare with the same GD normalization previously used by the service.
        $decoded = imagecreatefrompng($input);
        $this->assertInstanceOf(\GdImage::class, $decoded);
        imagealphablending($decoded, false);
        imagesavealpha($decoded, true);
        $standard = $this->temporaryPublic . '/standard.png';
        $optimized = $this->temporaryPublic . '/optimized.png';
        $this->assertTrue(imagepng($decoded, $standard, 6));
        $this->assertTrue(imagepng($decoded, $optimized, 9));
        $path = app(MascotAssetUploadService::class)->store(new UploadedFile($input, 'asset.png', 'image/png', null, true), $field);
        $this->assertStringStartsWith('images/mascot/catalog/', $path);
        $this->assertFileExists(public_path($path));
        $this->assertSame(min(filesize($standard), filesize($optimized)), filesize(public_path($path)));
        $this->assertSame([96, 96, IMAGETYPE_PNG], array_slice(getimagesize(public_path($path)), 0, 3));
        $actual = imagecreatefrompng(public_path($path));
        $this->assertInstanceOf(\GdImage::class, $actual);
        try {
            $expectedPixels = '';
            $actualPixels = '';
            for ($y = 0; $y < 96; $y++) {
                for ($x = 0; $x < 96; $x++) {
                    $expectedPixels .= pack('N', imagecolorat($decoded, $x, $y));
                    $actualPixels .= pack('N', imagecolorat($actual, $x, $y));
                }
            }
            $this->assertSame($expectedPixels, $actualPixels);
        } finally {
            imagedestroy($decoded);
            imagedestroy($actual);
        }
    }
}
