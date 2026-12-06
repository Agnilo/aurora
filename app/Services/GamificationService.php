<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\Milestone;
use App\Models\PointsLog;
use App\Models\User;
use App\Models\UserStreak;
use App\Models\Bonus;
use App\Models\BonusContext;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public static function recalcGoalAndMilestones(Goal $goal): void
    {
        $goal->loadMissing(['milestones.tasks.priority']);
        $goalWasCompleted = (bool) $goal->is_completed;
        $completedMilestones = $goal->milestones->filter(fn($milestone) => (bool) $milestone->is_completed)->pluck('id')->all();

        self::recalcGoalProgress($goal);

        $goal->refresh();
        $goal->loadMissing(['milestones.tasks.pointsLog']);

        self::syncMilestoneBonusLogs($goal);
        self::syncGoalBonusLog($goal);

        foreach ($goal->milestones as $milestone) {
            if ($milestone->is_completed && !in_array($milestone->id, $completedMilestones, true)) {
                CoinRewardService::awardActivity($goal->user ?? throw new \LogicException('Goal owner is missing.'), 'milestone_completed', $milestone->id);
            }
        }
        if ($goal->is_completed && !$goalWasCompleted) {
            CoinRewardService::awardActivity($goal->user ?? throw new \LogicException('Goal owner is missing.'), 'goal_completed', $goal->id);
        }
    }

    public static function recalcGoalProgress(Goal $goal): void
    {
        $goal->loadMissing('milestones.tasks');

        $goalTotalTasks = 0;
        $goalDoneTasks = 0;

        foreach ($goal->milestones as $milestone) {
            $total = $milestone->tasks->filter(fn($task) => !$task->archived_at || $task->completed_at)->count();
            $done = $milestone->tasks->filter(fn($task) => !$task->archived_at || $task->completed_at)->whereNotNull('completed_at')->count();

            $milestone->progress = $total > 0 ? (int) floor(($done / $total) * 100) : 0;
            $milestone->is_completed = ($milestone->progress >= 100);
            $milestone->save();

            $goalTotalTasks += $total;
            $goalDoneTasks += $done;
        }

        $direct = $goal->directTasks()->forGoalProgress()->get();
        $goalTotalTasks += $direct->count();
        $goalDoneTasks += $direct->whereNotNull('completed_at')->count();

        $goal->progress = $goalTotalTasks > 0 ? max(0, (int) floor(($goalDoneTasks / $goalTotalTasks) * 100)) : 0;
        $goal->is_completed = ($goal->progress >= 100);
        $goal->save();
    }

    private static function syncMilestoneBonusLogs(Goal $goal): void
    {
        foreach ($goal->milestones as $milestone) {
            $shouldHave = (bool) $milestone->is_completed;

            $log = PointsLog::where('milestone_id', $milestone->id)
                ->where('type', 'milestone_completed')
                ->first();

            $xp = $shouldHave && $log === null ? self::calculateMilestoneXp($milestone) : (int) ($log->amount ?? 0);

            if ($shouldHave) {
                if (!$log) {
                    PointsLog::create([
                        'user_id' => $goal->user_id,
                        'category_id' => $goal->category_id,
                        'milestone_id' => $milestone->id,
                        'points' => $xp,
                        'amount' => $xp,
                        'type' => 'milestone_completed',
                    ]);
                } else {
                    $log->category_id = $goal->category_id;
                    $log->save();
                }
            } elseif ($log) {
                $log->delete();
            }

            if ($shouldHave && (!$log || $xp <= 0)) {
                BadgeAwardingService::check($goal->user ?? throw new \LogicException('Goal owner is missing.'), 'milestones');
            }
        }
    }

    private static function syncGoalBonusLog(Goal $goal): void
    {
        $shouldHave = (bool) $goal->is_completed;

        $log = PointsLog::where('goal_id', $goal->id)
            ->where('type', 'goal_completed')
            ->first();

        $xp = $shouldHave && $log === null ? self::calculateGoalXp($goal) : (int) ($log->amount ?? 0);

        if ($shouldHave) {
            if (!$log) {
                PointsLog::create([
                    'user_id' => $goal->user_id,
                    'category_id' => $goal->category_id,
                    'goal_id' => $goal->id,
                    'points' => $xp,
                    'amount' => $xp,
                    'type' => 'goal_completed',
                ]);
            } else {
                $log->category_id = $goal->category_id;
                $log->save();
            }
        } elseif ($log) {
            $log->delete();
        }

        if ($shouldHave && (!$log || $xp <= 0)) {
            BadgeAwardingService::check($goal->user ?? throw new \LogicException('Goal owner is missing.'), 'goals');
        }
    }

    /** Only actual, recorded task XP contributes to completion premiums. */
    private static function earnedTaskXp(Task $task): int
    {
        if ($task->completed_at === null) {
            return 0;
        }

        $task->loadMissing('pointsLog');
        $log = $task->pointsLog;

        return $log !== null && $log->type === 'task_completed'
            ? max(0, (int) $log->amount)
            : 0;
    }

    /** The multiplier includes the base: 1.2 means 20% additional XP, not 120%. */
    private static function completionPremium(string $contextKey, int $baseXp, float $defaultMultiplier): int
    {
        if ($baseXp <= 0) {
            return 0;
        }

        $context = BonusContext::where('key', $contextKey)->first();
        if ($context !== null && !$context->active) {
            return 0;
        }

        $rules = Bonus::query()
            ->whereHas('bonusContext', fn($query) => $query->where('key', $contextKey))
            ->orderByRaw("type = 'flat' DESC")
            ->orderBy('id')
            ->get();
        $rule = $rules->first(fn(Bonus $bonus) => $bonus->active);

        // A missing configuration uses the documented default. Explicitly disabled
        // rules award nothing. Flat rules remain optional administrator overrides.
        if ($rule === null && $rules->isNotEmpty()) {
            return 0;
        }
        if ($rule !== null && $rule->type === 'flat') {
            return max(0, (int) floor($rule->value));
        }
        $multiplier = $rule->value ?? $defaultMultiplier;
        // Avoid binary floating-point artefacts such as floor(10 * (1.2 - 1)) = 1.
        return max(0, (int) floor(round($baseXp * ($multiplier - 1), 8)));
    }

    public static function calculateMilestoneXp(Milestone $milestone): int
    {
        if (!$milestone->is_completed) {
            return 0;
        }

        $milestone->loadMissing('tasks.pointsLog');
        $baseXp = 0;
        foreach ($milestone->tasks as $task) {
            $baseXp += self::earnedTaskXp($task);
        }

        return self::completionPremium('milestone_multiplication', $baseXp, 1.2);
    }

    public static function calculateGoalXp(Goal $goal): int
    {
        if (!$goal->is_completed) {
            return 0;
        }

        $goal->loadMissing('milestones.tasks.pointsLog');
        $baseXp = 0;
        // Nested and direct tasks are disjoint. Never include milestone premiums
        // themselves or the XP of recurring habits in the goal premium base.
        foreach ($goal->milestones as $milestone) {
            foreach ($milestone->tasks as $task) {
                $baseXp += self::earnedTaskXp($task);
            }
        }
        foreach ($goal->directTasks()->forGoalProgress()->with('pointsLog')->get() as $task) {
            $baseXp += self::earnedTaskXp($task);
        }

        return self::completionPremium('goal_multiplication', $baseXp, 1.3);
    }

    public static function giveCoins(User $user, int $amount = 1): void
    {
        DB::transaction(function () use ($user, $amount) {
            $game = $user->gameDetails()->lockForUpdate()->firstOrCreate([]);
            $game->increment('coins', $amount);
            $user->unsetRelation('gameDetails');
        });
    }

    public static function registerStreak(User $user): ?int
    {
        return DB::transaction(function () use ($user) {
            $game = $user->gameDetails()->lockForUpdate()->firstOrCreate([]);
            $today = Carbon::today();

            $existing = UserStreak::where('user_id', $user->id)
                ->where('activity_date', $today)
                ->first();

            if ($existing) {
                self::applyStreakBonus($user, $existing->streak_day);
                return $existing->streak_day;
            }

            $last = UserStreak::where('user_id', $user->id)
                ->orderByDesc('activity_date')
                ->first();

            $streakDay = ($last && $last->activity_date->isYesterday())
                ? $last->streak_day + 1
                : 1;

            UserStreak::create([
                'user_id' => $user->id,
                'activity_date' => $today,
                'streak_day' => $streakDay,
            ]);

            $game->streak_current = $streakDay;
            $game->streak_best = max($game->streak_best, $streakDay);
            $game->last_activity_date = $today;
            $game->save();
            $user->unsetRelation('gameDetails');

            self::applyStreakBonus($user, $streakDay);

            return $streakDay;
        });
    }

    public static function syncStreakState(User $user): void
    {
        $game = self::game($user);

        if (!$game->last_activity_date) {
            return;
        }

        $last = Carbon::parse($game->last_activity_date)->startOfDay();
        $today = Carbon::today();

        if ($game->streak_current > 0 && $last->lt($today->copy()->subDay())) {
            $game->streak_current = 0;
            $game->save();
        }
    }

    public static function applyStreakBonus(User $user, int $streakDay): void
    {
        $bonus = Bonus::query()
            ->where('active', true)
            ->whereHas('bonusContext', fn($q) => $q->where('key', 'streak'))
            ->where('streak_days', $streakDay)
            ->where('type', 'flat')
            ->orderBy('id')
            ->first();

        if (!$bonus) {
            return;
        }

        DB::transaction(function () use ($user, $bonus, $streakDay) {
            if (!CoinRewardService::awardOnce($user, 'streak', $bonus->id, CoinRewardService::streakCoins($streakDay))) {
                return;
            }

            PointsLog::create([
                'user_id' => $user->id,
                'points' => (int) $bonus->value,
                'amount' => (int) $bonus->value,
                'type' => 'streak',
                'meta' => [
                    'day' => $streakDay,
                ],
            ]);
        });
    }

    /**
     * @return array{day: int, coins: int, xp: int}|null
     */
    public static function nextStreakReward(int $currentStreak, ?User $user = null): ?array
    {
        // Match the bonus actually selected by applyStreakBonus, including
        // deterministic handling of legacy duplicate thresholds.
        $eligible = Bonus::query()
            ->where('active', true)
            ->whereHas('bonusContext', fn($q) => $q->where('key', 'streak'))
            ->where('type', 'flat')
            ->where('streak_days', '>', max(0, $currentStreak));

        $query = (clone $eligible)->whereIn('id', (clone $eligible)
            ->selectRaw('MIN(id)')->groupBy('streak_days'));

        if ($user !== null) {
            $query->whereNotIn('id', \App\Models\UserCoinAward::query()
                ->select('awardable_id')
                ->where('user_id', $user->id)
                ->where('award_type', 'streak'));
        }

        $bonus = $query->orderBy('streak_days')->orderBy('id')->first();
        if (!$bonus) {
            return null;
        }

        return [
            'day' => (int) $bonus->streak_days,
            'coins' => CoinRewardService::streakCoins((int) $bonus->streak_days),
            'xp' => (int) $bonus->value,
        ];
    }

    /**
     * @return \App\Models\UserGameDetail
     */
    private static function game(User $user)
    {
        return $user->gameDetails ?: $user->gameDetails()->create([
            'level' => 1,
            'xp' => 0,
            'xp_next' => 100,
            'coins' => 0,
            'streak_current' => 0,
            'streak_best' => 0,
            'last_activity_date' => null,
        ]);
    }
}
