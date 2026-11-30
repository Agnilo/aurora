<?php

namespace App\Http\Controllers;

use App\Services\Preferences\CategoryVisibilityService;

use App\Models\Habit;
use App\Models\HabitCompletion;
use App\Models\Task;
use App\Models\PointsLog;
use App\Models\User;
use Illuminate\Support\Collection;
use App\Services\Preferences\StreakVisibilityService;
use App\Services\TaskXpService;
use App\Services\HabitCalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, StreakVisibilityService $streakVisibility): View|Response
    {
        $request->validate([
            'week' => 'sometimes|date_format:Y-m-d',
            'tasks' => 'sometimes|string|in:active,completed',
            'habit_week' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:' . HabitCalendarService::MIN_DATE, 'before_or_equal:' . HabitCalendarService::MAX_DATE],
            'calendar_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ], [
            'habit_week.*' => t('plans.calendar_invalid_date'),
            'calendar_page.*' => t('plans.calendar_invalid_page'),
        ]);
        $user = $request->user();
        $visibleCategoryIds = app(CategoryVisibilityService::class)->ids($user);
        $habitRequest = $request->duplicate(array_replace($request->query(), [
            'week' => $request->query('habit_week', today('Europe/Vilnius')->toDateString()),
        ]));
        $habitCalendar = app(HabitCalendarService::class)->build($habitRequest, $visibleCategoryIds, 'active');
        if ($request->header('X-Aurora-Habit-Calendar') === '1') {
            return response()->view('habits.calendar-content', [
                'calendar' => $habitCalendar,
                'status' => 'active',
                'calendarContext' => 'dashboard',
            ])->header('Cache-Control', 'private, no-store');
        }

        app(TaskXpService::class)->syncOpenTasks($user);
        $showStreak = $streakVisibility->visible($user);
        $user->load('gameDetails');

        $filter = $request->query('tasks') === 'completed' ? 'completed' : 'active';
        $today = today('Europe/Vilnius');
        $storageZone = config('app.timezone');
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
        $dailyHabitTotal = $todayHabits->count();
        $dailyHabitDone = $todayHabits->filter(fn($habit) => (bool) $habit->currentCompletion?->completed_at)->count();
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
                'tasks as remaining_tasks_count' => fn($query) => $query->whereNull('archived_at')->whereNull('completed_at'),
                'tasks as visible_tasks_count' => fn($query) => $query->whereNull('archived_at'),
                'milestones as completed_milestones_count' =>
                    fn($query) => $query->where('is_completed', true),
            ])
            ->orderByDesc('is_important')
            ->orderByDesc('is_favorite')
            ->orderByDesc('updated_at')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $activeGoalCount = $user->goals()->whereIn('category_id', $visibleCategoryIds)->where('is_completed', false)->count();
        $categoryLevels = $user->categoryLevels()->whereIn('category_id', $visibleCategoryIds)->with('category')->get();

        $currentWeekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $requestedWeek = $request->query('week');
        $weekStart = $requestedWeek
            ? Carbon::createFromFormat('!Y-m-d', $requestedWeek, 'Europe/Vilnius')->startOfWeek(Carbon::MONDAY)
            : $currentWeekStart->copy();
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
            $day['label'] = mb_strtoupper($date->locale(app()->getLocale())->isoFormat('dd'));
            $day['count'] = $day['completed'];
            return $day;
        });
        $currentWeekEntries = $weekStart->equalTo($currentWeekStart)
            ? $weekEntries
            : $this->activityDays($user, $weeklyHabits, $currentWeekStart, $currentWeekStart->copy()->addWeek(), null);
        $activitiesToday = $currentWeekEntries[$today->toDateString()]['completed'];
        $currentWeeklyTotal = array_sum(array_column($currentWeekEntries, 'completed'));
        $weeklyTotal = $weeklyActivity->sum('count');
        $weeklyMax = max(1, (int) $weeklyActivity->max('count'));

        return view('dashboard.index', compact(
            'user',
            'tasks',
            'activeTaskCount',
            'filter',
            'completedToday',
            'activitiesToday',
            'activeGoals',
            'categoryLevels',
            'showStreak',
            'todayHabits',
            'dailyTaskTotal',
            'dailyTaskDone',
            'dailyHabitTotal',
            'dailyHabitDone',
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
            'weeklyMax',
            'habitCalendar'
        ));
    }

    private function activityDays(User $user, Collection $activeHabits, Carbon $start, Carbon $until, ?array $visibleCategoryIds): array
    {
        $days = [];
        for ($date = $start->copy(); $date < $until; $date->addDay()) {
            $key = $date->toDateString();
            $days[$key] = [
                'date' => $key,
                'heading' => $date->locale(app()->getLocale())->isoFormat('LL'),
                'plannedItems' => [],
                'doneItems' => [],
            ];
        }

        $first = $start->toDateString();
        $end = $until->toDateString();
        $from = $start->copy()->setTimezone(config('app.timezone'));
        $to = $until->copy()->setTimezone(config('app.timezone'));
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
                if (in_array($day->dayOfWeekIso, $habit->weekdays ?? [], true)) {
                    $days[$key]['plannedItems'][$habit->id] = ['kind' => 'habit', 'id' => $habit->id, 'title' => $habit->title];
                }
            }
        }

        $completions = HabitCompletion::whereHas('habit', fn($q) => $q->where('user_id', $user->id)
            ->when($visibleCategoryIds !== null, fn($query) => $query->whereIn('category_id', $visibleCategoryIds)))
            ->with('habit:id,title,frequency')
            ->whereNotNull('completed_at')
            ->where(fn($q) => $q->where(fn($q) => $q->where('completed_at', '>=', $from)->where('completed_at', '<', $to))
                ->orWhere(fn($q) => $q->where('period_start', '>=', $first)->where('period_start', '<', $end)))
            ->get(['habit_id', 'period_start', 'completed_at']);
        foreach ($completions as $entry) {
            $key = $entry->completed_at->timezone('Europe/Vilnius')->toDateString();
            if (isset($days[$key])) {
                $days[$key]['doneItems'][] = ['kind' => 'habit', 'id' => $entry->habit->id, 'title' => $entry->habit->title];
            }
            if ($entry->habit->frequency === 'daily') {
                unset($days[$entry->period_start->toDateString()]['plannedItems'][$entry->habit_id]);
            }
        }

        foreach ($days as &$day) {
            $day['plannedItems'] = array_values($day['plannedItems']);
            $day['scheduled'] = count($day['plannedItems']);
            $day['completed'] = count($day['doneItems']);
        }
        return $days;
    }
}
