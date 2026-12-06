<?php

namespace Tests\Feature;

use App\Models\{Category, Goal, Habit, Task, TaskPriority, User, UserCoinAward};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class EconomyIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    private function mark(Task $task, bool $completed = true): void
    {
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => $completed])->assertOk();
    }

    private function state(User $user, int $xp, int $coins, int $level, int $next): void
    {
        $game = $user->gameDetails()->firstOrFail();
        $this->assertSame($xp, (int) $game->xp);
        $this->assertSame($xp, (int) $user->pointsLog()->sum('amount'));
        $this->assertSame($coins, (int) $game->coins);
        $this->assertSame($coins, (int) UserCoinAward::where('user_id', $user->id)->sum('coins'));
        $this->assertSame($level, (int) $game->level);
        $this->assertSame($next, (int) $game->xp_next);
    }

    public function test_seeded_economy_reconciles_all_rewards_across_days_and_recompletion(): void
    {
        $this->travelTo(now('Europe/Vilnius')->setDate(2026, 11, 23)->setTime(12, 0));
        try {
            $user = $this->onboardedUser();
            $user->preferences()->updateOrCreate([], ['xp_mode' => 'system']);
            $user->unsetRelation('preferences');
            $this->actingAs($user);
            $category = Category::firstOrFail();
            $low = TaskPriority::where('name', 'Low')->firstOrFail()->id;
            $medium = TaskPriority::where('name', 'Medium')->firstOrFail()->id;
            $high = TaskPriority::where('name', 'High')->firstOrFail()->id;
            $goal = Goal::create(['user_id' => $user->id, 'category_id' => $category->id, 'title' => 'Integration goal']);
            $stage = $goal->milestones()->create(['title' => 'Integration milestone']);
            $base = ['user_id' => $user->id, 'category_id' => $category->id, 'points' => 999, 'manual_points' => 999];
            $a = Task::create($base + ['title' => 'Easy', 'milestone_id' => $stage->id, 'priority_id' => $low]);
            $b = Task::create($base + ['title' => 'Medium', 'milestone_id' => $stage->id, 'priority_id' => $medium]);
            $c = Task::create($base + ['title' => 'Hard', 'goal_id' => $goal->id, 'priority_id' => $high]);
            $extra = Task::create($base + ['title' => 'Standalone hard', 'priority_id' => $high]);
            $habit = Habit::create($base + ['title' => 'Daily easy habit', 'priority_id' => $low, 'frequency' => 'daily', 'weekdays' => range(1, 7), 'timezone' => 'Europe/Vilnius', 'starts_on' => '2026-11-23']);
            $habitUrl = '/lt/habits/' . $habit->id . '/complete';

            $this->state($user, 0, 0, 1, 84);
            $this->mark($a);
            $this->state($user, 10, 3, 1, 84); // 5 task XP + 5 streak XP; 1 + 2 coins.
            $this->mark($b);
            $this->assertDatabaseHas('points_log', ['milestone_id' => $stage->id, 'type' => 'milestone_completed', 'amount' => 3]);
            $this->state($user, 23, 7, 1, 84);
            $this->mark($c);
            $this->assertTrue((bool) $goal->fresh()->is_completed);
            $this->assertDatabaseHas('points_log', ['goal_id' => $goal->id, 'type' => 'goal_completed', 'amount' => 10]);
            $this->state($user, 53, 13, 1, 84);
            $this->postJson($habitUrl, ['completed' => true])->assertOk();
            $this->state($user, 58, 14, 1, 84);
            $this->postJson($habitUrl, ['completed' => true])->assertOk();
            $this->state($user, 58, 14, 1, 84);

            $this->travel(1)->days();
            $this->postJson($habitUrl, ['completed' => true])->assertOk();
            $this->state($user, 68, 17, 1, 84);
            $this->mark($extra);
            $this->state($user, 88, 23, 2, 182);
            $this->assertSame(2, $habit->completions()->count());
            $this->assertSame(2, $user->pointsLog()->where('type', 'streak')->count());
            $this->assertSame(1, UserCoinAward::where('user_id', $user->id)->where('award_type', 'level')->count());

            $this->mark($c, false);
            $this->assertFalse((bool) $goal->fresh()->is_completed);
            $this->state($user, 58, 23, 2, 182);
            $this->mark($c);
            $this->mark($c);
            $this->state($user, 88, 23, 2, 182);
            $this->assertSame(1, $user->pointsLog()->where('goal_id', $goal->id)->where('type', 'goal_completed')->count());
            $this->assertSame(1, UserCoinAward::where('user_id', $user->id)->where('award_type', 'goal_completed')->where('awardable_id', $goal->id)->count());
        } finally {
            $this->travelBack();
        }
    }

    public function test_manual_mode_preserves_autonomy_without_daily_activity_coin_cap(): void
    {
        $user = $this->onboardedUser();
        $user->preferences()->updateOrCreate([], ['xp_mode' => 'manual']);
        $user->unsetRelation('preferences');
        $this->actingAs($user);
        $category = Category::firstOrFail();
        $this->post('/lt/tasks', ['title' => 'Personal high-value task', 'category_id' => $category->id, 'points' => 123, 'completion_mode' => 'checkbox'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $task = Task::ownedBy($user)->where('title', 'Personal high-value task')->firstOrFail();
        $this->assertSame(123, (int) $task->points);
        $this->mark($task);
        $this->assertDatabaseHas('points_log', ['task_id' => $task->id, 'type' => 'task_completed', 'amount' => 123]);
        for ($i = 1; $i <= 15; $i++) {
            $another = Task::create(['user_id' => $user->id, 'category_id' => $category->id, 'title' => 'Activity ' . $i, 'points' => 5, 'manual_points' => 5]);
            $this->mark($another);
        }
        $awards = UserCoinAward::where('user_id', $user->id)->where('award_type', 'task_completed');
        $this->assertSame(16, $awards->count());
        $this->assertSame(16, (int) $awards->sum('coins'));
    }
}
