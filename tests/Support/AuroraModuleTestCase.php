<?php

namespace Tests\Support;

use App\Models\{Category, Goal, Habit, Level, Task, TaskPriority, TaskStatus, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AuroraModuleTestCase extends TestCase
{
    use RefreshDatabase;

    protected Category $area;
    protected Category $otherArea;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Level::create(['level_from' => 1, 'level_to' => 1, 'xp_required' => 100, 'reward_coins' => 0, 'translation_key' => 'test.level.1']);
        Level::create(['level_from' => 2, 'level_to' => 2, 'xp_required' => 150, 'reward_coins' => 5, 'translation_key' => 'test.level.2']);
        Level::create(['level_from' => 3, 'level_to' => 3, 'xp_required' => 200, 'reward_coins' => 9, 'translation_key' => 'test.level.3']);
        $this->area = Category::create(['name' => 'Test area A', 'color' => '#aabbcc', 'order' => 1]);
        $this->otherArea = Category::create(['name' => 'Test area B', 'color' => '#bbccdd', 'order' => 2]);
        foreach (['Low', 'Medium', 'High'] as $i => $name) {
            TaskPriority::create(['name' => $name, 'color' => '#aabbcc', 'order' => $i + 1]);
        }
        foreach (['Pending', 'Completed'] as $i => $name) {
            TaskStatus::create(['name' => $name, 'color' => '#aabbcc', 'order' => $i + 1]);
        }
        $this->owner = $this->onboardedUser();
        $this->actingAs($this->owner);
    }

    protected function goal(array $data = []): Goal
    {
        return Goal::create(array_replace(['user_id' => $this->owner->id, 'category_id' => $this->area->id, 'title' => 'Test goal'], $data));
    }

    protected function task(array $data = []): Task
    {
        return Task::create(array_replace(['user_id' => $this->owner->id, 'category_id' => $this->area->id, 'title' => 'Test task', 'points' => 10, 'manual_points' => 10], $data));
    }

    protected function habit(array $data = []): Habit
    {
        return Habit::create(array_replace(['user_id' => $this->owner->id, 'category_id' => $this->area->id, 'title' => 'Test habit', 'frequency' => 'daily', 'weekdays' => range(1, 7), 'timezone' => 'Europe/Vilnius', 'starts_on' => '2025-01-01', 'points' => 5, 'manual_points' => 5], $data));
    }

    protected function taskInput(array $data = []): array
    {
        return array_replace(['title' => 'New task', 'category_id' => $this->area->id, 'points' => 12], $data);
    }

    protected function habitInput(array $data = []): array
    {
        return array_replace(['title' => 'New habit', 'category_id' => $this->area->id, 'points' => 5, 'frequency' => 'daily', 'weekdays' => range(1, 7), 'timezone' => 'Europe/Vilnius', 'starts_on' => '2025-01-01'], $data);
    }

    protected function preference(array $data): void
    {
        $this->owner->preferences()->updateOrCreate([], $data);
        $this->owner->unsetRelation('preferences');
    }
}
