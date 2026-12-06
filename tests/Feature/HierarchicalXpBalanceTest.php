<?php

namespace Tests\Feature;

use App\Models\{Bonus, BonusContext, Task};
use App\Services\GamificationService;
use Tests\Support\AuroraModuleTestCase;

class HierarchicalXpBalanceTest extends AuroraModuleTestCase
{
    private function rule(string $contextKey, float $value, bool $active = true, string $type = 'multiplier'): Bonus
    {
        $context = BonusContext::firstOrCreate(['key' => $contextKey], ['label' => $contextKey, 'active' => true]);

        return Bonus::create([
            'key' => $contextKey . '_balance_test',
            'label' => 'Balance test',
            'bonus_context_id' => $context->id,
            'type' => $type,
            'value' => $value,
            'active' => $active,
        ]);
    }

    private function mark(Task $task, bool $done = true): void
    {
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => $done])->assertOk();
    }

    public function test_premiums_use_task_sum_and_do_not_compound_milestone_rewards(): void
    {
        $this->rule('milestone_multiplication', 1.2);
        $this->rule('goal_multiplication', 1.3);
        $goal = $this->goal();
        $a = $goal->milestones()->create(['title' => 'Stage A']);
        $b = $goal->milestones()->create(['title' => 'Stage B']);
        $first = $this->task(['milestone_id' => $a->id, 'points' => 5]);
        $second = $this->task(['milestone_id' => $a->id, 'points' => 10]);
        $third = $this->task(['milestone_id' => $b->id, 'points' => 20]);
        $direct = $this->task(['goal_id' => $goal->id, 'points' => 10]);
        $archived = $this->task(['goal_id' => $goal->id, 'points' => 999, 'archived_at' => now()]);

        $this->mark($first);
        $this->assertDatabaseMissing('points_log', ['milestone_id' => $a->id, 'type' => 'milestone_completed']);
        $this->mark($second);
        $this->assertDatabaseHas('points_log', ['milestone_id' => $a->id, 'type' => 'milestone_completed', 'amount' => 3]);
        $this->mark($third);
        $this->assertDatabaseHas('points_log', ['milestone_id' => $b->id, 'type' => 'milestone_completed', 'amount' => 4]);
        $this->assertDatabaseMissing('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed']);
        $this->mark($direct);

        $this->assertTrue($goal->fresh()->is_completed);
        $this->assertDatabaseMissing('points_log', ['task_id' => $archived->id]);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 13]);
        // 45 task XP + 7 milestone XP + floor(45 * .3) = 65.
        $this->assertEquals(65, $this->owner->pointsLog()->sum('amount'));
        $coins = $this->owner->gameDetails()->value('coins');
        $this->mark($direct);
        $this->assertEquals(65, $this->owner->pointsLog()->sum('amount'));
        $this->mark($second, false);
        $this->assertDatabaseMissing('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed']);
        $this->assertDatabaseMissing('points_log', ['milestone_id' => $a->id, 'type' => 'milestone_completed']);
        $this->assertDatabaseHas('points_log', ['milestone_id' => $b->id, 'type' => 'milestone_completed', 'amount' => 4]);
        $this->mark($second);
        $this->assertEquals(65, $this->owner->pointsLog()->sum('amount'));
        $this->assertEquals($coins, $this->owner->gameDetails()->value('coins'));
    }

    public function test_existing_rewards_are_preserved_after_admin_changes(): void
    {
        $stageRule = $this->rule('milestone_multiplication', 1.2);
        $goalRule = $this->rule('goal_multiplication', 1.3);
        $goal = $this->goal();
        $stage = $goal->milestones()->create(['title' => 'Stage']);
        $task = $this->task(['milestone_id' => $stage->id, 'points' => 10]);
        $this->mark($task);
        $this->assertDatabaseHas('points_log', ['milestone_id' => $stage->id, 'amount' => 2]);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'amount' => 3]);
        $stageRule->update(['value' => 2]);
        $goalRule->update(['active' => false]);
        GamificationService::recalcGoalAndMilestones($goal->fresh());
        $this->assertDatabaseHas('points_log', ['milestone_id' => $stage->id, 'amount' => 2]);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'amount' => 3]);
    }

    public function test_disabled_rule_awards_zero_and_zero_is_preserved_when_enabled(): void
    {
        $rule = $this->rule('goal_multiplication', 1.3, false);
        $goal = $this->goal();
        $task = $this->task([
            'goal_id' => $goal->id,
            'points' => 20,
            'manual_points' => 20
        ]);
        $this->mark($task);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 0]);
        $rule->update(['active' => true]);
        GamificationService::recalcGoalAndMilestones($goal->fresh());
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 0]);
        $this->mark($task, false);
        $this->mark($task);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 6]);
    }

    public function test_only_earned_task_xp_is_counted_even_if_task_has_no_reward_log(): void
    {
        $goal = $this->goal();
        $stage = $goal->milestones()->create(['title' => 'Stage']);
        $this->task(['milestone_id' => $stage->id, 'points' => 999, 'completed_at' => now()]);
        $task = $this->task(['milestone_id' => $stage->id, 'points' => 5]);
        $this->mark($task);
        $this->assertDatabaseHas('points_log', ['milestone_id' => $stage->id, 'amount' => 1]);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'amount' => 1]);
    }

    public function test_flat_bonus_is_not_awarded_for_zero_xp(): void
    {
        $this->rule('milestone_multiplication', 10, true, 'flat');
        $this->rule('goal_multiplication', 20, true, 'flat');
        $goal = $this->goal();
        $stage = $goal->milestones()->create(['title' => 'Stage']);
        $task = $this->task(['milestone_id' => $stage->id, 'points' => 0]);
        $this->mark($task);
        $this->assertEquals(0, $this->owner->pointsLog()->sum('amount'));
        $this->assertDatabaseHas('points_log', ['milestone_id' => $stage->id, 'amount' => 0]);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'amount' => 0]);
    }
}
