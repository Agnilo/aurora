<?php

namespace Tests\Feature;

use App\Models\TaskPriority;
use App\Models\XpRule;
use App\Services\TaskXpService;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuroraModuleTestCase;

class TaskXpPerformanceTest extends AuroraModuleTestCase
{
    public function test_system_xp_reuses_priority_lookups_across_habits_and_task_chunks(): void
    {
        $priority = TaskPriority::where('name', 'Medium')->firstOrFail();
        $this->preference(['xp_mode' => 'system']);
        for ($i = 0; $i < 205; $i++) {
            $this->task(['priority_id' => $priority->id, 'points' => 10]);
        }
        for ($i = 0; $i < 25; $i++) {
            $this->habit(['priority_id' => $priority->id, 'points' => 10]);
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            app(TaskXpService::class)->syncOpenTasks($this->owner);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        foreach (['task_priorities', 'xp_rules'] as $table) {
            $lookups = array_filter($queries, fn($query) => preg_match('/^select\b.*\b' . $table . '\b/i', $query['query']));
            $this->assertCount(1, $lookups, 'Repeated lookup: ' . $table);
        }
        $this->assertDatabaseCount('tasks', 205);
        $this->assertDatabaseCount('habits', 25);
    }

    public function test_reconciliation_uses_current_rules_and_preserves_history_and_other_users(): void
    {
        $medium = TaskPriority::where('name', 'Medium')->firstOrFail();
        $high = TaskPriority::where('name', 'High')->firstOrFail();
        $rule = XpRule::updateOrCreate(['key' => 'task_difficulty_medium'], ['label' => 'Medium', 'xp' => 42, 'active' => true]);
        $open = $this->task(['priority_id' => null, 'points' => 37, 'manual_points' => 37]);
        $hard = $this->task(['priority_id' => $high->id]);
        $habit = $this->habit(['priority_id' => null, 'points' => 29, 'manual_points' => 29]);
        $done = $this->task(['priority_id' => $medium->id, 'points' => 63, 'completed_at' => now()]);
        $foreign = $this->task(['user_id' => $this->onboardedUser()->id, 'priority_id' => $medium->id, 'points' => 77]);
        $this->preference(['xp_mode' => 'system']);
        $xp = app(TaskXpService::class);
        $xp->syncOpenTasks($this->owner);
        $this->assertEquals($medium->id, $open->fresh()->priority_id);
        $this->assertEquals($medium->id, $habit->fresh()->priority_id);
        $this->assertEquals(42, $open->fresh()->points);
        $this->assertEquals(42, $habit->fresh()->points);
        $this->assertEquals($xp->pointsForPriority($high->id), $hard->fresh()->points);
        $rule->update(['active' => false]);
        $xp->syncOpenTasks($this->owner);
        $this->assertEquals(0, $open->fresh()->points);
        $this->assertEquals(0, $habit->fresh()->points);
        $rule->update(['active' => true, 'xp' => 18]);
        $xp->syncOpenTasks($this->owner);
        $this->assertEquals(18, $open->fresh()->points);
        $this->assertEquals(18, $habit->fresh()->points);
        $this->assertEquals(37, $open->fresh()->manual_points);
        $this->assertEquals(29, $habit->fresh()->manual_points);
        $this->assertEquals(63, $done->fresh()->points);
        $this->assertEquals(77, $foreign->fresh()->points);
        $this->preference(['xp_mode' => 'manual']);
        $xp->restoreManualPoints($this->owner);
        $this->assertEquals(37, $open->fresh()->points);
        $this->assertEquals(29, $habit->fresh()->points);
    }
}
