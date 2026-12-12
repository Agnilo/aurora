<?php

namespace Tests\Feature;

use App\Services\GoogleCalendarSyncService;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuroraModuleTestCase;

final class GoogleCalendarActivityTypesTest extends AuroraModuleTestCase
{
    public function test_task_and_goal_export_can_be_disabled_independently(): void
    {
        $task = $this->task(['scheduled_on' => '2026-12-15']);
        $goal = $this->goal(['deadline' => '2026-12-16']);
        $this->task(['scheduled_on' => '2026-12-15', 'user_id' => $this->onboardedUser()->id]);
        $sync = app(GoogleCalendarSyncService::class);
        $this->assertSame(['goal:' . $goal->id], array_keys($sync->activities($this->owner, includeTasks: false, includeMilestones: false)));
        $this->assertSame(['task:' . $task->id], array_keys($sync->activities($this->owner, includeGoals: false, includeMilestones: false)));
        $this->assertSame([], $sync->activities($this->owner, includeTasks: false, includeGoals: false, includeMilestones: false));
    }

    public function test_new_preferences_default_to_enabled_and_update_only_for_current_user(): void
    {
        $other = $this->onboardedUser();
        foreach ([$this->owner, $other] as $user) {
            DB::table('google_calendar_connections')->insert([
                'user_id' => $user->id,
                'calendar_id' => 'test-' . $user->id,
                'refresh_token' => 'test-only',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $this->post(route('calendar.google.activity-type', ['locale' => 'lt']), ['type' => 'milestones', 'enabled' => '0'])->assertRedirect();
        $this->assertDatabaseHas('google_calendar_connections', ['user_id' => $this->owner->id, 'sync_tasks' => true, 'sync_goals' => true, 'sync_milestones' => false]);
        $this->assertDatabaseHas('google_calendar_connections', ['user_id' => $other->id, 'sync_milestones' => true]);
        $this->postJson(route('calendar.google.activity-type', ['locale' => 'lt']), ['type' => 'refresh_token', 'enabled' => '0'])->assertUnprocessable();
        $this->assertDatabaseHas('google_calendar_connections', ['user_id' => $this->owner->id, 'refresh_token' => 'test-only']);
    }
}
