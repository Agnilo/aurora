<?php

namespace App\Services;

use App\Models\User;
use App\Services\Preferences\StreakVisibilityService;
use Illuminate\Support\Facades\Storage;

class CompletionCelebration
{
    /**
     * @return array{level: int, xp: int, badges: list<int>}
     */
    public static function snapshot(User $user): array
    {
        $game = $user->gameDetails()->firstOrFail();
        /** @var list<int|string> $badgeIds Database badge primary keys. */
        $badgeIds = $user->badges()->pluck('badges.id')->all();
        return [
            'level' => max(1, (int) $game->level),
            'xp' => (int) $game->xp,
            'badges' => array_map('intval', $badgeIds),
        ];
    }

    /**
     * @param array{level: int, xp: int, badges: list<int>} $before
     * @return array{xp: int, level: int|null, badges: list<array{id: int, name: string, description: string, image: string|null}>}
     */
    public static function changes(User $user, array $before): array
    {
        $game = $user->gameDetails()->firstOrFail();
        $level = max(1, (int) $game->level);
        $showStreak = app(StreakVisibilityService::class)->visible($user);
        $badges = $user->badges()->whereNotIn('badges.id', $before['badges'])
            ->with('category')->orderBy('badges.id')->get()
            ->filter(fn($badge) => $showStreak || $badge->category?->key !== 'streak')
            ->map(fn($badge) => [
                'id' => (int) $badge->id,
                'name' => $badge->translated_name,
                'description' => $badge->translated_description,
                'image' => $badge->icon_path && Storage::disk('public')->exists($badge->icon_path)
                    ? asset('storage/' . $badge->icon_path) : null,
            ])->values()->all();
        return [
            'xp' => max(0, (int) $game->xp - $before['xp']),
            'level' => $level > $before['level'] ? $level : null,
            'badges' => array_values($badges),
        ];
    }
}
