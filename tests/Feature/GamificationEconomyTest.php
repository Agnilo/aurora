<?php

namespace Tests\Feature;

use App\Models\{Badge, BadgeCategory, Bonus, BonusContext, Level, PointsLog, TaskPriority, UserStreak, XpRule};
use App\Services\{BadgeAwardingService, BonusService, CoinRewardService, GamificationService, LevelsService, PointsService, TaskXpService};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class GamificationEconomyTest extends AuroraModuleTestCase
{
    #[DataProvider('levelBoundaries')]
    public function test_total_xp_reaches_correct_level(int $xp, int $level, int $next, int $coins): void
    {
        LevelsService::syncTotalXp($this->owner->gameDetails, $xp);
        $game = $this->owner->gameDetails()->firstOrFail();
        $this->assertEquals($xp, $game->xp);
        $this->assertEquals($level, $game->level);
        $this->assertEquals($next, $game->xp_next);
        $this->assertEquals($coins, $game->coins);
    }

    public static function levelBoundaries(): array
    {
        return ['zero' => [0, 1, 100, 0], 'below first' => [99, 1, 100, 0], 'first' => [100, 2, 250, 5], 'below second' => [249, 2, 250, 5], 'second' => [250, 3, 450, 14], 'multi-level jump' => [400, 3, 450, 14], 'last threshold' => [450, 3, 450, 14], 'above last' => [1000, 3, 450, 14]];
    }

    public function test_removing_xp_does_not_reduce_achieved_level_or_duplicate_coins(): void
    {
        $game = $this->owner->gameDetails;
        LevelsService::syncTotalXp($game, 250);
        LevelsService::syncTotalXp($game, 0);
        $this->assertEquals(3, $game->fresh()->level);
        $this->assertEquals(0, $game->fresh()->xp);
        LevelsService::syncTotalXp($game, 250);
        $this->assertEquals(14, $game->fresh()->coins);
        $this->assertEquals(2, \App\Models\UserCoinAward::where('user_id', $this->owner->id)->where('award_type', 'level')->count());
    }

    public function test_category_progress_is_independent_and_retains_reached_level(): void
    {
        $a = $this->task(['points' => 100]);
        $b = $this->task(['category_id' => $this->otherArea->id, 'points' => 20]);
        $this->postJson('/lt/tasks/' . $a->id . '/toggle-complete', ['completed' => true])
            ->assertOk()->assertJsonPath('category_xp.' . $this->area->id . '.level', 2);
        $this->postJson('/lt/tasks/' . $b->id . '/toggle-complete', ['completed' => true])
            ->assertOk()->assertJsonPath('category_xp.' . $this->otherArea->id . '.level', 1);
        $first = $this->owner->categoryLevels()->where('category_id', $this->area->id)->firstOrFail();
        $second = $this->owner->categoryLevels()->where('category_id', $this->otherArea->id)->firstOrFail();
        $this->assertEquals(2, $first->level);
        $this->assertEquals(0, $first->xp);
        $this->assertEquals(115, $first->xp_next);
        $this->assertEquals(1, $second->level);
        $this->assertEquals(20, $second->xp);
        $this->postJson('/lt/tasks/' . $a->id . '/toggle-complete', ['completed' => false])->assertOk();
        $this->assertEquals(2, $first->fresh()->level);
        $this->assertEquals(20, $this->owner->gameDetails()->value('xp'));
    }

    public function test_award_identity_is_scoped_to_user_type_and_record(): void
    {
        $other = $this->onboardedUser();
        $this->assertTrue(CoinRewardService::awardOnce($this->owner, 'task_completed', 1, 3));
        $this->assertFalse(CoinRewardService::awardOnce($this->owner, 'task_completed', 1, 9));
        $this->assertTrue(CoinRewardService::awardOnce($this->owner, 'habit_completed', 1, 2));
        $this->assertTrue(CoinRewardService::awardOnce($other, 'task_completed', 1, 7));
        $this->assertEquals(5, $this->owner->gameDetails()->value('coins'));
        $this->assertEquals(7, $other->gameDetails()->value('coins'));
    }

    public function test_negative_coin_award_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CoinRewardService::awardOnce($this->owner, 'task_completed', 1, -1);
    }

    #[DataProvider('priorities')]
    public function test_default_difficulty_points(string $name, int $points): void
    {
        $id = TaskPriority::where('name', $name)->value('id');
        $this->assertSame($points, app(TaskXpService::class)->pointsForPriority($id));
    }
    public static function priorities(): array
    {
        return [['Low', 5], ['Medium', 10], ['High', 20]];
    }

    public function test_configured_difficulty_overrides_default_and_disabled_rule_awards_zero(): void
    {
        $rule = XpRule::create(['key' => 'task_difficulty_medium', 'label' => 'Medium', 'xp' => 42, 'active' => true]);
        $id = TaskPriority::where('name', 'Medium')->value('id');
        $this->assertSame(42, app(TaskXpService::class)->pointsForPriority($id));
        $rule->update(['active' => false]);
        $this->assertSame(0, app(TaskXpService::class)->pointsForPriority($id));
    }

    public function test_manual_points_are_restored_after_system_mode_without_changing_completed_tasks(): void
    {
        $open = $this->task(['points' => 37]);
        $done = $this->task(['points' => 63, 'completed_at' => now()]);
        $habit = $this->habit(['points' => 29]);
        $xp = app(TaskXpService::class);
        $xp->rememberManualPoints($this->owner);
        $this->preference(['xp_mode' => 'system']);
        $xp->syncOpenTasks($this->owner);
        $this->assertEquals(10, $open->fresh()->points);
        $this->assertEquals(10, $habit->fresh()->points);
        $this->assertEquals(63, $done->fresh()->points);
        $this->preference(['xp_mode' => 'manual']);
        $xp->restoreManualPoints($this->owner);
        $this->assertEquals(37, $open->fresh()->points);
        $this->assertEquals(29, $habit->fresh()->points);
        $this->assertEquals(63, $done->fresh()->points);
    }

    public function test_bonus_applies_only_to_matching_priority_and_active_rule(): void
    {
        $ctx = BonusContext::create(['key' => 'task_multiplication', 'label' => 'Task bonus', 'active' => true]);
        $bonus = Bonus::create(['key' => 'high_priority_test', 'label' => 'High bonus', 'type' => 'multiplier', 'value' => 1.5, 'bonus_context_id' => $ctx->id, 'active' => true]);
        $high = $this->task(['priority_id' => TaskPriority::where('name', 'High')->value('id')]);
        $low = $this->task(['priority_id' => TaskPriority::where('name', 'Low')->value('id')]);
        $this->assertSame(15, BonusService::applyForContext($this->owner, 'task_multiplication', 10, $high));
        $this->assertSame(10, BonusService::applyForContext($this->owner, 'task_multiplication', 10, $low));
        $bonus->update(['active' => false]);
        $this->assertSame(10, BonusService::applyForContext($this->owner, 'task_multiplication', 10, $high));
    }

    public function test_streak_counts_days_not_actions_and_resets_after_gap(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 23)->setTime(12, 0));
        try {
            $this->assertEquals(1, GamificationService::registerStreak($this->owner));
            $this->assertEquals(1, GamificationService::registerStreak($this->owner));
            $this->travel(1)->days();
            $this->assertEquals(2, GamificationService::registerStreak($this->owner));
            $this->travel(2)->days();
            GamificationService::syncStreakState($this->owner->fresh());
            $this->assertEquals(0, $this->owner->gameDetails()->value('streak_current'));
            $this->assertEquals(1, GamificationService::registerStreak($this->owner));
            $this->assertEquals(2, $this->owner->gameDetails()->value('streak_best'));
            $this->assertEquals(3, UserStreak::where('user_id', $this->owner->id)->count());
        } finally {
            $this->travelBack();
        }
    }

    public function test_badge_is_awarded_at_threshold_only_once_and_inactive_badge_is_ignored(): void
    {
        $category = BadgeCategory::create(['key' => 'task', 'label' => 'Tasks', 'active' => true]);
        $badge = Badge::create(['badge_category_id' => $category->id, 'key' => 'test_two', 'name' => 'Two tasks', 'description' => 'Two', 'condition' => ['tasks_completed' => 2]]);
        $inactive = Badge::create(['badge_category_id' => $category->id, 'key' => 'test_inactive', 'name' => 'Inactive', 'description' => 'Inactive', 'condition' => ['tasks_completed' => 1], 'active' => false]);
        $this->task(['completed_at' => now()]);
        $this->assertSame(0, BadgeAwardingService::check($this->owner, 'task'));
        $this->task(['completed_at' => now()]);
        $this->assertSame(1, BadgeAwardingService::check($this->owner, 'task'));
        $this->assertSame(0, BadgeAwardingService::check($this->owner, 'task'));
        $this->assertTrue($this->owner->badges()->whereKey($badge->id)->exists());
        $this->assertFalse($this->owner->badges()->whereKey($inactive->id)->exists());
    }

    public function test_zero_xp_goal_and_milestone_still_award_badges(): void
    {
        foreach (['milestones' => 'milestones_completed', 'goals' => 'goals_completed'] as $key => $threshold) {
            $category = BadgeCategory::create(['key' => $key, 'label' => $key, 'active' => true]);
            Badge::create(['badge_category_id' => $category->id, 'key' => 'test_' . $key, 'name' => $key, 'description' => 'Test', 'condition' => [$threshold => 1]]);
        }
        $goal = $this->goal();
        $stage = $goal->milestones()->create(['title' => 'Stage']);
        $task = $this->task(['milestone_id' => $stage->id, 'points' => 0]);
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk();
        $this->assertTrue($goal->fresh()->is_completed);
        $this->assertEquals(2, $this->owner->badges()->count());
        $this->assertEquals(0, $this->owner->pointsLog()->sum('amount'));
    }
}
