<?php

namespace App\Services;

use App\Models\Habit;
use App\Models\HabitCompletion;
use App\Models\Task;
use App\Models\PointsLog;
use App\Models\User;
use App\Services\Preferences\StreakVisibilityService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * @param list<int> $visibleCategoryIds
     * @return array<string, mixed>
     */
    public function build(User $user, array $visibleCategoryIds, string $filter, ?string $requestedWeek, StreakVisibilityService $streakVisibility): array
    {
        app(TaskXpService::class)->syncOpenTasks($user);
        $showStreak = $streakVisibility->visible($user);
        $user->load('gameDetails');

        $today = today('Europe/Vilnius');
        $storageZone = \Illuminate\Support\Facades\Config::string('app.timezone');
        $todayFrom = $today->copy()->setTimezone($storageZone);
        $todayUntil = $today->copy()->addDay()->setTimezone($storageZone);
        $taskQuery = Task::ownedBy($user)
            ->whereNull('archived_at')
            ->whereIn('category_id', $visibleCategoryIds)
            ->with(['goal.category', 'category', 'milestone.goal.category']);

        $activeTasksQuery = (clone $taskQuery)->whereNull('completed_at')
            ->where(fn($q) => $q->whereNull('scheduled_on')
                ->orWhereDate('scheduled_on', '<=', $today->toDateString())
                ->orWhere('is_important', true)
                ->orWhere('is_favorite', true));
        $todayCompletedQuery = (clone $taskQuery)
            ->where('completed_at', '>=', $todayFrom)
            ->where('completed_at', '<', $todayUntil);
        $activeTaskCount = (clone $activeTasksQuery)->count();
        $completedToday = (clone $todayCompletedQuery)->count();
        $tasks = $filter === 'completed'
            ? $todayCompletedQuery->orderByDesc('completed_at')->orderBy('id')->limit(4)->get()
            : $activeTasksQuery
                ->orderByDesc('is_important')
                ->orderByRaw('CASE WHEN scheduled_on IS NOT NULL AND DATE(scheduled_on) < ? THEN 0 WHEN DATE(scheduled_on) = ? THEN 1 ELSE 2 END', [$today->toDateString(), $today->toDateString()])
                ->orderByDesc('is_favorite')
                ->orderByRaw('CASE WHEN scheduled_on IS NULL THEN 1 ELSE 0 END')
                ->orderBy('scheduled_on')->orderBy('id')->limit(4)->get();

        $activeHabits = Habit::where('user_id', $user->id)
            ->whereIn('category_id', $visibleCategoryIds)
            ->with('category', 'latestCompletion')->whereNull('archived_at')->get();
        $todayHabits = $activeHabits->filter(fn($habit) => $habit->dueToday());

        $dailyTaskQuery = (clone $taskQuery)->whereDate('scheduled_on', $today->toDateString());
        $dailyTaskTotal = (clone $dailyTaskQuery)->count();
        $dailyTaskDone = (clone $dailyTaskQuery)->whereNotNull('completed_at')->count();
        $dailyHabits = $todayHabits->where('frequency', 'daily');
        $dailyHabitTotal = $dailyHabits->count();
        $dailyHabitDone = $dailyHabits->filter(fn($habit) => (bool) $habit->currentCompletion?->completed_at)->count();
        // Weekly habits belong to their own current period, not to seven daily plans.
        $currentWeeklyHabits = $activeHabits->where('frequency', 'weekly')->filter(function (Habit $habit): bool {
            $start = $habit->today()->startOfWeek(1);
            $end = $start->addDays(6)->toDateString();
            return $habit->starts_on->toDateString() <= $end
                && (!$habit->ends_on || $habit->ends_on->toDateString() >= $start->toDateString());
        });
        $weeklyHabitTotal = $currentWeeklyHabits->count();
        $weeklyHabitDone = $currentWeeklyHabits->filter(fn($habit) => (bool) $habit->currentCompletion?->completed_at)->count();
        $weeklyHabitPercent = $weeklyHabitTotal > 0 ? (int) round(100 * $weeklyHabitDone / $weeklyHabitTotal) : 0;
        $dailyTotal = $dailyTaskTotal + $dailyHabitTotal;
        $dailyDone = $dailyTaskDone + $dailyHabitDone;
        $dailyPercent = $dailyTotal ? (int) round(100 * $dailyDone / $dailyTotal) : 0;
        $dailyXp = PointsLog::where('user_id', $user->id)
            ->whereIn('category_id', $visibleCategoryIds)
            ->where('created_at', '>=', $todayFrom)
            ->where('created_at', '<', $todayUntil)->sum('points');
        $todayHabits = $todayHabits->sortBy(fn($habit) => (bool) $habit->currentCompletion?->completed_at)->take(4);

        $activeGoals = $user->goals()->where('is_completed', false)
            ->whereIn('category_id', $visibleCategoryIds)
            ->with('category')
            ->withCount([
                'milestones',
                'tasks as remaining_tasks_count' => fn(\Illuminate\Database\Eloquent\Builder $query) => $query->whereNull('archived_at')->whereNull('completed_at'),
                'tasks as visible_tasks_count' => fn(\Illuminate\Database\Eloquent\Builder $query) => $query->whereNull('archived_at'),
                'milestones as completed_milestones_count' =>
                    fn(\Illuminate\Database\Eloquent\Builder $query) => $query->where('is_completed', true),
            ])
            ->orderByDesc('is_important')
            ->orderByDesc('is_favorite')
            ->orderByDesc('updated_at')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $activeGoalCount = $user->goals()->whereIn('category_id', $visibleCategoryIds)->where('is_completed', false)->count();
        $categoryLevels = $user->categoryLevels()->whereIn('category_id', $visibleCategoryIds)->with('category')->get();

        $adaptiveService = app(\App\Services\Preferences\DashboardPersonalizationService::class);
        $adaptiveLayout = $adaptiveService->forUser($user);
        $adaptiveGoals = $adaptiveService->goalCandidates($user, $adaptiveLayout['types'], $visibleCategoryIds, $activeGoals);
        $adaptiveCards = $adaptiveService->cards($user, $adaptiveLayout, $adaptiveGoals, $categoryLevels, [
            'habit_total' => $dailyHabitTotal,
            'habit_done' => $dailyHabitDone,
        ]);

        $currentWeekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $requestedDate = $requestedWeek
            ? Carbon::createFromFormat('!Y-m-d', $requestedWeek, 'Europe/Vilnius')
            : null;
        $weekStart = $requestedDate?->startOfWeek(Carbon::MONDAY) ?? $currentWeekStart->copy();
        if ($weekStart->greaterThan($currentWeekStart) || $weekStart->year < 2000) {
            $weekStart = $currentWeekStart->copy();
        }
        $weekPrev = $weekStart->copy()->subWeek()->toDateString();
        $weekNext = $weekStart->lessThan($currentWeekStart)
            ? $weekStart->copy()->addWeek()->toDateString()
            : null;
        $weekStart->locale(app()->getLocale());
        $weekEnd = $weekStart->copy()->addDays(6);
        $weekRange = $weekStart->isSameMonth($weekEnd)
            ? $weekStart->isoFormat('D') . '–' . $weekEnd->isoFormat('D MMM YYYY')
            : ($weekStart->isSameYear($weekEnd)
                ? $weekStart->isoFormat('D MMM') . ' – ' . $weekEnd->isoFormat('D MMM YYYY')
                : $weekStart->isoFormat('D MMM YYYY') . ' – ' . $weekEnd->isoFormat('D MMM YYYY'));
        $weekUntil = $weekStart->copy()->addWeek();
        $weeklyHabits = Habit::where('user_id', $user->id)
            ->whereNull('archived_at')->get();
        $weekEntries = $this->activityDays($user, $weeklyHabits, $weekStart, $weekUntil, null);

        $weeklyActivity = collect(range(0, 6))->map(function ($offset) use ($weekStart, $weekEntries) {
            $date = $weekStart->copy()->addDays($offset);
            $day = $weekEntries[$date->toDateString()];
            $date->locale(app()->getLocale());
            $day['label'] = mb_strtoupper($date->isoFormat('dd'));
            $day['count'] = $day['completed'];
            return $day;
        });
        $currentWeekEntries = $weekStart->equalTo($currentWeekStart)
            ? $weekEntries
            : $this->activityDays($user, $weeklyHabits, $currentWeekStart, $currentWeekStart->copy()->addWeek(), null);
        $activitiesToday = $currentWeekEntries[$today->toDateString()]['completed'];
        $currentWeeklyTotal = array_sum(array_column($currentWeekEntries, 'completed'));
        $weeklyCounts = array_column($weekEntries, 'completed');
        $weeklyTotal = array_sum($weeklyCounts);
        $weeklyMax = max(1, ...$weeklyCounts);

        return compact(
            'user',
            'tasks',
            'activeTaskCount',
            'filter',
            'completedToday',
            'activitiesToday',
            'activeGoals',
            'adaptiveLayout',
            'adaptiveCards',
            'categoryLevels',
            'showStreak',
            'todayHabits',
            'dailyTaskTotal',
            'dailyTaskDone',
            'dailyHabitTotal',
            'dailyHabitDone',
            'weeklyHabitTotal',
            'weeklyHabitDone',
            'weeklyHabitPercent',
            'dailyTotal',
            'dailyDone',
            'dailyPercent',
            'dailyXp',
            'activeGoalCount',
            'weeklyActivity',
            'currentWeeklyTotal',
            'weekStart',
            'weekPrev',
            'weekNext',
            'weekRange',
            'weeklyTotal',
            'weeklyMax'
        );
    }

    /**
     * @param Collection<int, Habit> $activeHabits
     * @param list<int>|null $visibleCategoryIds
     * @return array<string, array{date: string, heading: string, plannedItems: list<array{kind: string, id: int, title: string|null}>, doneItems: list<array{kind: string, id: int, title: string|null}>, scheduled: int, completed: int}>
     */
    private function activityDays(User $user, Collection $activeHabits, Carbon $start, Carbon $until, ?array $visibleCategoryIds): array
    {
        $days = [];
        for ($date = $start->copy(); $date < $until; $date->addDay()) {
            $key = $date->toDateString();
            $date->locale(app()->getLocale());
            $days[$key] = [
                'date' => $key,
                'heading' => $date->isoFormat('LL'),
                'plannedItems' => [],
                'doneItems' => [],
            ];
        }

        $first = $start->toDateString();
        $end = $until->toDateString();
        $from = $start->copy()->setTimezone(\Illuminate\Support\Facades\Config::string('app.timezone'));
        $to = $until->copy()->setTimezone(\Illuminate\Support\Facades\Config::string('app.timezone'));
        $tasks = Task::ownedBy($user)->when(
            $visibleCategoryIds !== null,
            fn($q) => $q->whereIn('category_id', $visibleCategoryIds)
        )->where(function ($query) use ($first, $end, $from, $to) {
            $query->where(fn($q) => $q->whereNull('archived_at')
                ->where('scheduled_on', '>=', $first)->where('scheduled_on', '<', $end))
                ->orWhere(fn($q) => $q->where('completed_at', '>=', $from)->where('completed_at', '<', $to));
        })->get(['id', 'title', 'scheduled_on', 'completed_at', 'archived_at']);

        foreach ($tasks as $task) {
            $item = ['kind' => 'task', 'id' => $task->id, 'title' => $task->title];
            $planned = $task->scheduled_on?->toDateString();
            $done = $task->completed_at?->timezone('Europe/Vilnius')->toDateString();
            if (isset($days[$done])) {
                $days[$done]['doneItems'][] = $item;
            }
            if (!$task->archived_at && isset($days[$planned]) && (!$done || $planned < $done)) {
                $days[$planned]['plannedItems']['task-' . $task->id] = $item;
            }
        }

        foreach ($activeHabits->where('frequency', 'daily') as $habit) {
            $firstDay = max($first, $habit->starts_on->toDateString());
            for ($day = Carbon::parse($firstDay, $habit->timezone); $day->toDateString() < $end; $day->addDay()) {
                $key = $day->toDateString();
                if ($habit->ends_on && $key > $habit->ends_on->toDateString())
                    break;
                if (isset($days[$key]) && in_array($day->dayOfWeekIso, $habit->weekdays ?? [], true)) {
                    $days[$key]['plannedItems'][$habit->id] = ['kind' => 'habit', 'id' => $habit->id, 'title' => $habit->title];
                }
            }
        }

        $completions = HabitCompletion::whereHas('habit', fn($q) => $q->where('user_id', $user->id))
            ->when($visibleCategoryIds !== null, fn($query) => $query->whereIn('category_id', $visibleCategoryIds))
            ->with('habit:id,title,frequency')
            ->whereNotNull('completed_at')
            ->where(fn($q) => $q->where(fn($q) => $q->where('completed_at', '>=', $from)->where('completed_at', '<', $to))
                ->orWhere(fn($q) => $q->where('period_start', '>=', $first)->where('period_start', '<', $end)))
            ->get(['habit_id', 'period_start', 'completed_at']);
        foreach ($completions as $entry) {
            $habit = $entry->habit;
            $completedAt = $entry->completed_at;
            if ($habit === null || $completedAt === null) {
                continue;
            }
            $key = $completedAt->timezone('Europe/Vilnius')->toDateString();
            if (isset($days[$key])) {
                $days[$key]['doneItems'][] = ['kind' => 'habit', 'id' => $habit->id, 'title' => $habit->title];
            }
            $periodDate = $entry->period_start->toDateString();
            if ($habit->frequency === 'daily' && isset($days[$periodDate])) {
                unset($days[$periodDate]['plannedItems'][$entry->habit_id]);
            }
        }

        $result = [];
        foreach ($days as $key => $day) {
            $planned = array_values($day['plannedItems']);
            $done = $day['doneItems'];
            $result[$key] = [
                'date' => $day['date'],
                'heading' => $day['heading'],
                'plannedItems' => $planned,
                'doneItems' => $done,
                'scheduled' => count($planned),
                'completed' => count($done),
            ];
        }
        return $result;
    }
}
