<?php

namespace App\Services;

use App\Models\Bonus;
use App\Models\Task;
use App\Models\Habit;
use App\Models\User;
use App\Models\Preferences\UserPreference;

class BonusService
{
    public static function applyForContext(User $user, string $contextKey, int|float $baseXp, mixed $subject = null): int
    {
        $xp = (float) $baseXp;

        // System difficulty rules already define the final activity XP.
        // Applying priority bonuses again would count difficulty twice.
        if (
            $contextKey === 'task_multiplication'
            && ($subject instanceof Task || $subject instanceof Habit)
            && app(TaskXpService::class)->mode($user) === UserPreference::XP_SYSTEM
        ) {
            return (int) floor($xp);
        }

        $bonuses = Bonus::query()
            ->where('active', true)
            ->whereHas(
                'bonusContext',
                fn($q) =>
                    $q->where('key', $contextKey)
            )
            ->orderByRaw("type = 'flat' DESC")
            ->get();

        $bonus = $bonuses->first(
            fn($bonus) =>
                self::isBonusActiveForUser($user, $bonus, $subject)
        );

        if (!$bonus) {
            return (int) floor($xp);
        }

        if ($bonus->type === 'flat') {
            $xp += (float) $bonus->value;
        }

        if ($bonus->type === 'multiplier') {
            $xp = (float) floor($xp * (float) $bonus->value);
        }

        return (int) floor($xp);
    }

    protected static function isBonusActiveForUser(User $user, Bonus $bonus, mixed $subject = null): bool
    {
        $context = $bonus->bonusContext;
        if ($context === null) {
            return false;
        }

        if ($context->key !== 'task_multiplication') {
            return true;
        }

        if (!($subject instanceof Task) && !($subject instanceof Habit)) {
            return false;
        }

        $priority = strtolower($subject->priority->name ?? 'default');

        return match (true) {
            str_contains($bonus->key, 'high_priority') => $priority === 'high',
            str_contains($bonus->key, 'medium_priority') => $priority === 'medium',
            str_contains($bonus->key, 'default') => $priority === 'default',
            default => false,
        };
    }
}
