<?php

namespace App\Services;

final class BadgeRules
{
    public const CATEGORIES = ['task', 'habit', 'milestones', 'goals', 'streak', 'level', 'general'];
    public const EVENTS = ['motivation_completed', 'mascot_saved', 'community_joined', 'goal_created'];

    public static function thresholdKey(string $category): ?string
    {
        return match ($category) {
            'task' => 'tasks_completed',
            'habit' => 'habits_completed',
            'milestones' => 'milestones_completed',
            'goals' => 'goals_completed',
            'streak' => 'days',
            'level' => 'level',
            default => null,
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function normalize(mixed $condition): array
    {
        if (is_string($condition)) {
            $condition = json_decode($condition, true);
        }
        return is_array($condition) ? $condition : [];
    }

    public static function threshold(string $category, mixed $condition): ?int
    {
        $condition = self::normalize($condition);
        $key = self::thresholdKey($category);
        if ($key === null)
            return null;
        $legacy = match ($category) {
            'task' => 'task_completed', 'habit' => 'habit_completed',
            'goals' => 'goal_completed', 'milestones' => 'milestone_completed',
            default => $key,
        };
        $value = $condition[$key] ?? $condition[$legacy] ?? null;
        if ((!is_int($value) && !is_string($value)) || !preg_match('/^[1-9][0-9]{0,6}$/D', (string) $value))
            return null;
        return (int) $value <= 1000000 ? (int) $value : null;
    }

    public static function event(mixed $condition): ?string
    {
        $condition = self::normalize($condition);
        $event = $condition['event'] ?? (($condition['goals_created'] ?? null) === 1 ? 'goal_created' : null);
        return in_array($event, self::EVENTS, true) ? $event : null;
    }
}
