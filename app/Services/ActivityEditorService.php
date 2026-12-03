<?php

namespace App\Services;

use App\Support\AuthenticatedUser;

use App\Models\{Category, Habit, Task, TaskPriority, User};
use App\Models\Preferences\UserPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityEditorService
{
    public function __construct(private readonly TaskXpService $xp)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function formData(User $user, Task|Habit $activity): array
    {
        $data = [
            'categories' => Category::orderBy('order')->get(),
            'goals' => $user->goals()->whereNotNull('category_id')->orderBy('title')->get(),
            'priorities' => TaskPriority::orderBy('order')->get(),
            'systemXp' => $this->xp->mode($user) === UserPreference::XP_SYSTEM,
        ];
        if ($activity instanceof Habit) {
            return $data + [
                'habit' => $activity,
                'scheduleLocked' => $activity->exists && $activity->completions()->exists(),
                'history' => $activity->exists ? $activity->completions()->orderByDesc('period_start')->paginate(14) : null,
            ];
        }
        return $data + ['task' => $activity];
    }

    public function newHabit(User $user, ?string $calendarDate, ?int $sourceTaskId, ?int $goalId): Habit
    {
        $habit = new Habit([
            'starts_on' => $calendarDate ?? today('Europe/Vilnius'),
            'frequency' => 'daily',
            'weekdays' => range(1, 7),
            'timezone' => 'Europe/Vilnius',
        ]);
        if ($sourceTaskId !== null) {
            $task = Task::ownedBy($user)->findOrFail($sourceTaskId);
            $habit->fill($task->only('title', 'description', 'goal_id', 'category_id', 'points', 'manual_points', 'priority_id', 'quantity_target', 'quantity_unit', 'quantity_step'));
            $habit->source_task_id = $task->id;
        }
        if ($goalId !== null) {
            $goal = $user->goals()->whereNotNull('category_id')->findOrFail($goalId);
            $habit->goal()->associate($goal);
            $habit->category_id = $goal->category_id;
        }
        return $habit;
    }

    public function saveTask(Request $request, Task $task): void
    {
        $system = $this->xp->mode(AuthenticatedUser::get($request)) === UserPreference::XP_SYSTEM;
        DB::transaction(function () use ($request, $task, $system) {
            if ($task->exists) {
                $task = Task::ownedBy(AuthenticatedUser::get($request))->lockForUpdate()->findOrFail($task->id);
            }
            $done = (bool) $task->completed_at;
            /** @var array{title: string, description?: string|null, scheduled_on?: string|null, is_favorite?: bool|0|1|'0'|'1', is_important?: bool|0|1|'0'|'1', points?: int|string|bool|float, priority_id?: int|string|bool|float} $data Validated task fields. */
            $data = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string|max:10000',
                'scheduled_on' => 'nullable|date_format:Y-m-d',
                'is_favorite' => 'sometimes|boolean',
                'is_important' => 'sometimes|boolean',
                'points' => [Rule::excludeIf($system || $done), 'required', 'integer', 'min:0', 'max:100000'],
                'priority_id' => [Rule::excludeIf(!$system || $done), 'required', 'integer', Rule::exists('task_priorities', 'id')->whereIn('name', ['Low', 'Medium', 'High'])],
            ]);
            $data += ActivityQuantity::settings($request, $task, $done || (int) $task->quantity_progress > 0);
            $oldGoal = $task->goal;
            $data += $this->assignment($request, $task);
            if (!$done) {
                $data['points'] = $system
                    ? $this->xp->pointsForPriority((int) ($data['priority_id'] ?? throw new \LogicException('Validated priority is missing.')))
                    : ($data['points'] ?? throw new \LogicException('Validated points are missing.'));
                $data['manual_points'] = $system ? $task->manual_points : $data['points'];
            }
            $task->fill($data)->save();
            foreach (collect([$oldGoal, ($task->fresh() ?? throw new \LogicException('Saved task is missing.'))->goal])->filter()->unique('id') as $goal) {
                GamificationService::recalcGoalAndMilestones($goal);
            }
            PointsService::syncUserGamification($task->user ?? throw new \LogicException('Task owner is missing.'));
        });
    }

    public function saveHabit(Request $request, Habit $habit): void
    {
        $system = $this->xp->mode(AuthenticatedUser::get($request)) === UserPreference::XP_SYSTEM;
        /** @var array{title: string, description?: string|null, frequency: 'daily'|'weekly', weekdays?: array<array-key, int|string|bool|float>, timezone: string, starts_on: string, ends_on?: string|null, points?: int|string|bool|float, priority_id?: int|string|bool|float, source_task_id?: int|string|bool|float|null} $data Validated habit fields. */
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'frequency' => 'required|in:daily,weekly',
            'weekdays' => 'required_if:frequency,daily|array|max:7',
            'weekdays.*' => 'required|integer|between:1,7|distinct',
            'timezone' => 'required|timezone',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => ['nullable', 'date_format:Y-m-d', Rule::when(is_string($request->input('starts_on')), 'after_or_equal:starts_on')],
            'points' => [Rule::excludeIf($system), 'required', 'integer', 'min:0', 'max:100000'],
            'priority_id' => [Rule::excludeIf(!$system), 'required', 'integer', Rule::exists('task_priorities', 'id')->whereIn('name', ['Low', 'Medium', 'High'])],
            'source_task_id' => [Rule::excludeIf($habit->exists), 'nullable', 'integer', Rule::exists('tasks', 'id')->where('user_id', AuthenticatedUser::get($request)->id), 'unique:habits,source_task_id'],
        ]);
        $data['weekdays'] = $data['frequency'] === 'daily'
            ? array_map(static fn(int|string|bool|float $day): int => (int) $day, $data['weekdays'] ?? throw new \LogicException('Validated weekdays are missing.'))
            : [];
        if ($data['frequency'] === 'daily' && !$data['weekdays']) {
            throw ValidationException::withMessages(['weekdays' => t('plans.choose_days')]);
        }
        DB::transaction(function () use ($request, $habit, $data, $system) {
            if ($habit->exists) {
                $habit = Habit::where('user_id', AuthenticatedUser::get($request)->id)->whereKey($habit->id)->lockForUpdate()->firstOrFail();
                if ($habit->completions()->exists()) {
                    foreach (['frequency', 'weekdays', 'timezone', 'starts_on'] as $field) {
                        $old = $field === 'starts_on' ? $habit->starts_on->toDateString() : $habit->$field;
                        if ($data[$field] != $old) {
                            throw ValidationException::withMessages([$field => t('plans.schedule_locked')]);
                        }
                    }
                }
            }
            $data += ActivityQuantity::settings($request, $habit, $habit->exists && $habit->completions()->exists());
            $data['points'] = $system
                ? $this->xp->pointsForPriority((int) ($data['priority_id'] ?? throw new \LogicException('Validated priority is missing.')))
                : ($data['points'] ?? throw new \LogicException('Validated points are missing.'));
            $data['manual_points'] = $system ? $habit->manual_points : $data['points'];
            $data += $this->assignment($request);
            $habit->fill($data)->save();
            if (!empty($data['source_task_id'])) {
                $task = Task::ownedBy(AuthenticatedUser::get($request))->whereKey($data['source_task_id'])->lockForUpdate()->firstOrFail();
                $task->update(['archived_at' => now()]);
                if ($task->goal) {
                    GamificationService::recalcGoalAndMilestones($task->goal);
                }
                PointsService::syncUserGamification($habit->user ?? throw new \LogicException('Habit owner is missing.'));
            }
        });
    }

    public function toggleTaskArchive(Task $task): void
    {
        DB::transaction(function () use ($task) {
            $task->update(['archived_at' => $task->archived_at ? null : now()]);
            if ($task->goal) {
                GamificationService::recalcGoalAndMilestones($task->goal);
            }
            PointsService::syncUserGamification($task->user ?? throw new \LogicException('Task owner is missing.'));
        });
    }

    /**
     * @return array{goal_id?: int|null, category_id?: int|string|null}
     */
    private function assignment(Request $request, ?Task $task = null): array
    {
        $locked = $task && ($task->completed_at || $task->milestone_id);
        /** @var array{goal_id?: int|string|bool|float|null, category_id?: int|string|bool|float} $data Validated assignment fields. */
        $data = $request->validate([
            'goal_id' => ['nullable', 'integer'],
            'category_id' => [
                Rule::excludeIf($locked || $request->filled('goal_id')),
                'required',
                'integer',
                'exists:categories,id',
            ],
        ]);
        $goal = null;
        if (isset($data['goal_id'])) {
            $goal = AuthenticatedUser::get($request)->goals()->whereNotNull('category_id')->lockForUpdate()->find((int) $data['goal_id']);
            if (!$goal) {
                throw ValidationException::withMessages(['goal_id' => t('plans.invalid_linked_goal')]);
            }
        }
        if ($locked) {
            return [];
        }
        return ['goal_id' => $goal?->id, 'category_id' => $goal->category_id ?? (int) ($data['category_id'] ?? throw new \LogicException('Validated category is missing.'))];
    }
}
