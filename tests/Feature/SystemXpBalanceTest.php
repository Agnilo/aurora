<?php

namespace Tests\Feature;

use App\Models\{Bonus, BonusContext, PointsLog, TaskPriority, XpRule};
use App\Services\{GamificationService, HabitService, PointsService};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class SystemXpBalanceTest extends AuroraModuleTestCase
{
    private function priorityBonus(string $priority, string $type, float $value): Bonus
    {
        $context = BonusContext::firstOrCreate(['key' => 'task_multiplication'], ['label' => 'Priority bonus', 'active' => true]);

        return Bonus::create([
            'key' => 'balance_' . $priority . '_priority',
            'label' => 'Balance test',
            'bonus_context_id' => $context->id,
            'type' => $type,
            'value' => $value,
            'active' => true,
        ]);
    }

    #[DataProvider('difficultyCases')]
    public function test_system_difficulty_is_final_xp_for_tasks_and_habits(string $priority, int $xp): void
    {
        $this->preference(['xp_mode' => 'system']);
        $this->priorityBonus('medium', 'multiplier', 1.5);
        $this->priorityBonus('high', 'multiplier', 2);
        $id = TaskPriority::where('name', ucfirst($priority))->firstOrFail()->id;
        XpRule::updateOrCreate(['key' => 'task_difficulty_' . $priority], ['label' => 'Test', 'xp' => $xp, 'active' => true]);
        $task = $this->task(['priority_id' => $id, 'points' => 999]);
        $habit = $this->habit(['priority_id' => $id, 'points' => 999]);

        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk();
        app(HabitService::class)->complete($habit, true);

        $this->assertDatabaseHas('points_log', ['task_id' => $task->id, 'type' => 'task_completed', 'amount' => $xp]);
        $entry = $habit->completions()->firstOrFail();
        $this->assertEquals($xp, $entry->awarded_xp);
        $this->assertDatabaseHas('points_log', ['habit_completion_id' => $entry->id, 'type' => 'habit_completed', 'amount' => $xp]);
    }

    public static function difficultyCases(): array
    {
        return ['low' => ['low', 5], 'medium' => ['medium', 10], 'high' => ['high', 20]];
    }

    public function test_disabled_system_rule_cannot_be_increased_by_a_flat_priority_bonus(): void
    {
        $this->preference(['xp_mode' => 'system']);
        $this->priorityBonus('high', 'flat', 50);
        $id = TaskPriority::where('name', 'High')->firstOrFail()->id;
        XpRule::updateOrCreate(['key' => 'task_difficulty_high'], ['label' => 'Test', 'xp' => 20, 'active' => false]);
        $task = $this->task(['priority_id' => $id]);
        $habit = $this->habit(['priority_id' => $id]);

        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk();
        app(HabitService::class)->complete($habit, true);

        $this->assertDatabaseHas('points_log', ['task_id' => $task->id, 'type' => 'task_completed', 'amount' => 0]);
        $this->assertEquals(0, $habit->completions()->firstOrFail()->awarded_xp);
    }

    public function test_manual_mode_keeps_existing_priority_bonus_and_system_mode_keeps_earned_xp(): void
    {
        $this->preference(['xp_mode' => 'manual']);
        $this->priorityBonus('high', 'multiplier', 2);
        $priority = TaskPriority::where('name', 'High')->firstOrFail()->id;
        $goal = $this->goal();
        $milestone = $goal->milestones()->create(['title' => 'Stage']);
        $task = $this->task(['milestone_id' => $milestone->id, 'priority_id' => $priority, 'points' => 20, 'manual_points' => 20]);
        // Leave the stage open until after switching XP modes.
        $next = $this->task(['milestone_id' => $milestone->id, 'priority_id' => $priority, 'points' => 20]);
        $habit = $this->habit(['priority_id' => $priority, 'points' => 20]);
        $url = '/lt/tasks/' . $task->id . '/toggle-complete';
        $this->postJson($url, ['completed' => true])->assertOk();
        app(HabitService::class)->complete($habit, true);
        $entry = $habit->completions()->firstOrFail();
        $this->assertEquals(40, $entry->awarded_xp);
        $this->assertDatabaseHas('points_log', ['task_id' => $task->id, 'amount' => 40]);

        $this->preference(['xp_mode' => 'system']);
        XpRule::updateOrCreate(['key' => 'task_difficulty_high'], ['label' => 'Test', 'xp' => 20, 'active' => true]);
        $this->postJson($url, ['completed' => true])->assertOk();
        $this->postJson('/lt/tasks/' . $next->id . '/toggle-complete', ['completed' => true])->assertOk();

        $this->assertDatabaseHas('points_log', ['task_id' => $task->id, 'amount' => 40]);
        $this->assertDatabaseHas('points_log', ['task_id' => $next->id, 'amount' => 20]);
        $this->assertDatabaseHas('points_log', ['habit_completion_id' => $entry->id, 'amount' => 40]);
        $this->assertSame(40, PointsService::historicalOrCalculatedXp($task->fresh()));
        // Missing rules use the default 20% premium on the historical 40 + 20 XP.
        $this->assertSame(12, GamificationService::calculateMilestoneXp($milestone->fresh()));
        $this->assertDatabaseHas('points_log', ['milestone_id' => $milestone->id, 'type' => 'milestone_completed', 'amount' => 12]);
    }

    public function test_completed_parent_rewards_are_not_removed_if_current_calculation_is_zero(): void
    {
        $goal = $this->goal(['is_completed' => true, 'progress' => 100]);
        $milestone = $goal->milestones()->create(['title' => 'Stage', 'is_completed' => true, 'progress' => 100]);
        $task = $this->task(['milestone_id' => $milestone->id, 'points' => 0, 'completed_at' => now()]);
        foreach ([['task_id' => $task->id, 'type' => 'task_completed', 'amount' => 0], ['milestone_id' => $milestone->id, 'type' => 'milestone_completed', 'amount' => 12], ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 15]] as $record) {
            PointsLog::create($record + ['user_id' => $this->owner->id, 'category_id' => $this->area->id, 'points' => $record['amount']]);
        }

        GamificationService::recalcGoalAndMilestones($goal);

        $this->assertDatabaseHas('points_log', ['milestone_id' => $milestone->id, 'type' => 'milestone_completed', 'amount' => 12]);
        $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 15]);
    }
}
