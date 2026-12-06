<?php

namespace App\Services\Preferences;

use App\Models\Preferences\UserAssessment;
use App\Models\Preferences\UserPreference;
use App\Models\User;
use Illuminate\Support\Str;

class AdaptiveGamificationService
{
    // These limits affect presentation only, never the stored HEXAD scores.
    public const MAX_DASHBOARD_TYPES = 3;
    public const MAX_FEEDBACK_TYPES = 2;
    public const MAX_COMMUNITY_TYPES = 2;

    /**
     * @param array<array-key, mixed> $scores
     * @return list<string>
     */
    public static function dashboardTypes(array $scores, string $level, ?string $override = null): array
    {
        return self::focusTypes($scores, $level, $override, self::MAX_DASHBOARD_TYPES);
    }

    /**
     * @param array<array-key, mixed> $scores
     * @return list<string>
     */
    public static function feedbackTypes(array $scores, string $level, ?string $override = null): array
    {
        $types = self::focusTypes($scores, $level, $override, self::MAX_FEEDBACK_TYPES);
        return self::usesTypedFeedback($level, $types) ? $types : [];
    }

    /**
     * @param array<array-key, mixed> $scores
     * @return list<string>
     */
    public static function communityTypes(array $scores, string $level, ?string $override = null): array
    {
        return self::focusTypes($scores, $level, $override, self::MAX_COMMUNITY_TYPES);
    }

    /** @param list<string> $types */
    public static function usesTypedFeedback(string $level, array $types): bool
    {
        return $level === UserPreference::GAMIFICATION_PROMINENT
            && $types !== [] && count($types) <= self::MAX_FEEDBACK_TYPES;
    }
    public function __construct(private readonly MotivationProfileService $profiles)
    {
    }

    /**
     * @param array<array-key, mixed> $scores
     * @return list<string>
     */
    public static function focusTypes(array $scores, string $level, ?string $override = null, int $maxDominantTypes = self::MAX_FEEDBACK_TYPES): array
    {
        if (!in_array($level, [UserPreference::GAMIFICATION_SUBTLE, UserPreference::GAMIFICATION_PROMINENT], true)) {
            return [];
        }

        $types = UserAssessment::PLAYER_TYPES;
        if (in_array($override, $types, true)) {
            return [$override];
        }
        if (count($scores) !== count($types) || array_diff($types, array_keys($scores))) {
            return [];
        }

        foreach ($scores as $score) {
            if (!is_int($score) || $score < 2 || $score > 14) {
                return [];
            }
        }

        $highest = max($scores);
        $dominant = array_values(array_filter($types, fn($type) => $scores[$type] === $highest));

        return count($dominant) <= $maxDominantTypes ? $dominant : [];
    }

    /**
     * @param iterable<array-key, \App\Models\Goal> $activeGoals
     * @param iterable<array-key, \App\Models\CategoryLevel> $categoryLevels
     * @return list<array{key: string, icon: string, route: string, parameters: array<string, int|string>, replace: array<string, int|string>, type: string}>
     */
    public function dashboardFocus(User $user, iterable $activeGoals, iterable $categoryLevels): array
    {
        $level = $this->profiles->gamificationLevel($user);
        $types = self::focusTypes(
            $this->profiles->scores($user),
            $level,
            $user->preferences?->player_type_override
        );

        if (!$types) {
            return [];
        }

        $goals = collect($activeGoals);
        $levels = collect($categoryLevels);
        $recommendations = [];

        foreach ($types as $type) {
            $item = match ($type) {
                'achiever' => $this->achievement($goals),
                'player' => $this->item('player', 'badge-cent', 'mascot.edit', [], ['coins' => (int) ($user->gameDetails->coins ?? 0)]),
                'socializer' => $this->item('socializer', 'users', 'leaderboard.index'),
                'free_spirit' => $this->freedom($goals),
                'philanthropist' => $this->community($levels),
                'disruptor' => $this->item('disruptor', 'repeat-2', 'plans.index', ['tab' => 'habits']),
                default => throw new \LogicException('Unknown player type.'),
            };

            if ($item !== null) {
                $recommendations[] = $item + ['type' => $type];
            }
        }

        return $recommendations;
    }

    /**
     * @param \Illuminate\Support\Collection<array-key, \App\Models\Goal> $goals
     * @return array{key: string, icon: string, route: string, parameters: array<string, int|string>, replace: array<string, int|string>}
     */
    private function achievement($goals): array
    {
        $goal = $goals->filter(fn($goal) => (float) $goal->progress > 0 && (float) $goal->progress < 100)
            ->sortBy([
                ['is_important', 'desc'],
                ['is_favorite', 'desc'],
                ['progress', 'desc'],
                ['id', 'asc'],
            ])->first();

        if ($goal === null) {
            return $this->item('achiever_start', 'target', 'plans.index', ['tab' => 'goals']);
        }

        return $this->item('achiever_goal', 'target', 'goals.show', ['goal' => $goal->id], [
            'title' => $goal->title,
            'progress' => (int) round((float) $goal->progress),
        ]);
    }

    /**
     * @param \Illuminate\Support\Collection<array-key, \App\Models\Goal> $goals
     * @return array{key: string, icon: string, route: string, parameters: array<string, int|string>, replace: array<string, int|string>}
     */
    private function freedom($goals): array
    {
        $favorite = $goals->first(fn($goal) => (bool) $goal->is_favorite);

        if ($favorite !== null) {
            return $this->item('free_spirit_goal', 'star', 'goals.show', ['goal' => $favorite->id], [
                'title' => $favorite->title,
            ]);
        }

        return $this->item('free_spirit', 'star', 'plans.index', ['tab' => 'goals']);
    }

    /**
     * @param \Illuminate\Support\Collection<array-key, \App\Models\CategoryLevel> $levels
     * @return array{key: string, icon: string, route: string, parameters: array<string, int|string>, replace: array<string, int|string>}|null
     */
    private function community($levels): ?array
    {
        $community = $levels->first(fn($level) => $level->category && in_array(
            Str::slug($level->category->name, '_'),
            ['community', 'bendruomene'],
            true
        ));

        if ($community === null) {
            return null;
        }

        return $this->item('philanthropist', 'users', 'category.show', ['category' => $community->category_id]);
    }

    /**
     * @param array<string, int|string> $parameters
     * @param array<string, int|string> $replace
     * @return array{key: string, icon: string, route: string, parameters: array<string, int|string>, replace: array<string, int|string>}
     */
    private function item(string $key, string $icon, string $route, array $parameters = [], array $replace = []): array
    {
        return compact('key', 'icon', 'route', 'parameters', 'replace');
    }
}
