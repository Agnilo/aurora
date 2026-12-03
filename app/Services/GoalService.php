<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\PointsLog;
use App\Models\TaskPriority;
use App\Models\TaskStatus;
use App\Models\User;
use App\Models\Preferences\UserPreference;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type GoalTaskInput array{id?: int|string|bool|float|null, title?: string, points?: int|string|bool|float|null, status_id?: int|string|bool|float|null, type_id?: int|string|bool|float|null, priority_id?: int|string|bool|float|null}
 * @phpstan-type GoalMilestoneInput array{id?: int|string|bool|float|null, title?: string, deadline?: string|null, tasks?: array<array-key, GoalTaskInput>}
 */
class GoalService
{
    public function __construct(private TaskXpService $taskXp)
    {
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function create(array $validated, bool $systemXp): Goal
    {
        /** @var string|null $tags Validated goal tags. */
        $tags = $validated['tags'] ?? null;
        if (!empty($tags)) {
            $validated['tags'] = array_map('trim', explode(',', $tags));
        }

        return DB::transaction(function () use ($validated, $systemXp) {
            $goal = Goal::create(collect($validated)->except('milestones')->all());

            /** @var array<array-key, GoalMilestoneInput> $milestones Validated nested goal fields. */
            $milestones = $validated['milestones'] ?? [];
            foreach ($milestones as $milestoneData) {
                $milestone = $goal->milestones()->create([
                    'title' => $milestoneData['title'] ?? t('goals.untitled'),
                    'deadline' => $milestoneData['deadline'] ?? null,
                ]);

                foreach ($milestoneData['tasks'] ?? [] as $taskData) {
                    $manualPoints = $systemXp ? null : ($taskData['points'] ?? throw new \LogicException('Validated task points are missing.'));
                    $points = $systemXp
                        ? $this->taskXp->pointsForPriority((int) ($taskData['priority_id'] ?? throw new \LogicException('Validated task priority is missing.')))
                        : $manualPoints;
                    $milestone->tasks()->create([
                        'title' => $taskData['title'] ?? '',
                        'points' => $points,
                        'manual_points' => $manualPoints,
                        'category_id' => $goal->category_id,
                        'status_id' => $taskData['status_id'] ?? null,
                        'type_id' => $taskData['type_id'] ?? null,
                        'priority_id' => $taskData['priority_id'] ?? null,
                    ]);
                }
            }
            return $goal;
        });
    }

    /**
     * Validate against the owned, locked goal inside the transaction, before writing.
     * The caller supplies validation so this service does not depend on HTTP requests.
     *
     * @param callable(Goal, bool): array<string, mixed> $validate
     */
    public function update(User $owner, int|string $id, callable $validate): void
    {
        DB::transaction(function () use ($owner, $id, $validate) {
            $goal = $owner->goals()->with('milestones.tasks')->lockForUpdate()->whereKey($id)->firstOrFail();
            $user = $goal->user ?? throw new \LogicException('Goal owner is missing.');
            $systemXp = $this->taskXp->mode($user) === UserPreference::XP_SYSTEM;
            $oldCategory = $goal->category_id;
            $validated = $validate($goal, $systemXp);

            if (array_key_exists('tags', $validated)) {
                /** @var string|null $tags Validated goal tags. */
                $tags = $validated['tags'];
                $validated['tags'] = $tags ? array_map('trim', explode(',', $tags)) : [];
            }

            $goal->update(collect($validated)->except('milestones')->all());
            $newCategory = $goal->category_id;
            $categoryChanged = ($oldCategory != $newCategory);

            /** @var array<array-key, GoalMilestoneInput> $milestones Validated nested goal fields. */
            $milestones = $validated['milestones'] ?? [];
            $this->syncMilestones($goal, $milestones, $systemXp);

            if ($categoryChanged) {
                $this->syncCategory($goal, $newCategory);
            }

            $goal->refresh();
            $goal->load('milestones.tasks');
            GamificationService::recalcGoalAndMilestones($goal);
            BadgeAwardingService::check($user, 'task');
            PointsService::syncUserGamification($user);
        }, 3);
    }

    /**
     * @param array<array-key, GoalMilestoneInput> $milestones
     */
    private function syncMilestones(Goal $goal, array $milestones, bool $systemXp): void
    {
        /** @var array<int, int|string> $existingMilestones Database primary keys. */
        $existingMilestones = $goal->milestones()->pluck('id')->toArray();
        $submittedMilestones = [];

        foreach ($milestones as $mData) {
            $milestone = $goal->milestones()->updateOrCreate(
                ['id' => $mData['id'] ?? null],
                [
                    'title' => $mData['title'] ?? '',
                    'deadline' => $mData['deadline'] ?? null,
                ]
            );
            $submittedMilestones[] = $milestone->id;
            /** @var array<int, int|string> $existingTasks Database primary keys. */
            $existingTasks = $milestone->tasks()->pluck('id')->toArray();
            $submittedTasks = [];

            foreach (($mData['tasks'] ?? []) as $tData) {
                $previousTask = !empty($tData['id'])
                    ? $milestone->tasks()->lockForUpdate()->find((int) $tData['id'])
                    : null;

                $status = !empty($tData['status_id'])
                    ? TaskStatus::find((int) $tData['status_id'])
                    : null;
                $newCompleted = $status && strtolower($status->name) === 'completed';
                if ($previousTask?->quantity_target) {
                    $status = $previousTask->status;
                    $newCompleted = (bool) $previousTask->completed_at;
                }

                $priorityId = $systemXp
                    ? ($tData['priority_id'] ?? $previousTask->priority_id
                        ?? ($newCompleted && $previousTask?->completed_at ? null : $this->mediumPriorityId()))
                    : $previousTask?->priority_id;
                $points = $systemXp
                    ? ($previousTask?->completed_at && $newCompleted
                        ? $previousTask->points
                        : $this->taskXp->pointsForPriority((int) $priorityId))
                    : ($tData['points'] ?? $previousTask->points ?? 0);
                if ($previousTask?->completed_at && $newCompleted)
                    $points = $previousTask->points;
                $manualPoints = $systemXp ? $previousTask?->manual_points : $points;

                $task = $milestone->tasks()->updateOrCreate(
                    ['id' => $tData['id'] ?? null],
                    [
                        'title' => $tData['title'] ?? '',
                        'points' => $points,
                        'manual_points' => $manualPoints,
                        'status_id' => ($previousTask?->quantity_target ? $previousTask->status_id : ($tData['status_id'] ?? null)),
                        'type_id' => $tData['type_id'] ?? null,
                        'priority_id' => $priorityId,
                        'category_id' => $goal->category_id,
                    ]
                );

                $task->completed_at = $newCompleted ? ($previousTask->completed_at ?? now()) : null;
                $task->save();
                $task->refresh();
                $task->loadMissing(['priority', 'status']);

                if ($task->completed_at) {
                    PointsService::upsertTaskLog($task);
                } else {
                    PointsService::deleteTaskLog($task);
                }
                $submittedTasks[] = $task->id;
            }

            $toDelete = array_diff($existingTasks, $submittedTasks);
            if (!empty($toDelete)) {
                $tasksToDelete = $milestone->tasks()->whereIn('id', $toDelete)->get();
                foreach ($tasksToDelete as $t) {
                    PointsService::deleteTaskLog($t);
                }
                $milestone->tasks()->whereIn('id', $toDelete)->delete();
            }
        }

        $toDeleteMilestones = array_diff($existingMilestones, $submittedMilestones);
        if (!empty($toDeleteMilestones)) {
            $milestonesToDelete = $goal->milestones()->whereIn('id', $toDeleteMilestones)->with('tasks')->get();
            PointsLog::where('user_id', $goal->user_id)
                ->where('type', 'milestone_completed')
                ->whereIn('milestone_id', $milestonesToDelete->modelKeys())
                ->delete();
            foreach ($milestonesToDelete as $m) {
                foreach ($m->tasks as $t) {
                    PointsService::deleteTaskLog($t);
                }
            }
            $goal->milestones()->whereIn('id', $toDeleteMilestones)->delete();
        }
    }

    private function mediumPriorityId(): int|string|null
    {
        $id = TaskPriority::where('name', 'Medium')->value('id');
        if ($id === null || is_int($id) || is_string($id)) {
            return $id;
        }
        throw new \LogicException('Medium priority ID has an invalid type.');
    }

    /**
     * @param int|string|null $newCategory
     */
    private function syncCategory(Goal $goal, $newCategory): void
    {
        $goal->habits()->update(['category_id' => $newCategory]);
        $goal->directTasks()->update(['category_id' => $goal->category_id]);
        $goal->load('milestones.tasks');
        foreach ($goal->milestones as $m) {
            foreach ($m->tasks as $t) {
                $t->category_id = $goal->category_id;
                $t->save();
            }
        }

        $taskIds = $goal->tasks()->pluck('id');
        PointsLog::whereIn('task_id', $taskIds)->update(['category_id' => $goal->category_id]);
        PointsLog::where('goal_id', $goal->id)
            ->orWhereIn('milestone_id', $goal->milestones->pluck('id'))
            ->update(['category_id' => $goal->category_id]);
    }

    public function delete(User $owner, int|string $id): void
    {
        DB::transaction(function () use ($owner, $id) {
            $goal = $owner->goals()->with('milestones.tasks')->whereKey($id)->firstOrFail();
            $user = $goal->user ?? throw new \LogicException('Goal owner is missing.');

            PointsLog::where('goal_id', $goal->id)
                ->orWhereIn('milestone_id', $goal->milestones->pluck('id'))
                ->orWhereIn('task_id', $goal->tasks()->pluck('id'))
                ->delete();

            $goal->delete();
            PointsService::syncUserGamification($user);
        });
    }
}
