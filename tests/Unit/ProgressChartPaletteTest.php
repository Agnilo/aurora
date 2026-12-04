<?php

namespace Tests\Unit;

use App\Services\ProgressChartsService;
use PHPUnit\Framework\TestCase;

final class ProgressChartPaletteTest extends TestCase
{
    public function test_category_colors_are_preserved_without_changing_shares_or_radar_scale(): void
    {
        $service = new ProgressChartsService();
        $data = [
            ['name' => 'A', 'activities' => 2, 'color' => '#7aca4e'],
            ['name' => 'B', 'activities' => 10, 'color' => '#ff8fc9'],
            ['name' => 'C', 'activities' => 3, 'color' => '#fbc041'],
            ['name' => 'D', 'activities' => 4, 'color' => '#80add4'],
        ];
        $result = $service->balance($data);
        $plain = $service->balance(array_map(static fn(array $row): array => [
            'name' => $row['name'],
            'activities' => $row['activities'],
        ], $data));

        self::assertSame(array_column($data, 'color'), array_column($result['rows'], 'color'));
        self::assertSame(60, $result['scaleMax']);
        self::assertSame($plain['points'], $result['points']);
        self::assertSame($plain['rings'], $result['rings']);
        self::assertSame(array_column($plain['rows'], 'share'), array_column($result['rows'], 'share'));
    }

    public function test_invalid_or_missing_colors_have_a_safe_fallback(): void
    {
        $result = (new ProgressChartsService())->balance([
            ['name' => 'A', 'activities' => 1, 'color' => 'url(https://example.test/x)'],
            ['name' => 'B', 'activities' => 1, 'color' => '#123'],
            ['name' => 'C', 'activities' => 1],
            ['name' => 'D', 'activities' => 1, 'color' => null],
        ]);
        self::assertSame([null, null, null, null], array_column($result['rows'], 'color'));
    }
}
