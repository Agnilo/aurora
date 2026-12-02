<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Habit;
use App\Models\Level;
use App\Models\Task;
use App\Models\UserCoinAward;
use App\Services\HabitService;
use App\Services\Preferences\SurveyPreferencesService;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuroraWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Level::create(['level_from' => 1, 'level_to' => 1, 'xp_required' => 100, 'reward_coins' => 0, 'translation_key' => 'level.1']);
        Level::create(['level_from' => 2, 'level_to' => 2, 'xp_required' => 150, 'reward_coins' => 5, 'translation_key' => 'level.2']);
        Category::create(['name' => 'Emocijos', 'color' => '#aabbcc', 'order' => 1]);
    }

    public function test_translation_provider_resolves_one_service(): void
    {
        $this->assertSame(app(TranslationService::class), app('translation'));
    }

    public function test_pages_render_in_all_gamification_modes(): void
    {
        $user = $this->onboardedUser();
        $this->actingAs($user);
        foreach (['hidden', 'subtle', 'prominent'] as $mode) {
            $user->preferences()->updateOrCreate([], ['gamification_level' => $mode, 'xp_mode' => 'manual']);
            $user->unsetRelation('preferences');
            foreach (['lt', 'en'] as $locale) {
                foreach (['dashboard', 'plans?tab=goals', 'plans?tab=tasks', 'plans?tab=habits', 'progress', 'progress?period=month', 'calendar', 'focus', 'mascot', 'profile', 'profile/personalization', 'notifications', 'notifications/settings', 'leaderboard', 'public/' . $user->id] as $path) {
                    $this->get("/$locale/$path")->assertOk();
                }
            }
        }
    }

    public function test_preferences_override_survey_and_preserve_explicit_empty_selection(): void
    {
        $user = $this->onboardedUser();
        $user->preferences()->create(['gamification_level' => 'hidden', 'xp_mode' => 'system', 'show_streak' => true, 'priority_category_ids' => []]);
        $resolved = app(SurveyPreferencesService::class)->resolve($user->fresh());
        $this->assertSame('hidden', $resolved['gamification_level']);
        $this->assertSame('system', $resolved['xp_mode']);
        $this->assertFalse($resolved['show_streak']);
        $this->assertSame([], $resolved['priority_category_ids']);
    }

    public function test_task_completion_does_not_duplicate_rewards(): void
    {
        $user = $this->onboardedUser();
        $task = Task::create(['user_id' => $user->id, 'category_id' => Category::firstOrFail()->id, 'title' => 'Test task', 'points' => 10]);
        $url = '/lt/tasks/' . $task->id . '/toggle-complete';
        $this->actingAs($user)->postJson($url, ['completed' => true])->assertOk()->assertJsonPath('success', true);
        $this->assertSame(10, (int) $user->pointsLog()->sum('amount'));
        $coins = (int) $user->gameDetails()->value('coins');
        $this->postJson($url, ['completed' => true])->assertOk();
        $this->assertSame(1, $user->pointsLog()->where('task_id', $task->id)->count());
        $this->assertSame($coins, (int) $user->gameDetails()->value('coins'));
        $this->postJson($url, ['completed' => false])->assertOk();
        $this->assertNull($task->fresh()->completed_at);
        $this->assertSame(0, $user->pointsLog()->where('task_id', $task->id)->count());
        $this->postJson($url, ['completed' => true])->assertOk();
        $this->assertSame(1, UserCoinAward::where('user_id', $user->id)->where('award_type', 'task_completed')->where('awardable_id', $task->id)->count());
        $this->assertSame($coins, (int) $user->gameDetails()->value('coins'));
    }

    public function test_daily_habit_can_be_undone_and_recompleted_without_duplicate_coins(): void
    {
        $user = $this->onboardedUser();
        $habit = Habit::create(['user_id' => $user->id, 'category_id' => Category::firstOrFail()->id, 'title' => 'Test habit', 'frequency' => 'daily', 'weekdays' => range(1, 7), 'timezone' => 'Europe/Vilnius', 'starts_on' => '2025-01-01', 'points' => 5]);
        $service = app(HabitService::class);
        $service->complete($habit, true);
        $coins = (int) $user->gameDetails()->value('coins');
        $service->complete($habit, true);
        $this->assertSame(1, $habit->completions()->count());
        $service->complete($habit, false);
        $this->assertSame(0, $user->pointsLog()->where('type', 'habit_completed')->count());
        $service->complete($habit, true);
        $this->assertSame(1, $habit->completions()->count());
        $this->assertSame(5, (int) $user->pointsLog()->where('type', 'habit_completed')->sum('amount'));
        $this->assertSame($coins, (int) $user->gameDetails()->value('coins'));
    }

    public function test_focus_session_rejects_duplicate_start_and_stale_revision(): void
    {
        $user = $this->onboardedUser();
        $this->actingAs($user);
        $url = '/lt/focus/action';
        $active = $this->postJson($url, ['action' => 'start', 'mode' => 'work'])->assertOk()->json('active');
        $this->assertNotNull($active);
        $this->postJson($url, ['action' => 'start', 'mode' => 'work'])->assertOk()->assertJsonPath('conflict', true);
        $this->postJson($url, ['action' => 'pause', 'id' => $active['id'], 'revision' => $active['revision'] + 1])->assertOk()->assertJsonPath('conflict', true);
        $paused = $this->postJson($url, ['action' => 'pause', 'id' => $active['id'], 'revision' => $active['revision']])->assertOk()->assertJsonPath('conflict', false)->json('active');
        $this->postJson($url, ['action' => 'stop', 'id' => $paused['id'], 'revision' => $paused['revision']])->assertOk()->assertJsonPath('active', null);
    }
}
