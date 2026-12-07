<?php

namespace Tests\Feature;

use App\Models\{Goal, Habit, Task, TaskPriority};
use App\Services\HabitService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class ActivityLifecycleTest extends AuroraModuleTestCase
{
    public function test_goal_creation_persists_nested_ownership_and_category(): void
    {
        $this->post('/lt/goals', ['title' => 'New goal', 'category_id' => $this->area->id, 'tags' => 'one, two', 'milestones' => [['title' => 'Stage', 'tasks' => [['title' => 'Nested task', 'points' => 7]]]]])->assertRedirect('/lt/tikslai')->assertSessionHasNoErrors();
        $goal = $this->owner->goals()->where('title', 'New goal')->firstOrFail();
        $this->assertSame(['one', 'two'], $goal->tags);
        $stage = $goal->milestones()->firstOrFail();
        $task = $stage->tasks()->firstOrFail();
        $this->assertEquals($this->owner->id, $task->user_id);
        $this->assertEquals($goal->id, $task->goal_id);
        $this->assertEquals($this->area->id, $task->category_id);
        $this->assertEquals(7, $task->manual_points);
    }

    public function test_goal_without_milestones_accepts_direct_task(): void
    {
        $this->post('/lt/goals', ['title' => 'Simple goal', 'category_id' => $this->area->id])->assertRedirect('/lt/tikslai')->assertSessionHasNoErrors();
        $goal = $this->owner->goals()->where('title', 'Simple goal')->firstOrFail();
        $this->post('/lt/tasks', $this->taskInput(['goal_id' => $goal->id]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, $goal->directTasks()->count());
        $this->assertSame(0, $goal->milestones()->count());
    }

    public function test_goal_category_change_cascades_to_activities_and_task_xp(): void
    {
        $goal = $this->goal();
        $stage = $goal->milestones()->create(['title' => 'Stage']);
        $nested = $this->task(['milestone_id' => $stage->id]);
        $direct = $this->task(['goal_id' => $goal->id]);
        $habit = $this->habit(['goal_id' => $goal->id]);
        $this->postJson('/lt/tasks/' . $nested->id . '/toggle-complete', ['completed' => true])->assertOk();
        $this->patch('/lt/goals/' . $goal->id, ['title' => 'Renamed', 'category_id' => $this->otherArea->id, 'milestones' => [['id' => $stage->id, 'title' => 'Stage', 'tasks' => [['id' => $nested->id, 'title' => $nested->title, 'points' => 10, 'status_id' => $nested->fresh()->status_id]]]]])->assertSessionHasNoErrors()->assertRedirect('/lt/tikslai');
        foreach ([$nested, $direct, $habit] as $activity) {
            $this->assertEquals($this->otherArea->id, $activity->fresh()->category_id);
        }
        $this->assertDatabaseHas('points_log', ['task_id' => $nested->id, 'category_id' => $this->otherArea->id, 'type' => 'task_completed']);
    }

    public function test_removing_milestone_removes_its_xp_and_tasks(): void
    {
        $goal = $this->goal();
        $stage = $goal->milestones()->create(['title' => 'Stage']);
        $task = $this->task(['milestone_id' => $stage->id]);
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk();
        $this->assertDatabaseHas('points_log', ['milestone_id' => $stage->id, 'type' => 'milestone_completed']);
        $this->patch('/lt/goals/' . $goal->id, ['title' => $goal->title, 'category_id' => $this->area->id, 'milestones' => []])->assertSessionHasNoErrors()->assertRedirect('/lt/tikslai');
        $this->assertDatabaseMissing('milestones', ['id' => $stage->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->assertSame(0, $this->owner->pointsLog()->count());
        $this->assertEquals(0, $goal->fresh()->progress);
    }

    public function test_goal_deletion_removes_tasks_and_xp_but_preserves_linked_habit(): void
    {
        $goal = $this->goal();
        $task = $this->task(['goal_id' => $goal->id]);
        $habit = $this->habit(['goal_id' => $goal->id]);
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk();
        $this->delete('/lt/goals/' . $goal->id)->assertRedirect('/lt/tikslai');
        $this->assertDatabaseMissing('goals', ['id' => $goal->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->assertNull($habit->fresh()->goal_id);
        $this->assertSame(0, $this->owner->pointsLog()->count());
    }

    public function test_foreign_milestone_cannot_be_submitted_to_goal(): void
    {
        $goal = $this->goal();
        $foreign = $this->goal(['user_id' => $this->onboardedUser()->id]);
        $stage = $foreign->milestones()->create(['title' => 'Private stage']);
        $this->patchJson('/lt/goals/' . $goal->id, ['title' => 'Altered', 'category_id' => $this->area->id, 'milestones' => [['id' => $stage->id, 'title' => 'Intrusion']]])->assertUnprocessable()->assertJsonValidationErrors('milestones.0.id');
        $this->assertSame('Private stage', $stage->fresh()->title);
        $this->assertSame('Test goal', $goal->fresh()->title);
    }

    public function test_task_cannot_be_moved_to_another_milestone_via_nested_update(): void
    {
        $goal = $this->goal();
        $a = $goal->milestones()->create(['title' => 'A']);
        $b = $goal->milestones()->create(['title' => 'B']);
        $task = $this->task(['milestone_id' => $a->id]);
        $this->patchJson('/lt/goals/' . $goal->id, ['title' => $goal->title, 'category_id' => $this->area->id, 'milestones' => [['id' => $b->id, 'title' => 'B', 'tasks' => [['id' => $task->id, 'title' => 'Moved', 'points' => 10]]]]])->assertUnprocessable()->assertJsonValidationErrors('milestones.0.tasks.0.id');
        $this->assertEquals($a->id, $task->fresh()->milestone_id);
    }

    public function test_task_create_and_edit_inherits_goal_category(): void
    {
        $goal = $this->goal(['category_id' => $this->otherArea->id]);
        $this->post('/lt/tasks', $this->taskInput(['goal_id' => $goal->id]))->assertSessionHasNoErrors()->assertRedirect();
        $task = Task::where('title', 'New task')->firstOrFail();
        $this->assertEquals($goal->id, $task->goal_id);
        $this->assertEquals($this->otherArea->id, $task->category_id);
        $this->patch('/lt/tasks/' . $task->id, $this->taskInput(['title' => 'Updated', 'points' => 21]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($task->fresh()->goal_id);
        $this->assertEquals($this->area->id, $task->fresh()->category_id);
        $this->assertEquals(21, $task->fresh()->points);
    }

    public function test_completed_task_preserves_historical_points_and_assignment(): void
    {
        $goal = $this->goal();
        $task = $this->task(['goal_id' => $goal->id]);
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk();
        $this->patch('/lt/tasks/' . $task->id, $this->taskInput(['title' => 'Edited', 'category_id' => $this->otherArea->id, 'points' => 999]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(10, $task->fresh()->points);
        $this->assertEquals($goal->id, $task->fresh()->goal_id);
        $this->assertEquals($this->area->id, $task->fresh()->category_id);
    }

    public function test_task_archive_excludes_open_task_from_goal_progress_and_can_be_reversed(): void
    {
        $goal = $this->goal();
        $a = $this->task(['goal_id' => $goal->id]);
        $b = $this->task(['goal_id' => $goal->id]);
        $this->postJson('/lt/tasks/' . $a->id . '/toggle-complete', ['completed' => true])->assertOk();
        $this->assertEquals(50, $goal->fresh()->progress);
        $this->post('/lt/tasks/' . $b->id . '/archive')->assertRedirect();
        $this->assertNotNull($b->fresh()->archived_at);
        $this->assertEquals(100, $goal->fresh()->progress);
        $this->post('/lt/tasks/' . $b->id . '/archive')->assertRedirect();
        $this->assertNull($b->fresh()->archived_at);
        $this->assertEquals(50, $goal->fresh()->progress);
    }

    public function test_quantity_task_awards_only_at_target_and_removes_xp_below_target(): void
    {
        $task = $this->task(['quantity_target' => 5, 'quantity_unit' => 'pages', 'quantity_step' => 3]);
        $url = '/lt/tasks/' . $task->id . '/toggle-complete';
        $this->postJson($url, ['direction' => 'increase'])->assertOk()->assertJsonPath('quantity_progress', 3);
        $this->assertNull($task->fresh()->completed_at);
        $this->assertSame(0, $this->owner->pointsLog()->count());
        $this->postJson($url, ['direction' => 'increase'])->assertOk()->assertJsonPath('quantity_progress', 5);
        $this->assertNotNull($task->fresh()->completed_at);
        $this->assertEquals(10, $this->owner->pointsLog()->sum('amount'));
        $this->postJson($url, ['direction' => 'decrease'])->assertOk()->assertJsonPath('quantity_progress', 2);
        $this->assertNull($task->fresh()->completed_at);
        $this->assertSame(0, $this->owner->pointsLog()->count());
    }

    public function test_habit_creation_inherits_goal_category_and_archives_source_task(): void
    {
        $goal = $this->goal(['category_id' => $this->otherArea->id]);
        $task = $this->task(['goal_id' => $goal->id]);
        $this->post('/lt/habits', $this->habitInput(['goal_id' => $goal->id, 'source_task_id' => $task->id]))->assertSessionHasNoErrors()->assertRedirect();
        $habit = Habit::where('source_task_id', $task->id)->firstOrFail();
        $this->assertEquals($goal->id, $habit->goal_id);
        $this->assertEquals($this->otherArea->id, $habit->category_id);
        $this->assertNotNull($task->fresh()->archived_at);
        $this->postJson('/lt/habits', $this->habitInput(['source_task_id' => $task->id]))->assertUnprocessable()->assertJsonValidationErrors('source_task_id');
    }

    public function test_habit_schedule_is_locked_after_first_completion(): void
    {
        $habit = $this->habit();
        app(HabitService::class)->complete($habit, true);
        $this->patchJson('/lt/habits/' . $habit->id, $this->habitInput(['frequency' => 'weekly']))->assertUnprocessable()->assertJsonValidationErrors('frequency');
        $this->assertSame('daily', $habit->fresh()->frequency);
    }

    public function test_quantity_habit_awards_only_at_target(): void
    {
        $habit = $this->habit(['quantity_target' => 4, 'quantity_unit' => 'cups', 'quantity_step' => 2]);
        $url = '/lt/habits/' . $habit->id . '/complete';
        $this->postJson($url, ['direction' => 'increase'])->assertOk()->assertJsonPath('quantity_progress', 2);
        $this->assertSame(0, $this->owner->pointsLog()->count());
        $this->postJson($url, ['direction' => 'increase'])->assertOk()->assertJsonPath('quantity_progress', 4);
        $this->assertEquals(5, $this->owner->pointsLog()->sum('amount'));
        $this->postJson($url, ['direction' => 'decrease'])->assertOk()->assertJsonPath('quantity_progress', 2);
        $this->assertSame(0, $this->owner->pointsLog()->count());
    }

    public function test_weekly_habit_uses_monday_as_period_and_future_habit_cannot_be_completed(): void
    {
        $this->travelTo(now('Europe/Vilnius')->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $weekly = $this->habit(['frequency' => 'weekly', 'weekdays' => []]);
            app(HabitService::class)->complete($weekly, true);
            $this->assertSame('2026-11-23', $weekly->completions()->firstOrFail()->period_start->toDateString());
            $future = $this->habit(['starts_on' => '2026-12-01']);
            $this->postJson('/lt/habits/' . $future->id . '/complete', ['completed' => true])->assertUnprocessable();
            $this->assertFalse($future->completions()->exists());
        } finally {
            $this->travelBack();
        }
    }

    #[DataProvider('invalidTasks')]
    public function test_invalid_task_is_not_persisted(array $data, string $field): void
    {
        $this->postJson('/lt/tasks', $this->taskInput($data))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, Task::count());
    }

    public static function invalidTasks(): array
    {
        return ['missing title' => [['title' => ''], 'title'], 'negative XP' => [['points' => -1], 'points'], 'excessive XP' => [['points' => 100001], 'points'], 'missing category' => [['category_id' => null], 'category_id'], 'bad date' => [['scheduled_on' => '2026-02-30'], 'scheduled_on'], 'bad quantity' => [['completion_mode' => 'quantity', 'quantity_target' => 0, 'quantity_unit' => 'pages', 'quantity_step' => 1], 'quantity_target'], 'step above target' => [['completion_mode' => 'quantity', 'quantity_target' => 2, 'quantity_unit' => 'pages', 'quantity_step' => 3], 'quantity_step']];
    }

    #[DataProvider('invalidHabits')]
    public function test_invalid_habit_is_not_persisted(array $data, string $field): void
    {
        $this->postJson('/lt/habits', $this->habitInput($data))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, Habit::count());
    }

    public static function invalidHabits(): array
    {
        return ['bad frequency' => [['frequency' => 'yearly'], 'frequency'], 'no weekdays' => [['weekdays' => []], 'weekdays'], 'duplicate day' => [['weekdays' => [1, 1]], 'weekdays.0'], 'bad weekday' => [['weekdays' => [8]], 'weekdays.0'], 'bad timezone' => [['timezone' => 'Not/AZone'], 'timezone'], 'end before start' => [['ends_on' => '2024-12-31'], 'ends_on']];
    }
    public function test_foreign_goal_cannot_be_read_updated_or_deleted(): void
    {
        $foreign = $this->goal(['user_id' => $this->onboardedUser()->id]);
        $url = '/lt/goals/' . $foreign->id;
        $this->get($url)->assertForbidden();
        $this->get($url . '/edit')->assertNotFound();
        $this->patchJson($url, ['title' => 'Intrusion', 'category_id' => $this->area->id])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->assertSame('Test goal', $foreign->fresh()->title);
    }
}
