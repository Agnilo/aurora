<?php

namespace App\Services;

use App\Models\{Task, TaskStatus};
use App\Models\Preferences\UserPreference;
use App\Services\Preferences\AdaptiveFeedbackService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TaskService
{
    /**
     * @return array<string, mixed>
     */
    public function toggleComplete(Task $task, int $userId, ?bool $completed = null, ?string $direction = null): array
    {
        return DB::transaction(function () use ($task, $userId, $completed, $direction) {
            $task = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_if($task->archived_at !== null, 422, t('plans.archived'));
            abort_unless((int) $task->user_id === $userId, 403);
            $user = $task->user ?? throw new \LogicException('Task owner is missing.');
            $wasDone = (bool) $task->completed_at;
            $quantitative = (int) $task->quantity_target > 0;
            abort_unless($quantitative === ($direction !== null), 422, t('quantity.use_controls'));
            $progress = (int) $task->quantity_progress;
            if ($direction !== null) {
                $progress = ActivityQuantity::next($progress, (int) $task->quantity_target, (int) $task->quantity_step, $direction);
                $done = $progress >= (int) $task->quantity_target;
                if ($done === $wasDone) {
                    $task->update(['quantity_progress' => $progress]);
                    return ['success' => true, 'quantity_progress' => $progress, 'reload' => false, 'completion_notice' => null];
                }
            } else {
                $done = $completed ?? !$wasDone;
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
            $game = $user->gameDetails ?? throw new \LogicException('Game details are missing after XP reconciliation.');
            $key = 'lookup.tasks.status.' . Str::slug($task->status->name ?? '', '_');
            $coinsEarned = max(0, (int) $game->coins - $balanceBefore);
            return [
                'success' => true,
                'completion_notice' => $celebrationBefore !== null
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
                'xp' => $game->xp,
                'xp_next' => $game->xp_next,
                'level' => $game->level,
                'coins' => $game->coins,
                'category_xp' => $user->categoryLevels->mapWithKeys(fn($level) => [
                    $level->category_id => [
                        'xp' => $level->xp,
                        'xp_next' => $level->xp_next,
                        'level' => $level->level,
                    ]
                ]),
            ];
        });
    }
}
