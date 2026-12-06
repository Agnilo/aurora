<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Initial configuration only. Existing administrator-managed rows are not synchronized. */
final class CoreSeedData
{
    private const COUNTS = [
        'languages' => 2,
        'categories' => 4,
        'goal_priorities' => 3,
        'goal_statuses' => 4,
        'goal_types' => 3,
        'task_priorities' => 3,
        'task_statuses' => 4,
        'task_types' => 3,
        'roles' => 1,
        'permissions' => 3,
        'role_has_permissions' => 3,
        'levels' => 7,
        'xp_rules' => 3,
        'bonus_contexts' => 6,
        'bonuses' => 13,
        'assessment_questions' => 16,
        'coin_reward_settings' => 12,
    ];

    /** @return array<string, list<array<string, mixed>>> */
    public static function read(): array
    {
        $raw = file_get_contents(database_path('data/core-system.json'));
        if ($raw === false) {
            throw new RuntimeException('Missing core system seed data.');
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || array_keys($data) !== array_keys(self::COUNTS)) {
            throw new RuntimeException('Unexpected core system seed tables.');
        }
        foreach (self::COUNTS as $table => $count) {
            if (!is_array($data[$table]) || count($data[$table]) !== $count) {
                throw new RuntimeException('Unexpected core system seed row count: ' . $table);
            }
        }
        return $data;
    }

    /**
     * Install a coherent group only if every table in it is empty.
     * Never merge exported numeric IDs into a partially configured group.
     * @param list<string> $tables
     */
    public static function install(array $tables): bool
    {
        $data = self::read();
        return DB::transaction(function () use ($tables, $data): bool {
            $populated = 0;
            foreach ($tables as $table) {
                if (!isset($data[$table])) {
                    throw new RuntimeException('Unknown core seed table: ' . $table);
                }
                if (DB::table($table)->exists()) {
                    $populated++;
                }
            }
            if ($populated === count($tables)) {
                return false;
            }
            if ($populated !== 0) {
                throw new RuntimeException('Partially configured seed group; no rows changed: ' . implode(', ', $tables));
            }
            foreach ($tables as $table) {
                foreach (array_chunk($data[$table], 50) as $rows) {
                    DB::table($table)->insert($rows);
                }
            }
            return true;
        });
    }
}
