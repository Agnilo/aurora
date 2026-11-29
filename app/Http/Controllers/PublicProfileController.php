<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Task;
use App\Services\BadgeRules;
use App\Services\GamificationService;
use App\Services\Preferences\StreakVisibilityService;

class PublicProfileController extends Controller
{
    public function show($locale, User $user, StreakVisibilityService $streakVisibility)
    {
        GamificationService::syncStreakState($user);
        $showStreak = $streakVisibility->visible($user);
        $user->load([
            'detailsRelation',
            'gameDetails',
            'badges' => fn($query) => $query->with('category')->when(
                !$showStreak,
                fn($query) =>
                    $query->whereDoesntHave('category', fn($category) => $category->where('key', 'streak'))
            ),
        ]);
        // Joining the community is voluntary; a permanent personal badge must not disclose it publicly.
        $user->setRelation('badges', $user->badges->reject(fn($badge) => $badge->category?->key === 'general'
            && BadgeRules::event($badge->condition) === 'community_joined')->values());
        $stats = [
            'total_xp' => $user->pointsLog()->sum('amount'),
            'goals_completed' => $user->goals()->where('is_completed', true)->count(),
            'goals_total' => $user->goals()->count(),
            'milestones_completed' => $user->milestones()->where('milestones.is_completed', true)->count(),
            'milestones_total' => $user->milestones()->count(),
            'tasks_completed' => Task::whereNotNull('completed_at')->ownedBy($user)->count(),
            'tasks_total' => Task::ownedBy($user)->count(),
        ];
        return view('public.show', compact('user', 'stats', 'showStreak'));
    }
}
