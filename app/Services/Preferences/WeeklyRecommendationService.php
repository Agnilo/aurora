<?php

namespace App\Services\Preferences;

final class WeeklyRecommendationService
{
    private const ACTIONS = [
        'progress' => ['route' => 'progress.index', 'parameters' => [], 'section' => 'progress', 'icon' => 'trending-up'],
        'routine' => ['route' => 'plans.index', 'parameters' => ['tab' => 'habits'], 'section' => 'plans', 'icon' => 'repeat-2'],
        'freedom' => ['route' => 'plans.index', 'parameters' => ['tab' => 'goals'], 'section' => 'plans', 'icon' => 'compass'],
        'focus' => ['route' => 'focus.index', 'parameters' => [], 'section' => 'focus', 'icon' => 'timer'],
        'meaning' => ['route' => 'plans.index', 'parameters' => ['tab' => 'goals'], 'section' => 'plans', 'icon' => 'heart-handshake'],
        'satisfaction' => ['route' => 'progress.index', 'parameters' => [], 'section' => 'progress', 'icon' => 'list-checks'],
        'community' => ['route' => 'leaderboard.index', 'parameters' => [], 'section' => 'community', 'icon' => 'users'],
        'xp' => ['route' => 'progress.index', 'parameters' => [], 'section' => 'progress', 'icon' => 'star'],
        'badges' => ['route' => 'profile.badges', 'parameters' => [], 'section' => 'badges', 'icon' => 'award'],
        'mascot' => ['route' => 'mascot.edit', 'parameters' => [], 'section' => 'mascot', 'icon' => 'gift'],
    ];

    private const PROFILE_FACTORS = [
        'philanthropist' => 'meaning',
        'socializer' => 'community',
        'free_spirit' => 'freedom',
        'achiever' => 'progress',
        'player' => 'mascot',
        'disruptor' => 'routine',
    ];

    private const GAME_FACTORS = ['xp', 'badges', 'mascot'];

    /**
     * Reflection takes priority. Activity windows are descriptive context only.
     * @param array<string, mixed> $weekly
     * @return array{source: string, cards: list<array{factor: string, route: string, parameters: array<string, string>, section: string, icon: string, count: int|null}>}
     */
    public function build(array $weekly, mixed $layout): array
    {
        $layout = is_array($layout) ? $layout : [];
        $level = $layout['level'] ?? null;
        $showGame = in_array($level, ['subtle', 'prominent'], true);
        $selected = $weekly['selected'] ?? [];
        $selected = is_array($selected) ? $selected : [];
        $source = 'empty';
        $factors = [];

        if (in_array('none', $selected, true)) {
            return ['source' => 'none', 'cards' => []];
        }
        if (in_array('unsure', $selected, true)) {
            return ['source' => 'unsure', 'cards' => []];
        }
        if ($selected !== []) {
            $source = 'reflection';
            foreach ($selected as $factor) {
                if (is_string($factor) && isset(self::ACTIONS[$factor])) {
                    $factors[] = $factor;
                }
            }
        } elseif ($showGame) {
            $types = $layout['types'] ?? [];
            if (is_array($types)) {
                foreach ($types as $type) {
                    if (is_string($type) && isset(self::PROFILE_FACTORS[$type])) {
                        $factors[] = self::PROFILE_FACTORS[$type];
                    }
                }
            }
            if ($factors !== []) {
                $source = 'profile';
            }
        }

        $counts = [];
        $sections = $weekly['sections'] ?? [];
        if (($weekly['enabled'] ?? false) === true
            && ($weekly['outsideRetention'] ?? false) === false
            && ($weekly['partialRetention'] ?? false) === false
            && is_array($sections)) {
            foreach ($sections as $section) {
                if (!is_array($section)) {
                    continue;
                }
                $key = $section['key'] ?? null;
                $count = $section['count'] ?? null;
                if (is_string($key) && is_int($count) && $count > 0) {
                    $counts[$key] = $count;
                }
            }
        }

        $cards = [];
        foreach (array_unique($factors) as $factor) {
            if (!$showGame && in_array($factor, self::GAME_FACTORS, true)) {
                continue;
            }
            $action = self::ACTIONS[$factor];
            $cards[] = ['factor' => $factor] + $action + ['count' => $counts[$action['section']] ?? null];
        }
        if ($source === 'reflection' && $cards === []) {
            $source = 'reflection_unavailable';
        }
        return ['source' => $source, 'cards' => $cards];
    }
}
