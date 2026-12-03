<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CommunityActivityService
{
    /**
     * @return \Illuminate\Database\Query\Builder
     */
    public function participants()
    {
        return DB::table('community_participants')->select('user_id');
    }

    /**
     * Counts recorded completions, not awarded XP or logged streaks.
     * @return array<int, array{days: array<string, int>, active_days: int, activities: int}>
     */
    public function activity(CarbonImmutable $start, CarbonImmutable $end, int $viewerId, bool $includeCommunity): array
    {
        $scope = function (\Illuminate\Database\Query\Builder $query, string $owner, string $completed) use ($start, $end, $viewerId, $includeCommunity) {
            $query->where($completed, '>=', $start->toDateTimeString())
                ->where($completed, '<', $end->toDateTimeString())
                ->where(function (\Illuminate\Database\Query\Builder $q) use ($owner, $viewerId, $includeCommunity) {
                    $q->where($owner, $viewerId);
                    if ($includeCommunity) {
                        $q->orWhereIn($owner, $this->participants());
                    }
                });
        };

        $tasks = DB::table('tasks')->selectRaw('tasks.user_id AS user_id, DATE(tasks.completed_at) AS activity_day');
        $scope($tasks, 'tasks.user_id', 'tasks.completed_at');

        $habits = DB::table('habit_completions')->join('habits', 'habits.id', '=', 'habit_completions.habit_id')
            ->selectRaw('habits.user_id AS user_id, DATE(habit_completions.completed_at) AS activity_day');
        $scope($habits, 'habits.user_id', 'habit_completions.completed_at');

        $rows = DB::query()->fromSub($tasks->unionAll($habits), 'community_activity')
            ->selectRaw('user_id, activity_day, COUNT(*) AS activity_count')
            ->groupBy('user_id', 'activity_day')->get();

        $result = [];
        foreach ($rows as $row) {
            if (!is_numeric($row->user_id) || !is_string($row->activity_day) || !is_numeric($row->activity_count)) {
                throw new \LogicException('Invalid community activity aggregate.');
            }
            $id = (int) $row->user_id;
            $result[$id] ??= self::emptyStats();
            $result[$id]['days'][(string) $row->activity_day] = (int) $row->activity_count;
            $result[$id]['activities'] += (int) $row->activity_count;
        }
        foreach ($result as &$stats) {
            $stats['active_days'] = count($stats['days']);
        }
        unset($stats);

        return $result;
    }

    /**
     * @return array{days: array<string, int>, active_days: int, activities: int}
     */
    public static function emptyStats(): array
    {
        return ['days' => [], 'active_days' => 0, 'activities' => 0];
    }

    /**
     * Equal scores share a rank; zero-activity members are not ranked.
     * @param array<int, array{days: array<string, int>, active_days?: int, activities?: int}> $activity
     * @return list<array{user_id: int, score: int, stats: array{days: array<string, int>, active_days?: int, activities?: int}, rank: int}>
     */
    public static function rank(array $activity, string $metric): array
    {
        $metric = $metric === 'activities' ? 'activities' : 'active_days';
        $rows = [];
        foreach ($activity as $userId => $stats) {
            $score = (int) ($stats[$metric] ?? 0);
            if ($score > 0) {
                $rows[] = ['user_id' => (int) $userId, 'score' => $score, 'stats' => $stats];
            }
        }
        usort($rows, static fn($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['user_id'] <=> $b['user_id']));
        $lastScore = null;
        $rank = 0;
        foreach ($rows as $index => &$row) {
            if ($lastScore !== $row['score']) {
                $rank = $index + 1;
                $lastScore = $row['score'];
            }
            $row['rank'] = $rank;
        }
        unset($row);
        return $rows;
    }
}
