<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesActivityAssignment;
use App\Models\{Task, TaskStatus, Category, TaskPriority};
use App\Models\Preferences\UserPreference;
use App\Services\{GamificationService, PointsService, BadgeAwardingService, TaskXpService, CoinRewardService, CompletionCelebration};
use App\Services\Preferences\AdaptiveFeedbackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class TaskController extends Controller
{
    use ResolvesActivityAssignment;

    public function create(Request $request, string $locale)
    {
        $request->validate(['goal' => 'nullable|integer', 'calendar_date' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31', 'calendar_view' => 'nullable|in:month,week,day']);
        $task = new Task(['goal_id' => $request->query('goal'), 'scheduled_on' => $request->query('calendar_date')]);
        if ($task->goal_id)
            abort_unless($request->user()->goals()->whereNotNull('category_id')->whereKey($task->goal_id)->exists(), 404);
        return $this->form($request, $task);
    }

    public function edit(Request $request, string $locale, Task $task)
    {
        $this->authorizeTask($request, $task);
        app(TaskXpService::class)->syncOpenTasks($request->user());
        return $this->form($request, $task->fresh());
    }

    private function form(Request $request, Task $task)
    {
        return view('plans.task-form', [
            'task' => $task,
            'categories' => Category::orderBy('order')->get(),
            'goals' => $request->user()->goals()->whereNotNull('category_id')->orderBy('title')->get(),
            'priorities' => TaskPriority::orderBy('order')->get(),
            'systemXp' => app(TaskXpService::class)->mode($request->user()) === UserPreference::XP_SYSTEM,
        ]);
    }

    public function store(Request $request, string $locale)
    {
        $request->validate(['calendar_date' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31', 'calendar_view' => 'nullable|in:month,week,day']);
        $task = new Task(['user_id' => $request->user()->id]);
        $this->saveTask($request, $task);
        if ($request->filled('calendar_date')) {
            return redirect()->route('calendar.index', ['locale' => $locale, 'date' => $task->scheduled_on?->toDateString() ?? $request->query('calendar_date'), 'view' => $request->query('calendar_view', 'day')])->with('success', t('plans.saved'));
        }
        return redirect()->route('plans.index', ['locale' => $locale, 'tab' => 'tasks'])->with('success', t('plans.saved'));
    }

    public function update(Request $request, string $locale, Task $task)
    {
        $this->authorizeTask($request, $task);
        $this->saveTask($request, $task);
        return redirect()->route('plans.index', ['locale' => $locale, 'tab' => 'tasks'])->with('success', t('plans.saved'));
    }

    private function saveTask(Request $request, Task $task): void
    {
        $system = app(TaskXpService::class)->mode($request->user()) === UserPreference::XP_SYSTEM;
        DB::transaction(function () use ($request, $task, $system) {
            if ($task->exists) {
                $task = Task::ownedBy($request->user())->lockForUpdate()->findOrFail($task->id);
            }
            $done = (bool) $task->completed_at;
            $data = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string|max:10000',
                'scheduled_on' => 'nullable|date_format:Y-m-d',
                'is_favorite' => 'sometimes|boolean',
                'is_important' => 'sometimes|boolean',
                'points' => [Rule::excludeIf($system || $done), 'required', 'integer', 'min:0', 'max:100000'],
                'priority_id' => [Rule::excludeIf(!$system || $done), 'required', 'integer', Rule::exists('task_priorities', 'id')->whereIn('name', ['Low', 'Medium', 'High'])],
            ]);
            $data += \App\Services\ActivityQuantity::settings($request, $task, $done || (int) $task->quantity_progress > 0);
            $oldGoal = $task->goal;
            $data += $this->activityAssignment($request, $task);
            if (!$done) {
                $data['points'] = $system ? app(TaskXpService::class)->pointsForPriority((int) $data['priority_id']) : $data['points'];
                $data['manual_points'] = $system ? $task->manual_points : $data['points'];
            }
            $task->fill($data)->save();
            foreach (collect([$oldGoal, $task->fresh()->goal])->filter()->unique('id') as $goal) {
                GamificationService::recalcGoalAndMilestones($goal);
            }
            PointsService::syncUserGamification($task->user);
        });
    }

    public function archive(Request $request, string $locale, Task $task)
    {
        $this->authorizeTask($request, $task);
        DB::transaction(function () use ($task) {
            $task->update(['archived_at' => $task->archived_at ? null : now()]);
            if ($task->goal)
                GamificationService::recalcGoalAndMilestones($task->goal);
            PointsService::syncUserGamification($task->user);
        });
        return back();
    }

    private function authorizeTask(Request $request, Task $task): void
    {
        abort_unless((int) $task->user_id === (int) $request->user()->id, 403);
    }

    public function toggleComplete(Request $request, string $locale, Task $task)
    {
        $this->authorizeTask($request, $task);
        $request->validate(['completed' => 'sometimes|boolean', 'direction' => 'sometimes|required|in:increase,decrease']);
        $result = DB::transaction(function () use ($task, $request) {
            $task = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_if($task->archived_at, 422, t('plans.archived'));
            $user = $task->user;
            abort_unless((int) $task->user_id === (int) $request->user()->id, 403);
            $wasDone = (bool) $task->completed_at;
            $quantitative = (int) $task->quantity_target > 0;
            abort_unless($quantitative === $request->has('direction'), 422, t('quantity.use_controls'));
            $progress = (int) $task->quantity_progress;
            if ($quantitative) {
                $progress = \App\Services\ActivityQuantity::next($progress, (int) $task->quantity_target, (int) $task->quantity_step, $request->input('direction'));
                $done = $progress >= (int) $task->quantity_target;
                if ($done === $wasDone) {
                    $task->update(['quantity_progress' => $progress]);
                    return ['success' => true, 'quantity_progress' => $progress, 'reload' => false, 'completion_notice' => null];
                }
            } else {
                $done = $request->has('completed') ? $request->boolean('completed') : !$wasDone;
            }
            $balanceBefore = CoinRewardService::balanceForUpdate($user);
            $celebrationBefore = $done && !$wasDone ? CompletionCelebration::snapshot($user) : null;
            $goalWasCompleted = (bool) $task->goal?->is_completed;
            $milestoneWasCompleted = (bool) $task->milestone?->is_completed;
            if ($done !== $wasDone) {
                if (!$wasDone && app(TaskXpService::class)->mode($user) === UserPreference::XP_SYSTEM) {
                    app(TaskXpService::class)->syncOpenTask($task);
                }
                if ($quantitative)
                    $task->quantity_progress = $progress;
                $task->completed_at = $done ? now() : null;
                $task->status_id = $done
                    ? TaskStatus::whereRaw("LOWER(name)='completed'")->first()?->id
                    : TaskStatus::orderBy('order')->first()?->id;
                $task->save();
                if (!$done) {
                    if (app(TaskXpService::class)->mode($user) === UserPreference::XP_SYSTEM)
                        app(TaskXpService::class)->syncOpenTask($task);
                    elseif ($task->manual_points !== null)
                        $task->update(['points' => $task->manual_points]);
                }
                if ($done) {
                    GamificationService::registerStreak($user);
                    BadgeAwardingService::check($user, 'streak');
                }
            }
            PointsService::syncTaskCompletion($task);
            BadgeAwardingService::check($user, 'task');
            if ($task->goal)
                GamificationService::recalcGoalAndMilestones($task->goal);
            PointsService::syncUserGamification($user);
            $task->refresh()->load('status', 'milestone', 'goal');
            $user->load('gameDetails', 'categoryLevels');
            $key = 'lookup.tasks.status.' . Str::slug($task->status?->name ?? '', '_');
            $coinsEarned = max(0, (int) $user->gameDetails->coins - $balanceBefore);
            return [
                'success' => true,
                'completion_notice' => $done && !$wasDone
                    ? app(AdaptiveFeedbackService::class)->completion(
                        $user,
                        'task',
                        [
                            ...CompletionCelebration::changes($user, $celebrationBefore),
                            'coins' => $coinsEarned,
                        ],
                        !$goalWasCompleted && (bool) $task->goal?->is_completed,
                        !$milestoneWasCompleted && (bool) $task->milestone?->is_completed
                    )
                    : null,
                'coins_earned' => $coinsEarned,
                'task_id' => $task->id,
                'quantity_progress' => (int) $task->quantity_progress,
                'reload' => $quantitative && $done !== $wasDone,
                'completed_at' => $task->completed_at,
                'status_id' => $task->status_id,
                'status_key' => $key,
                'status_label' => t($key),
                'status_color' => $task->status?->color,
                'milestone_progress' => $task->milestone?->progress,
                'goal_progress' => $task->goal?->progress,
                'xp' => $user->gameDetails->xp,
                'xp_next' => $user->gameDetails->xp_next,
                'level' => $user->gameDetails->level,
                'coins' => $user->gameDetails->coins,
                'category_xp' => $user->categoryLevels->mapWithKeys(fn($level) => [
                    $level->category_id => [
                        'xp' => $level->xp,
                        'xp_next' => $level->xp_next,
                    ]
                ]),
            ];
        });
        if ($request->expectsJson() && $request->has('direction') && ($result['reload'] ?? false)) {
            $request->session()->flash('completion_notice', $result['completion_notice']);
        }
        return $request->expectsJson() ? response()->json($result) : back()->with('completion_notice', $result['completion_notice']);
    }
}
