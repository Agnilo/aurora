<?php

namespace App\Services\Admin;

use App\Services\InteractionService;
use App\Services\Preferences\WeeklyReflectionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AdminAggregateStatisticsService
{
    public const MIN_CONTRIBUTORS = 5;

    /** @return array{reflections:array<string,int>, interactions:array<string,int>} */
    public function overview(): array
    {
        $now = CarbonImmutable::now(InteractionService::ZONE);
        $week = $now->startOfWeek(CarbonImmutable::MONDAY);
        $counts = array_fill_keys(WeeklyReflectionService::FACTORS, 0);
        $lastUser = null;
        $seen = [];
        // Count each factor at most once per consenting user over four calendar weeks.
        $rows = DB::table('weekly_reflections as r')
            ->join('aggregate_statistics_consents as c', 'c.user_id', '=', 'r.user_id')
            ->whereColumn('r.created_at', '>', 'c.consented_at')
            ->whereBetween('r.week_start', [$week->subWeeks(3)->toDateString(), $week->toDateString()])
            ->select('r.user_id', 'r.factors')->orderBy('r.user_id')->orderBy('r.id')->cursor();
        foreach ($rows as $row) {
            if (!is_numeric($row->user_id) || !is_string($row->factors)) {
                continue;
            }
            $userId = (int) $row->user_id;
            if ($lastUser !== $userId) {
                $lastUser = $userId;
                $seen = [];
            }
            $factors = json_decode($row->factors, true);
            if (!is_array($factors)) {
                continue;
            }
            foreach (WeeklyReflectionService::FACTORS as $factor) {
                if (!isset($seen[$factor]) && in_array($factor, $factors, true)) {
                    $counts[$factor]++;
                    $seen[$factor] = true;
                }
            }
        }
        $reflections = array_filter($counts, static fn(int $count): bool => $count >= self::MIN_CONTRIBUTORS);
        arsort($reflections, SORT_NUMERIC);

        // Only currently opted-in users and intervals wholly after the separate consent.
        $interactions = [];
        $sections = array_values(array_unique(InteractionService::ROUTES));
        $rows = DB::table('interaction_buckets as b')
            ->join('aggregate_statistics_consents as c', 'c.user_id', '=', 'b.user_id')
            ->join('interaction_preferences as p', 'p.user_id', '=', 'b.user_id')
            ->whereColumn('b.bucket', '>=', 'c.first_bucket')
            ->where('b.bucket', '<', intdiv($now->getTimestamp(), InteractionService::BUCKET_SECONDS))
            ->whereBetween('b.activity_date', [$now->subDays(29)->toDateString(), $now->toDateString()])
            ->whereIn('b.section', $sections)
            ->selectRaw('b.section, COUNT(*) AS total')
            ->groupBy('b.section')
            ->havingRaw('COUNT(DISTINCT b.user_id) >= ?', [self::MIN_CONTRIBUTORS])
            ->orderByDesc('total')->orderBy('b.section')->get();
        foreach ($rows as $row) {
            if (is_string($row->section) && in_array($row->section, $sections, true) && is_numeric($row->total)) {
                $interactions[$row->section] = (int) $row->total;
            }
        }

        return compact('reflections', 'interactions');
    }
}
