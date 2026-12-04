<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\HabitCompletion;
use App\Models\Task;
use App\Models\User;
use App\Models\UserMascot;
use App\Services\Preferences\StreakVisibilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BadgeCollectionService
{
    /**
     * @return array{collection: \Illuminate\Support\Collection<int, array{badge: Badge, category: string, earned: bool, awarded_at: mixed, required: int|null, current: int, image: string|null}>, categories: array<string, string>, earnedCount: int, totalCount: int}
     */
    public function forUser(User $user): array
    {
        $earned = $user->badges()->get()->keyBy('id');
        $game = $user->gameDetails;
        $actual = [
            'task' => Task::query()->ownedBy($user)->whereNotNull('completed_at')->count(),
            'habit' => HabitCompletion::query()->whereNotNull('completed_at')->whereHas('habit', fn($q) => $q->where('user_id', $user->id))->count(),
            'milestones' => $user->milestones()->where('milestones.is_completed', true)->count(),
            'goals' => $user->goals()->where('is_completed', true)->count(),
            'streak' => (int) ($game->streak_best ?? 0),
            'level' => (int) ($game->level ?? 1),
        ];
        $events = [
            'motivation_completed' => $user->assessments()->whereNotNull('completed_at')->whereNotNull('scoring_version')->whereNotNull('profile_scores')->exists(),
            'mascot_saved' => UserMascot::query()->where('user_id', $user->id)->exists(),
            'community_joined' => DB::table('community_participants')->where('user_id', $user->id)->exists(),
            'goal_created' => $user->goals()->exists(),
        ];
        $showStreak = app(StreakVisibilityService::class)->visible($user);
        $badges = Badge::query()->with('category')->where('active', true)
            ->whereHas('category', fn($q) => $q->where('active', true)->whereIn('key', BadgeRules::CATEGORIES)
                ->when(!$showStreak, fn($q) => $q->where('key', '!=', 'streak')))
            ->get()->map(function (Badge $badge) use ($earned, $actual, $events) {
                $category = ($badge->category ?? throw new \LogicException('Badge category is missing.'))->key;
                $award = $earned->get($badge->id);
                $required = $category === 'general' ? (BadgeRules::event($badge->condition) ? 1 : null) : BadgeRules::threshold($category, $badge->condition);
                $current = $category === 'general' ? (int) ($events[BadgeRules::event($badge->condition) ?? ''] ?? false) : ($actual[$category] ?? 0);
                if ($award && $required !== null)
                    $current = $required;
                return [
                    'badge' => $badge,
                    'category' => $category,
                    'earned' => $award !== null,
                    'awarded_at' => $award?->pivot?->getAttribute('awarded_at'),
                    'required' => $required,
                    'current' => $required === null ? 0 : min($current, $required),
                    'image' => $badge->icon_path && Storage::disk('public')->exists($badge->icon_path) ? asset('storage/' . $badge->icon_path) : null,
                ];
            })->sortBy(fn($row) => [array_search($row['category'], BadgeRules::CATEGORIES, true), $row['required'] ?? PHP_INT_MAX, $row['badge']->id])->values();
        $categories = $badges->mapWithKeys(fn($row) => [$row['category'] => ($row['badge']->category ?? throw new \LogicException('Badge category is missing.'))->label])->all();
        $earnedCount = $badges->where('earned', true)->count();
        $totalCount = $badges->count();

        // Earned badges are chronological; locked badges keep their category/threshold order.
        $unlocked = $badges->where('earned', true)->sortByDesc(static function (array $row): array {
            $date = $row['awarded_at'];
            $timestamp = $date instanceof \DateTimeInterface
                ? $date->format('Y-m-d H:i:s')
                : (is_string($date) ? $date : '');

            return [$timestamp, $row['badge']->id];
        })->values();
        $nextByCategory = [];
        $upcoming = $badges->where('earned', false)->filter(function (array $row) use (&$nextByCategory) {
            $category = $row['category'];
            if ($category === 'general' || $row['required'] === null) {
                return true;
            }
            if (isset($nextByCategory[$category])) {
                return false;
            }
            $nextByCategory[$category] = true;
            return true;
        });

        return [
            'collection' => $unlocked->concat($upcoming)->values(),
            'categories' => $categories,
            'earnedCount' => $earnedCount,
            'totalCount' => $totalCount,
        ];
    }
}
