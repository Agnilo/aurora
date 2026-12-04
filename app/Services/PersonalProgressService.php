<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserCoinAward;
use App\Services\Preferences\CategoryVisibilityService;
use App\Services\Preferences\MotivationProfileService;
use App\Services\Preferences\StreakVisibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PersonalProgressService
{
    public function __construct(
        private readonly MotivationProfileService $profiles,
        private readonly CategoryVisibilityService $visibility,
        private readonly StreakVisibilityService $streaks,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(User $user, mixed $requestedPeriod, mixed $date): array
    {
        $now = CarbonImmutable::now(\Illuminate\Support\Facades\Config::string('app.timezone'));
        $today = $now->startOfDay();
        $period = match ($requestedPeriod) { 'year' => 'year', 'month' => 'month', default => 'week'};
        $anchor = $today;
        if (
            is_string($date) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            && (int) $parts[1] >= 1900 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            $candidate = CarbonImmutable::createFromFormat('!Y-m-d', $date, $today->getTimezone());
            if ($candidate && $candidate->lte($today)) {
                $anchor = $candidate;
            }
        }
        $start = match ($period) { 'year' => $anchor->startOfYear(), 'month' => $anchor->startOfMonth(), default => $anchor->startOfWeek(CarbonImmutable::MONDAY)};
        $end = match ($period) { 'year' => $start->addYear(), 'month' => $start->addMonth(), default => $start->addWeek()};
        $cutoff = $end->lt($now->addSecond()) ? $end : $now->addSecond();
        $previous = match ($period) { 'year' => $start->subYear(), 'month' => $start->subMonth(), default => $start->subWeek()};
        $next = $end->lte($today) ? $end : null;

        $tasks = DB::table('tasks')->where('tasks.user_id', $user->id)->whereNotNull('tasks.completed_at');
        $habits = DB::table('habit_completions')->join('habits', 'habits.id', '=', 'habit_completions.habit_id')
            ->where('habits.user_id', $user->id)->whereNotNull('habit_completions.completed_at');
        $taskPeriod = (clone $tasks)->where('tasks.completed_at', '>=', $start)->where('tasks.completed_at', '<', $cutoff);
        $habitPeriod = (clone $habits)->where('habit_completions.completed_at', '>=', $start)->where('habit_completions.completed_at', '<', $cutoff);
        /** @var \Illuminate\Support\Collection<string, int|string> $taskDays SQL COUNT grouped by date. */
        $taskDays = (clone $taskPeriod)->selectRaw('DATE(tasks.completed_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(tasks.completed_at)')->pluck('total', 'day');
        /** @var \Illuminate\Support\Collection<string, int|string> $habitDays SQL COUNT grouped by date. */
        $habitDays = (clone $habitPeriod)->selectRaw('DATE(habit_completions.completed_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(habit_completions.completed_at)')->pluck('total', 'day');
        $days = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $days[] = ['date' => $day, 'tasks' => (int) ($taskDays[$key] ?? 0), 'habits' => (int) ($habitDays[$key] ?? 0), 'future' => $day->gt($today)];
        }
        $taskCount = (int) array_sum($taskDays->all());
        $habitCount = (int) array_sum($habitDays->all());
        $activeDays = count(array_filter($days, fn($day) => $day['tasks'] + $day['habits'] > 0));
        // Chart scale is calculated from the displayed day or month buckets below.

        /** @var \Illuminate\Support\Collection<int|string, int|string> $taskCategories SQL COUNT grouped by category. */
        $taskCategories = (clone $taskPeriod)->selectRaw('tasks.category_id AS category_id, COUNT(*) AS total')->groupBy('tasks.category_id')->pluck('total', 'category_id');
        /** @var \Illuminate\Support\Collection<int|string, int|string> $habitCategories SQL COUNT grouped by category. */
        $habitCategories = (clone $habitPeriod)->selectRaw('habit_completions.category_id AS category_id, COUNT(*) AS total')->groupBy('habit_completions.category_id')->pluck('total', 'category_id');
        $categoryLevels = $user->categoryLevels()->with('category')->get()->keyBy('category_id');
        $categories = $this->visibility->categories($user)->map(function ($category) use ($taskCategories, $habitCategories, $categoryLevels) {
            $color = preg_match('/^#[0-9a-fA-F]{6}$/D', (string) $category->color) ? $category->color : null;
            return [
                'category' => $category,
                'activities' => (int) ($taskCategories[$category->id] ?? 0) + (int) ($habitCategories[$category->id] ?? 0),
                'progress' => (float) ($categoryLevels->get($category->id)->progress_percent ?? 0),
                'color' => $color,
            ];
        });

        $taskHistory = (clone $taskPeriod)->selectRaw("tasks.id AS item_id, tasks.title AS title, tasks.completed_at AS completed_at, 'task' AS kind");
        $habitHistory = (clone $habitPeriod)->selectRaw("habits.id AS item_id, habits.title AS title, habit_completions.completed_at AS completed_at, 'habit' AS kind");
        $history = DB::query()->fromSub($taskHistory->unionAll($habitHistory), 'activity_history')->orderByDesc('completed_at')->orderBy('kind')->orderBy('item_id')->limit(12)->get();

        $showGame = $this->profiles->gamificationLevel($user) !== 'hidden';
        $showStreak = $showGame && $this->streaks->visible($user);
        $game = $showGame ? $user->gameDetails : null;
        $rewardRules = $showGame ? CoinRewardService::settings() : [];
        $nextStreakReward = $showStreak
            ? GamificationService::nextStreakReward((int) ($game->streak_current ?? 0), $user)
            : null;
        /** @var int|float|numeric-string $xpSum SQL SUM of XP. */
        $xpSum = $showGame ? $user->pointsLog()->where('created_at', '>=', $start)->where('created_at', '<', $cutoff)->sum('amount') : 0;
        $xp = (int) $xpSum;
        $coinQuery = UserCoinAward::query()->where('user_id', $user->id)->where('awarded_at', '>=', $start)->where('awarded_at', '<', $cutoff)->where('coins', '>', 0);
        /** @var int|float|numeric-string $coinSum SQL SUM of coin awards. */
        $coinSum = $showGame ? (clone $coinQuery)->sum('coins') : 0;
        $coins = (int) $coinSum;
        $coinHistory = $showGame ? (clone $coinQuery)->orderByDesc('awarded_at')->orderByDesc('id')->limit(8)->get() : collect();
        $totals = [
            'tasks' => (clone $tasks)->count(),
            'habits' => (clone $habits)->count(),
            'goals' => $user->goals()->where('is_completed', true)->count(),
            'milestones' => $user->milestones()->where('milestones.is_completed', true)->count(),
        ];

        $charts = app(ProgressChartsService::class);
        /** @var array<string, int|float|numeric-string> $xpDays SQL SUM grouped by recorded date. */
        $xpDays = $showGame ? $user->pointsLog()->where('created_at', '>=', $start)->where('created_at', '<', $cutoff)
            ->selectRaw('DATE(created_at) AS day, COALESCE(SUM(amount), 0) AS total')->groupByRaw('DATE(created_at)')->pluck('total', 'day')->all() : [];
        $activityBars = $charts->buckets($days, $xpDays, $period, app()->getLocale());
        $chartMax = max(1, ...array_map(fn($bucket) => $bucket['tasks'] + $bucket['habits'], $activityBars));
        $balanceRows = [];
        foreach ($categories as $row) {
            $balanceRows[] = [
                'name' => $row['category']->translated_name,
                'activities' => $row['activities'],
                'color' => $row['color'],
            ];
        }
        $balanceChart = $charts->balance($balanceRows);
        $goalTotal = $user->goals()->count();
        $goalChart = [
            'total' => $goalTotal,
            'completed' => $totals['goals'],
            'percent' => $goalTotal > 0 ? min(100, 100 * $totals['goals'] / $goalTotal) : 0,
        ];
        $seriesChart = $charts->series($activityBars, $showGame);

        return compact('period', 'anchor', 'start', 'end', 'previous', 'next', 'today', 'days', 'taskCount', 'habitCount', 'activeDays', 'chartMax', 'categories', 'history', 'showGame', 'showStreak', 'game', 'xp', 'coins', 'coinHistory', 'rewardRules', 'nextStreakReward', 'totals', 'activityBars', 'balanceChart', 'goalChart', 'seriesChart');
    }
}
