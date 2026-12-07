<?php

namespace App\Services\Preferences;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class DashboardPersonalizationService
{
    private const DEFAULT_PANELS = ['habits', 'progress', 'tasks', 'goals'];

    private const PRIMARY_PANELS = [
        'philanthropist' => 'goals',
        'socializer' => 'progress',
        'free_spirit' => 'goals',
        'achiever' => 'goals',
        'player' => 'progress',
        'disruptor' => 'habits',
    ];

    public function __construct(private readonly MotivationProfileService $profiles)
    {
    }

    /**
     * @return array{level: string, types: list<string>, priority: list<string>, panels: list<string>}
     */
    public function forUser(User $user): array
    {
        return self::layout(
            $this->profiles->gamificationLevel($user),
            $this->profiles->scores($user),
            $user->preferences?->player_type_override
        );
    }

    /**
     * @param array<array-key, mixed> $scores
     * @return array{level: string, types: list<string>, priority: list<string>, panels: list<string>}
     */
    public static function layout(string $level, array $scores, ?string $override = null): array
    {
        $types = AdaptiveGamificationService::dashboardTypes($scores, $level, $override);
        $priority = $level === 'prominent'
            ? array_values(array_unique(array_map(fn($type) => self::PRIMARY_PANELS[$type], $types)))
            : [];

        // Daily progress keeps its standard position independently of HEXAD.
        // Preserve the relative order of all other prioritized panels.
        $panels = array_values(array_diff(
            array_unique(array_merge($priority, self::DEFAULT_PANELS)),
            ['progress']
        ));
        array_splice($panels, 1, 0, ['progress']);

        return [
            'level' => $level,
            'types' => $types,
            'priority' => $priority,
            'panels' => $panels,
        ];
    }

    /**
     * Find relevant goals outside the limited dashboard list, without loading all
     * of the user's goals or including hidden categories or other users' goals.
     *
     * @param list<string> $types
     * @param list<int> $visibleCategoryIds
     * @param iterable<array-key, Goal> $displayedGoals
     * @return list<Goal>
     */
    public function goalCandidates(User $user, array $types, array $visibleCategoryIds, iterable $displayedGoals): array
    {
        $goals = [];
        // Keep the existing fallback order; any displayed favorite already has
        // the same priority ordering as the targeted favorite query below.
        foreach ($displayedGoals as $goal) {
            $goals[$goal->id] = $goal;
        }
        if ($visibleCategoryIds !== [] && array_intersect(['achiever', 'free_spirit'], $types) !== []) {
            $query = $user->goals()->where('is_completed', false)
                ->whereIn('category_id', $visibleCategoryIds);
            if (in_array('achiever', $types, true)) {
                $started = (clone $query)->where('progress', '>', 0)->where('progress', '<', 100)
                    ->orderByDesc('is_important')->orderByDesc('is_favorite')
                    ->orderByDesc('progress')->orderBy('id')->first();
                if ($started !== null) {
                    $goals[$started->id] ??= $started;
                }
            }
            if (in_array('free_spirit', $types, true)) {
                $favorite = (clone $query)->where('is_favorite', true)
                    ->orderByDesc('is_important')->orderByDesc('updated_at')->orderBy('id')->first();
                if ($favorite !== null) {
                    $goals[$favorite->id] ??= $favorite;
                }
            }
        }
        return array_values($goals);
    }

    /**
     * @param array{level: string, types: list<string>, priority: list<string>, panels: list<string>} $layout
     * @param iterable<array-key, Goal> $activeGoals
     * @param iterable<array-key, \App\Models\CategoryLevel> $categoryLevels
     * @param array{habit_total?: int|string|bool|float|null, habit_done?: int|string|bool|float|null} $metrics
     * @return list<array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}>
     */
    public function cards(User $user, array $layout, iterable $activeGoals, iterable $categoryLevels, array $metrics): array
    {
        if (!$layout['types'] || !in_array($layout['level'], ['subtle', 'prominent'], true)) {
            return [];
        }

        $goals = collect($activeGoals);
        $categories = collect($categoryLevels)->filter(fn($level): bool => $level->category !== null);
        $community = null;
        $cards = [];
        foreach ($layout['types'] as $type) {
            $card = match ($type) {
                'achiever' => $this->achiever($goals),
                'free_spirit' => $this->freedom($goals),
                'player' => $this->player($user),
                'disruptor' => $this->routine($metrics),
                'socializer', 'philanthropist' => $this->community($user, $type, $categories, $community),
                default => throw new \LogicException('Unknown player type.'),
            };
            $card['type'] = $type;
            $card['actions'] = array_values(array_filter($card['actions'], fn($action) => Route::has($action['route'])));
            if ($card['actions']) {
                $cards[] = $card;
            }
        }
        return $cards;
    }

    /**
     * @param \Illuminate\Support\Collection<array-key, Goal> $goals
     * @return array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}
     */
    private function achiever($goals): array
    {
        $goal = $goals->filter(fn($goal) => (float) $goal->progress > 0 && (float) $goal->progress < 100)
            ->sortBy([['is_important', 'desc'], ['is_favorite', 'desc'], ['progress', 'desc'], ['id', 'asc']])->first()
            ?? $goals->first();
        $card = $this->card('achiever', 'target', $goal ? 'achiever_goal' : 'achiever_empty', [
            $goal ? $this->action('open_goal', 'goals.show', ['goal' => $goal->id]) : $this->action('open_goals', 'plans.index', ['tab' => 'goals']),
            $this->action('open_progress', 'progress.index'),
        ]);
        if ($goal) {
            $card['subject'] = $goal->title;
            $card['progress'] = max(0, min(100, (int) round((float) $goal->progress)));
            $card['value'] = $card['progress'] . '%';
            $card['metric'] = 'goal_progress';
        }
        return $card;
    }

    /**
     * @param \Illuminate\Support\Collection<array-key, Goal> $goals
     * @return array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}
     */
    private function freedom($goals): array
    {
        $favorite = $goals->first(fn($goal) => (bool) $goal->is_favorite);
        $card = $this->card('free_spirit', 'compass', $favorite ? 'freedom_favorite' : 'freedom_empty', [
            $favorite ? $this->action('open_goal', 'goals.show', ['goal' => $favorite->id]) : $this->action('open_goals', 'plans.index', ['tab' => 'goals']),
            $this->action('customize', 'mascot.edit'),
        ]);
        $card['subject'] = $favorite?->title;
        return $card;
    }

    /**
     * @return array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}
     */
    private function player(User $user): array
    {
        $game = $user->gameDetails;
        $card = $this->card('player', 'gift', 'player_description', [
            $this->action('customize', 'mascot.edit'),
            $this->action('open_badges', 'profile.badges'),
        ]);
        $card['value'] = (string) max(0, (int) ($game->coins ?? 0));
        $card['metric'] = 'coins';
        return $card;
    }

    /**
     * @param array{habit_total?: int|string|bool|float|null, habit_done?: int|string|bool|float|null} $metrics
     * @return array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}
     */
    private function routine(array $metrics): array
    {
        $total = max(0, (int) ($metrics['habit_total'] ?? 0));
        $done = max(0, min($total, (int) ($metrics['habit_done'] ?? 0)));
        $card = $this->card('disruptor', 'shuffle', 'disruptor_description', [
            $this->action('open_habits', 'plans.index', ['tab' => 'habits']),
            $this->action('new_habit', 'habits.create'),
        ]);
        if ($total > 0) {
            $card['value'] = $done . ' / ' . $total;
            $card['metric'] = 'today_habits';
            $card['progress'] = (int) round($done / $total * 100);
        }
        return $card;
    }

    /**
     * @param \Illuminate\Support\Collection<array-key, \App\Models\CategoryLevel> $categories
     * @param array{participates: bool, goals?: int, members?: int}|null $community
     * @param-out array{participates: bool, goals?: int, members?: int} $community
     * @return array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}
     */
    private function community(User $user, string $type, $categories, ?array &$community): array
    {
        if ($community === null) {
            $community = ['participates' => DB::table('community_participants')->where('user_id', $user->id)->exists()];
        }
        $participates = $community['participates'];
        $isPhilanthropist = $type === 'philanthropist';
        $actions = [$this->action($isPhilanthropist ? 'shared_progress' : 'open_members', 'leaderboard.index', ['tab' => $isPhilanthropist ? 'overview' : 'members'])];
        if ($isPhilanthropist) {
            $category = $categories->first(fn($level) => $level->category !== null && in_array(Str::slug($level->category->name, '_'), ['community', 'bendruomene'], true));
            if ($category) {
                array_unshift($actions, $this->action('open_area', 'category.show', ['category' => $category->category_id]));
            }
        }
        $card = $this->card($type, $isPhilanthropist ? 'heart-handshake' : 'users', $participates ? $type . '_joined' : $type . '_not_joined', $actions);
        if ($participates) {
            if ($isPhilanthropist) {
                $community['goals'] ??= Goal::query()->where('is_completed', true)
                    ->whereIn('user_id', DB::table('community_participants')->select('user_id'))->count();
                $card['value'] = (string) $community['goals'];
                $card['metric'] = 'community_goals';
            } else {
                $community['members'] ??= DB::table('community_participants')->count();
                $card['value'] = (string) $community['members'];
                $card['metric'] = 'community_members';
            }
        }
        return $card;
    }

    /**
     * @param list<array{label: string, route: string, parameters: array<string, int|string>}> $actions
     * @return array{title: string, icon: string, description: string, subject: string|null, value: string|null, metric: string|null, progress: int|null, actions: list<array{label: string, route: string, parameters: array<string, int|string>}>, type?: string}
     */
    private function card(string $type, string $icon, string $description, array $actions): array
    {
        return [
            'title' => 'title_' . $type,
            'icon' => $icon,
            'description' => $description,
            'subject' => null,
            'value' => null,
            'metric' => null,
            'progress' => null,
            'actions' => $actions
        ];
    }

    /**
     * @param array<string, int|string> $parameters
     * @return array{label: string, route: string, parameters: array<string, int|string>}
     */
    private function action(string $label, string $route, array $parameters = []): array
    {
        return compact('label', 'route', 'parameters');
    }
}
