<?php

namespace App\Services;

use App\Models\{Habit, PointsLog};
use App\Models\Preferences\UserPreference;
use Illuminate\Support\Facades\DB;

class HabitService
{
    /**
     * @return array{xp: int, level: int|null, badges: list<array{id: int, name: string, description: string, image: string|null}>, coins: int}|null
     */
    public function complete(Habit $habit, bool $completed): ?array
    {
        return $this->updateCompletion($habit, $completed, null)['reward'];
    }

    /**
     * @return array{success: true, quantity_progress: int, reload: bool, reward: array{xp: int, level: int|null, badges: list<array{id: int, name: string, description: string, image: string|null}>, coins: int}|null}
     */
    public function changeQuantity(Habit $habit, string $direction): array
    {
        return $this->updateCompletion($habit, null, $direction);
    }

    /**
     * @return array{success: true, quantity_progress: int, reload: bool, reward: array{xp: int, level: int|null, badges: list<array{id: int, name: string, description: string, image: string|null}>, coins: int}|null}
     */
    private function updateCompletion(Habit $habit, ?bool $completed, ?string $direction): array
    {
        return DB::transaction(function () use ($habit, $completed, $direction) {
            $habit = Habit::whereKey($habit->id)->lockForUpdate()->firstOrFail();
            abort_unless($habit->dueToday(), 422, t('plans.not_due'));
            $quantitative = (int) $habit->quantity_target > 0;
            abort_unless($quantitative === ($direction !== null), 422, t('quantity.use_controls'));
            $user = $habit->user ?? throw new \LogicException('Habit owner is missing.');
            $entry = $habit->completions()->where('period_start', $habit->period())->first();
            $wasDone = (bool) $entry?->completed_at;
            $progress = (int) ($entry->quantity_progress ?? 0);
            if ($direction !== null) {
                $progress = ActivityQuantity::next($progress, (int) $habit->quantity_target, (int) $habit->quantity_step, $direction);
                $completed = $progress >= (int) $habit->quantity_target;
            }
            if (!$entry && ($completed || $progress > 0)) {
                $xp = app(TaskXpService::class)->mode($user) === UserPreference::XP_SYSTEM
                    ? app(TaskXpService::class)->pointsForPriority((int) ($habit->priority_id
                        ?? (\App\Models\TaskPriority::where('name', 'Medium')->first()->id ?? null)))
                    : (int) $habit->points;
                $xp = BonusService::applyForContext($user, 'task_multiplication', $xp, $habit);
                $entry = $habit->completions()->create([
                    'period_start' => $habit->period(),
                    'awarded_xp' => $xp,
                    'category_id' => $habit->category_id,
                    'quantity_progress' => $progress,
                ]);
            }
            if ($quantitative && $entry) {
                $entry->update(['quantity_progress' => $progress]);
            }
            $reward = null;
            if ($completed !== $wasDone) {
                if ($entry === null) {
                    throw new \LogicException('Habit completion record is missing during a state change.');
                }
                $balanceBefore = CoinRewardService::balanceForUpdate($user);
                $celebrationBefore = $completed ? CompletionCelebration::snapshot($user) : null;
                $entry->update(['completed_at' => $completed ? now() : null]);
                if ($completed) {
                    CoinRewardService::awardActivity($user, 'habit_completed', $entry->id);
                    PointsLog::firstOrCreate(['habit_completion_id' => $entry->id], [
                        'user_id' => $habit->user_id,
                        'category_id' => $entry->category_id,
                        'type' => 'habit_completed',
                        'points' => $entry->awarded_xp,
                        'amount' => $entry->awarded_xp,
                    ]);
                    GamificationService::registerStreak($user);
                    BadgeAwardingService::check($user, 'streak');
                    BadgeAwardingService::check($user, 'habit');
                } else {
                    PointsLog::where('habit_completion_id', $entry->id)->delete();
                }
                PointsService::syncUserGamification($user);
                if ($celebrationBefore !== null) {
                    $game = $user->gameDetails ?? throw new \LogicException('Game details are missing after XP reconciliation.');
                    $reward = [
                        ...CompletionCelebration::changes($user, $celebrationBefore),
                        'coins' => max(0, (int) $game->coins - $balanceBefore),
                    ];
                }
            }
            return ['success' => true, 'quantity_progress' => $progress, 'reload' => $completed !== $wasDone, 'reward' => $reward];
        });
    }
}
