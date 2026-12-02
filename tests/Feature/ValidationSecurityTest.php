<?php

namespace Tests\Feature;

use App\Http\Middleware\SyncStreak;
use App\Models\Habit;
use App\Models\Preferences\UserAssessment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Isolate access/validation checks from unrelated XP recalculation.
        $this->withoutMiddleware(SyncStreak::class);
    }

    public function test_lithuanian_default_validation_message_is_loaded_from_database(): void
    {
        $this->postJson('/lt/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password'])
            ->assertJsonPath('errors.email.0', 'Užpildykite lauką „el. paštas“.');
    }

    public function test_english_default_validation_message_is_loaded_from_database(): void
    {
        $this->postJson('/en/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password'])
            ->assertJsonPath('errors.email.0', 'Complete the “email” field.');
    }

    public function test_health_endpoint_does_not_redirect_to_locale(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_guest_cannot_access_private_modules(): void
    {
        foreach (['/lt/focus', '/lt/calendar', '/lt/mascot', '/lt/notifications'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
    }

    public function test_unfinished_onboarding_blocks_newer_private_modules(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/lt/focus', '/lt/calendar', '/lt/mascot', '/lt/notifications'] as $path) {
            $this->getJson($path)->assertStatus(409)->assertJsonPath('onboarding_required', true);
        }
    }

    public function test_non_admin_cannot_access_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/lt/admin')->assertForbidden();
    }

    public function test_user_cannot_modify_another_users_task_or_habit(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $viewer->assessments()->create([
            'type' => UserAssessment::TYPE_ONBOARDING,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'recommended_preferences' => ['gamification_level' => 'subtle'],
            'completed_at' => now(),
        ]);
        $task = Task::create(['user_id' => $owner->id, 'title' => 'Private task']);
        $habit = Habit::create([
            'user_id' => $owner->id,
            'title' => 'Private habit',
            'frequency' => 'daily',
            'weekdays' => range(1, 7),
            'timezone' => 'Europe/Vilnius',
            'starts_on' => '2025-01-01',
        ]);

        $this->actingAs($viewer);
        $this->patchJson('/lt/tasks/' . $task->id, ['title' => 'Changed'])->assertForbidden();
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertForbidden();
        $this->postJson('/lt/tasks/' . $task->id . '/archive')->assertForbidden();
        $this->patchJson('/lt/habits/' . $habit->id, ['title' => 'Changed'])->assertForbidden();
        $this->postJson('/lt/habits/' . $habit->id . '/complete', ['completed' => true])->assertForbidden();
        $this->postJson('/lt/habits/' . $habit->id . '/archive')->assertForbidden();

        $this->assertSame('Private task', $task->fresh()->title);
        $this->assertSame('Private habit', $habit->fresh()->title);
        $this->assertNull($task->fresh()->completed_at);
        $this->assertNull($task->fresh()->archived_at);
        $this->assertNull($habit->fresh()->archived_at);
        $this->assertFalse($habit->completions()->exists());
    }
}
