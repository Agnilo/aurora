<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\AdminDashboardStatisticsService;
use App\Services\InteractionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuroraModuleTestCase;

class AdminDashboardActivityTest extends AuroraModuleTestCase
{
    public function test_activity_counts_distinct_accounts_only_within_the_vilnius_calendar_window(): void
    {
        $now = CarbonImmutable::parse('2026-12-04 12:00:00', InteractionService::ZONE);
        CarbonImmutable::setTestNow($now);
        try {
            $timezone = config('app.timezone', 'UTC');
            if (!is_string($timezone)) {
                throw new \LogicException('Invalid application timezone.');
            }
            $start = $now->subDays(6)->startOfDay();
            $end = $now->addDay()->startOfDay();
            $service = app(AdminDashboardStatisticsService::class);
            $before = $service->overview()['activeUsers'];
            $active = User::factory()->create();
            $old = User::factory()->create();
            $future = User::factory()->create();
            $streak = User::factory()->create();
            $last = User::factory()->create();
            $record = static function (User $user, string $type, CarbonImmutable $at) use ($timezone): void {
                $timestamp = $at->setTimezone($timezone)->toDateTimeString();
                DB::table('points_log')->insert([
                    'user_id' => $user->id,
                    'type' => $type,
                    'points' => 5,
                    'amount' => 5,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            };
            $record($active, 'task_completed', $start);
            $record($active, 'habit_completed', $now);
            $record($last, 'goal_completed', $now);
            $record($old, 'milestone_completed', $start->subSecond());
            $record($future, 'task_completed', $end);
            $record($streak, 'streak', $now);

            $this->assertSame($before + 2, $service->overview()['activeUsers']);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
