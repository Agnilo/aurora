<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\Goal;
use App\Models\Habit;
use App\Models\Task;
use App\Models\User;
use App\Services\Preferences\CategoryVisibilityService;
use App\Services\Preferences\MotivationProfileService;
use App\Services\Preferences\StreakVisibilityService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Ramsey\Uuid\Uuid;

class NotificationCenter
{
    public const GROUPS = ['deadlines', 'habits', 'achievements', 'gamification', 'motivation'];
    private const GAMIFIED = ['badge', 'level', 'streak_badge'];
    private const GROUP_TYPES = [
        'deadlines' => ['task_tomorrow', 'task_today', 'task_overdue'],
        'habits' => ['habit_due'],
        'achievements' => ['goal', 'milestone'],
        'gamification' => ['badge', 'level', 'streak_badge'],
        'motivation' => ['motivation'],
    ];

    /**
     * @return array{deadlines: bool, habits: bool, achievements: bool, gamification: bool, motivation: bool}
     */
    public function settings(User $user): array
    {
        $defaults = [
            'deadlines' => true,
            'habits' => false,
            'achievements' => true,
            'gamification' => true,
            'motivation' => true,
        ];
        $stored = DB::table('notification_preferences')->where('user_id', $user->id)->value('settings');
        $decoded = is_string($stored) ? json_decode($stored, true) : null;
        if (!is_array($decoded)) {
            return $defaults;
        }
        return [
            'deadlines' => is_bool($decoded['deadlines'] ?? null) ? $decoded['deadlines'] : $defaults['deadlines'],
            'habits' => is_bool($decoded['habits'] ?? null) ? $decoded['habits'] : $defaults['habits'],
            'achievements' => is_bool($decoded['achievements'] ?? null) ? $decoded['achievements'] : $defaults['achievements'],
            'gamification' => is_bool($decoded['gamification'] ?? null) ? $decoded['gamification'] : $defaults['gamification'],
            'motivation' => is_bool($decoded['motivation'] ?? null) ? $decoded['motivation'] : $defaults['motivation'],
        ];
    }

    /**
     * @param array<string, bool> $settings
     */
    public function saveSettings(User $user, array $settings): void
    {
        DB::table('notification_preferences')->upsert([
            [
                'user_id' => $user->id,
                'settings' => json_encode($settings, JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ], ['user_id'], ['settings', 'updated_at']);
    }

    private function group(string $type): string
    {
        foreach (self::GROUP_TYPES as $group => $types) {
            if (in_array($type, $types, true)) {
                return $group;
            }
        }
        return 'system';
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, bool>|null $settings
     */
    public function publish(User $user, string $type, string $eventKey, array $data = [], ?array $settings = null): bool
    {
        if (!Schema::hasTable('notifications') || !Schema::hasTable('notification_preferences')) {
            return false;
        }
        $group = $this->group($type);
        $settings ??= $this->settings($user);
        if ($group !== 'system' && !($settings[$group] ?? false)) {
            return false;
        }
        if (in_array($type, self::GAMIFIED, true) && app(MotivationProfileService::class)->gamificationLevel($user) === 'hidden') {
            return false;
        }
        if ($type === 'streak_badge' && !app(StreakVisibilityService::class)->visible($user)) {
            return false;
        }
        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'aurora:notifications:' . $user->getMorphClass() . ':' . $user->id . ':' . $type . ':' . $eventKey)->toString();
        return (bool) DB::table('notifications')->insertOrIgnore([
            'id' => $id,
            'type' => $type,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @return \Illuminate\Database\Eloquent\Relations\MorphMany<DatabaseNotification, User> */
    public function inbox(User $user): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        $query = $user->notifications()->whereNull('dismissed_at');
        // A disabled category must not contribute to the inbox or unread badge.
        // Keep stored history; re-enabling a category restores undismissed items.
        $settings = $this->settings($user);
        foreach (self::GROUP_TYPES as $group => $types) {
            if (!$settings[$group]) {
                $query->whereNotIn('type', $types);
            }
        }
        if (app(MotivationProfileService::class)->gamificationLevel($user) === 'hidden') {
            $query->whereNotIn('type', self::GAMIFIED);
        } elseif (!app(StreakVisibilityService::class)->visible($user)) {
            $query->where('type', '!=', 'streak_badge');
        }
        return $query;
    }

    public function refreshReminders(User $user): void
    {
        $settings = $this->settings($user);
        $today = now(\Illuminate\Support\Facades\Config::string('app.timezone'))->startOfDay();
        $dates = [
            $today->copy()->addDay()->toDateString() => 'task_tomorrow',
            $today->toDateString() => 'task_today',
            $today->copy()->subDay()->toDateString() => 'task_overdue',
        ];
        $categories = ($settings['deadlines'] || $settings['habits']) ? app(CategoryVisibilityService::class)->ids($user) : [];
        if ($settings['deadlines']) {
            Task::query()->ownedBy($user)->whereNull('completed_at')->whereNull('archived_at')
                ->whereIn('category_id', $categories)
                ->whereDate('scheduled_on', '>=', $today->copy()->subDay())
                ->whereDate('scheduled_on', '<=', $today->copy()->addDay())
                ->chunkById(100, function ($tasks) use ($user, $dates, $settings) {
                    foreach ($tasks as $task) {
                        $date = $task->scheduled_on?->toDateString();
                        if ($date === null || !isset($dates[$date])) {
                            continue;
                        }
                        $this->publish($user, $dates[$date], $task->id . ':' . $date, ['task_id' => $task->id, 'name' => $task->title, 'date' => $date], $settings);
                    }
                });
        }
        if ($settings['habits']) {
            Habit::query()->where('user_id', $user->id)->whereNull('archived_at')->whereIn('category_id', $categories)
                ->with('latestCompletion')->chunkById(100, function ($habits) use ($user, $settings) {
                    foreach ($habits as $habit) {
                        if ($habit->dueToday() && !$habit->current_completion?->completed_at) {
                            $this->publish($user, 'habit_due', $habit->id . ':' . $habit->period(), ['habit_id' => $habit->id, 'name' => $habit->title], $settings);
                        }
                    }
                });
        }
        $remindAt = $user->preferences?->motivation_remind_at;
        if ($settings['motivation'] && $remindAt && $remindAt->lte(now())) {
            $eventKey = $remindAt->toISOString();
            if ($eventKey !== null) {
                $this->publish($user, 'motivation', $eventKey, [], $settings);
            }
        }
    }

    /**
     * @return array{title: string, body: string, icon: string, tone: string}
     */
    public function presentation(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        $name = $data['name'] ?? '';
        $name = is_string($name) ? $name : (is_scalar($name) ? (string) $name : '');
        if ($notification->type === 'milestone' && trim($name) === '') {
            $name = t('notifications.unnamed_milestone');
        }
        if (in_array($notification->type, ['badge', 'streak_badge'], true)) {
            $badge = Badge::find($data['badge_id'] ?? null);
            $name = $badge->translated_name ?? $name;
        }
        $type = $notification->type === 'streak_badge' ? 'badge' : $notification->type;
        $type = in_array($type, ['task_tomorrow', 'task_today', 'task_overdue', 'habit_due', 'badge', 'level', 'goal', 'milestone', 'motivation', 'system'], true) ? $type : 'system';
        return [
            'title' => t('notifications.' . $type . '_title'),
            'body' => t('notifications.' . $type . '_body', ['name' => $name, 'level' => $data['level'] ?? '', 'date' => $data['date'] ?? '']),
            'icon' => match ($type) {
                'task_today', 'task_tomorrow' => 'lucide-calendar-clock',
                'task_overdue' => 'lucide-alert-circle',
                'habit_due' => 'lucide-repeat',
                'badge' => 'lucide-award',
                'level' => 'lucide-star',
                'goal' => 'lucide-target',
                'milestone' => 'lucide-flag',
                'motivation' => 'lucide-clipboard-list',
                default => 'lucide-info',
            },
            'tone' => match ($type) {
                'task_today', 'task_tomorrow', 'level' => 'gold',
                'task_overdue' => 'danger',
                'badge' => 'purple',
                'goal', 'milestone' => 'green',
                'habit_due' => 'pink',
                'motivation' => 'blue',
                default => 'neutral',
            },
        ];
    }

    public function destination(User $user, DatabaseNotification $notification, string $locale): string
    {
        $data = $notification->data;
        if (in_array($notification->type, ['task_today', 'task_tomorrow', 'task_overdue'], true)) {
            if ($task = Task::ownedBy($user)->whereKey($data['task_id'] ?? null)->first()) {
                return route('tasks.edit', ['locale' => $locale, 'task' => $task]);
            }
            return route('plans.index', ['locale' => $locale, 'tab' => 'tasks']);
        }
        if ($notification->type === 'habit_due') {
            if ($habit = Habit::where('user_id', $user->id)->whereKey($data['habit_id'] ?? null)->first()) {
                return route('habits.edit', ['locale' => $locale, 'habit' => $habit]);
            }
            return route('plans.index', ['locale' => $locale, 'tab' => 'habits']);
        }
        if (in_array($notification->type, ['goal', 'milestone'], true)) {
            if ($goal = Goal::where('user_id', $user->id)->whereKey($data['goal_id'] ?? null)->first()) {
                return route('goals.show', ['locale' => $locale, 'goal' => $goal]);
            }
            return route('goals.index', ['locale' => $locale]);
        }
        return match ($notification->type) {
            'badge', 'streak_badge' => route('profile.badges', ['locale' => $locale]),
            'level' => route('dashboard', ['locale' => $locale]),
            'motivation' => route('preferences.motivation.create', ['locale' => $locale]),
            default => route('notifications.index', ['locale' => $locale]),
        };
    }
}
