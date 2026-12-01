<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // Non-unique indexes only: preserve existing records and domain rules.
    private const INDEXES = [
        'goals' => [
            'goals_owner_category_completed_idx' => ['user_id', 'category_id', 'is_completed'],
        ],
        'milestones' => [
            'milestones_goal_idx' => ['goal_id'],
        ],
        'tasks' => [
            'tasks_owner_archive_schedule_idx' => ['user_id', 'archived_at', 'scheduled_on'],
            'tasks_owner_completed_idx' => ['user_id', 'completed_at'],
            'tasks_goal_milestone_idx' => ['goal_id', 'milestone_id'],
            'tasks_milestone_idx' => ['milestone_id'],
        ],
        'habits' => [
            'habits_owner_archive_category_idx' => ['user_id', 'archived_at', 'category_id'],
        ],
        'habit_completions' => [
            'habit_completions_date_habit_idx' => ['completed_at', 'habit_id'],
            'habit_completions_habit_date_idx' => ['habit_id', 'completed_at'],
        ],
        'points_log' => [
            'points_log_owner_category_idx' => ['user_id', 'category_id'],
            'points_log_owner_date_idx' => ['user_id', 'created_at'],
            'points_log_task_type_idx' => ['task_id', 'type'],
            'points_log_milestone_type_idx' => ['milestone_id', 'type'],
            'points_log_goal_type_idx' => ['goal_id', 'type'],
        ],
        'user_coin_awards' => [
            'coin_awards_owner_date_idx' => ['user_id', 'awarded_at'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach ($indexes as $name => $columns) {
                    $blueprint->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::INDEXES, true) as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes) {
                foreach (array_keys($indexes) as $name) {
                    $blueprint->dropIndex($name);
                }
            });
        }
    }
};
