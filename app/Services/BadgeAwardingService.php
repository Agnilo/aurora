<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\HabitCompletion;
use App\Models\Task;
use App\Models\User;
use App\Models\UserMascot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BadgeAwardingService
{
    public static function check(User $user, string $categoryKey): int
    {
        if (!in_array($categoryKey, BadgeRules::CATEGORIES, true))
            return 0;
        $badges = Badge::query()->where('active', true)->whereHas('category', fn($q) => $q->where('key', $categoryKey)->where('active', true))
            ->whereDoesntHave('users', fn($q) => $q->where('users.id', $user->id))->get();
        if ($badges->isEmpty())
            return 0;

        $actual = $categoryKey === 'general' ? null : self::actual($user, $categoryKey);
        $events = [];
        $count = 0;
        foreach ($badges as $badge) {
            if ($categoryKey === 'general') {
                $event = BadgeRules::event($badge->condition);
                if ($event === null)
                    continue;
                $eligible = $events[$event] ??= self::hasEvent($user, $event);
            } else {
                $required = BadgeRules::threshold($categoryKey, $badge->condition);
                $eligible = $required !== null && $actual >= $required;
            }
            if ($eligible) {
                $count += DB::transaction(function () use ($user, $badge, $categoryKey, $actual) {
                    $locked = Badge::query()->where('active', true)
                        ->whereHas('category', fn($q) => $q->where('key', $categoryKey)->where('active', true))
                        ->lockForUpdate()->find($badge->id);
                    if (!$locked)
                        return 0;
                    if ($categoryKey === 'general') {
                        $event = BadgeRules::event($locked->condition);
                        if (!$event || !self::hasEvent($user, $event))
                            return 0;
                    } else {
                        $required = BadgeRules::threshold($categoryKey, $locked->condition);
                        if ($required === null || $actual < $required)
                            return 0;
                    }
                    $now = now();
                    $inserted = DB::table('badge_user')->insertOrIgnore([
                        'user_id' => $user->id,
                        'badge_id' => $locked->id,
                        'awarded_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    if ($inserted) {
                        app(NotificationCenter::class)->publish($user, $categoryKey === 'streak' ? 'streak_badge' : 'badge', (string) $locked->id, ['badge_id' => $locked->id, 'name' => $locked->name]);
                    }
                    return $inserted;
                });
            }
        }
        if ($count)
            $user->unsetRelation('badges');
        return $count;
    }

    public static function checkAll(User $user): int
    {
        $count = 0;
        foreach (BadgeRules::CATEGORIES as $category)
            $count += self::check($user, $category);
        return $count;
    }

    private static function actual(User $user, string $category): int
    {
        return match ($category) {
            'task' => Task::query()->ownedBy($user)->whereNotNull('completed_at')->count(),
            'habit' => HabitCompletion::query()->whereNotNull('completed_at')
                ->whereHas('habit', fn($q) => $q->where('user_id', $user->id))->count(),
            'milestones' => $user->milestones()->where('milestones.is_completed', true)->count(),
            'goals' => $user->goals()->where('is_completed', true)->count(),
            'streak' => (int) ($user->gameDetails()->first()->streak_best ?? 0),
            'level' => (int) ($user->gameDetails()->first()->level ?? 0),
            default => 0,
        };
    }

    private static function hasEvent(User $user, string $event): bool
    {
        return match ($event) {
            'motivation_completed' => $user->assessments()->whereNotNull('completed_at')
                ->whereNotNull('scoring_version')->whereNotNull('profile_scores')->exists(),
            'mascot_saved' => UserMascot::query()->where('user_id', $user->id)->exists(),
            'community_joined' => Schema::hasTable('community_participants')
                && DB::table('community_participants')->where('user_id', $user->id)->exists(),
            'goal_created' => $user->goals()->exists(),
            default => false,
        };
    }
}
