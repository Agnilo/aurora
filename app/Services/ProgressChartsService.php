<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/** Geometry and period aggregation for the personal progress charts. */
final class ProgressChartsService
{
    /**
     * @param list<array{date: CarbonImmutable, tasks: int, habits: int, future: bool}> $days
     * @param array<string, int|float|numeric-string> $xpDays
     * @return list<array{date: CarbonImmutable, label: string, fullLabel: string, tasks: int, habits: int, xp: int, future: bool}>
     */
    public function buckets(array $days, array $xpDays, string $period, string $locale): array
    {
        $buckets = [];
        foreach ($days as $day) {
            $date = $day['date'];
            $date->locale($locale);
            $key = $period === 'year' ? $date->format('Y-m') : $date->toDateString();
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'date' => $date,
                    'label' => $period === 'year'
                        ? $date->isoFormat('MMM')
                        : ($period === 'month' ? $date->format('j') : $date->format('m.d')),
                    'fullLabel' => $period === 'year'
                        ? $date->isoFormat('MMMM YYYY')
                        : $date->isoFormat('LL'),
                    'tasks' => 0,
                    'habits' => 0,
                    'xp' => 0,
                    'future' => true,
                ];
            }
            $buckets[$key]['tasks'] += $day['tasks'];
            $buckets[$key]['habits'] += $day['habits'];
            $buckets[$key]['xp'] += (int) ($xpDays[$date->toDateString()] ?? 0);
            $buckets[$key]['future'] = $buckets[$key]['future'] && $day['future'];
        }
        return array_values($buckets);
    }

    /**
     * @param list<array{name: string, activities: int, color?: string|null}> $categories
     * @return array{total: int, rows: list<array{name: string, activities: int, color: string|null, share: float, x: float, y: float, labelX: float, labelY: float}>, rings: list<string>, points: string, radar: bool, scaleMax: int}
     */
    public function balance(array $categories): array
    {
        $total = array_sum(array_column($categories, 'activities'));
        $maxShare = $total > 0
            ? max(0, ...array_column($categories, 'activities')) / $total
            : 0.0;

        $scaleMax = max(10, (int) ceil($maxShare * 10) * 10);
        $count = count($categories);
        $radar = $count >= 3 && $count <= 8 && $total > 0;
        $rows = [];
        $points = [];
        $rings = [[], [], [], []];
        foreach ($categories as $i => $category) {
            $angle = 2 * M_PI * $i / max(1, $count) - M_PI / 2;
            $share = $total > 0 ? $category['activities'] / $total : 0.0;
            $x = 120 + 78 * cos($angle);
            $y = 120 + 78 * sin($angle);
            $color = $category['color'] ?? null;
            $rows[] = [
                'name' => $category['name'],
                'activities' => $category['activities'],
                'color' => $color !== null && preg_match('/^#[0-9a-fA-F]{6}$/D', $color) === 1 ? $color : null,
                'share' => $share * 100,
                'x' => $x,
                'y' => $y,
                'labelX' => 120 + 96 * cos($angle),
                'labelY' => 120 + 96 * sin($angle),
            ];
            $normalizedShare = ($share * 100) / $scaleMax;

            $points[] = $this->point(
                120 + 78 * $normalizedShare * cos($angle),
                120 + 78 * $normalizedShare * sin($angle)
            );
            foreach ([0.25, 0.5, 0.75, 1.0] as $j => $scale) {
                $rings[$j][] = $this->point(120 + 78 * $scale * cos($angle), 120 + 78 * $scale * sin($angle));
            }
        }
        return ['total' => $total, 'rows' => $rows, 'rings' => array_map(static fn(array $ring): string => implode(' ', $ring), $rings), 'points' => implode(' ', $points), 'radar' => $radar, 'scaleMax' => $scaleMax,];
    }

    /**
     * @param list<array{date: CarbonImmutable, label: string, fullLabel: string, tasks: int, habits: int, xp: int, future: bool}> $buckets
     * @return array{min: int, max: int, zeroY: float, points: string, markers: list<array{x: float, y: float, label: string, value: int}>, habits: list<array{label: string, fullLabel: string, value: int, future: bool, intensity: int}>}
     */
    public function series(array $buckets, bool $showXp = true): array
    {
        $values = array_column($buckets, 'xp');
        $min = min(0, ...$values);
        $max = max(1, ...$values);
        $span = $max - $min;
        $zeroY = 142 - (0 - $min) / $span * 120;
        $points = [];
        $markers = [];
        $habits = [];
        $habitMax = max(1, ...array_column($buckets, 'habits'));
        foreach ($buckets as $i => $bucket) {
            if ($showXp && !$bucket['future']) {
                $x = 42 + 308 * $i / max(1, count($buckets) - 1);
                $y = 142 - ($bucket['xp'] - $min) / $span * 120;
                $points[] = $this->point($x, $y);
                $markers[] = ['x' => $x, 'y' => $y, 'label' => $bucket['fullLabel'], 'value' => $bucket['xp']];
            }
            $habits[] = ['label' => $bucket['label'], 'fullLabel' => $bucket['fullLabel'], 'value' => $bucket['habits'], 'future' => $bucket['future'], 'intensity' => $bucket['habits'] === 0 ? 0 : (int) ceil(4 * $bucket['habits'] / $habitMax)];
        }
        return ['min' => $min, 'max' => $max, 'zeroY' => $zeroY, 'points' => implode(' ', $points), 'markers' => $markers, 'habits' => $habits];
    }

    private function point(float $x, float $y): string
    {
        return sprintf('%.2F,%.2F', $x, $y);
    }
}
