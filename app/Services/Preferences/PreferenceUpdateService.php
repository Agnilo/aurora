<?php

namespace App\Services\Preferences;

use App\Models\Preferences\UserPreference;
use App\Models\User;
use App\Services\TaskXpService;
use Illuminate\Support\Facades\DB;

/** Apply validated presentation preferences without editing assessment answers. */
final class PreferenceUpdateService
{
    /**
     * @param array{gamification_level: string, xp_mode: string, show_streak: string, priority_mode: string, priority_category_ids?: array<array-key, int|string|bool|float>} $data
     */
    public function apply(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->unsetRelation('preferences');
            $taskXp = app(TaskXpService::class);
            $previousMode = $taskXp->mode($user);
            $preferences = $user->preferences()->lockForUpdate()->firstOrCreate([]);
            $preferences->gamification_level = $data['gamification_level'] === 'survey' ? null : $data['gamification_level'];
            $preferences->xp_mode = $data['xp_mode'] === 'survey' ? null : $data['xp_mode'];
            $preferences->show_streak = match ($data['show_streak']) {
                'show' => true, 'hide' => false, default => null,
            };
            $preferences->priority_category_ids = match ($data['priority_mode']) {
                'survey' => null,
                'none' => [],
                'custom' => array_values(array_map(static fn(int|string|bool|float $id): int => (int) $id, $data['priority_category_ids'] ?? throw new \LogicException('Missing validated priority categories.'))),
                default => throw new \InvalidArgumentException('Invalid priority mode.'),
            };
            $preferences->confirmed_at = $preferences->gamification_level !== null
                || $preferences->xp_mode !== null || $preferences->show_streak !== null
                || $preferences->priority_category_ids !== null || $preferences->player_type_override !== null ? now() : null;
            $preferences->save();
            $user->unsetRelation('preferences');
            $currentMode = $taskXp->mode($user);
            if ($previousMode === UserPreference::XP_MANUAL && $currentMode === UserPreference::XP_SYSTEM) {
                $taskXp->rememberManualPoints($user);
            }
            if ($currentMode === UserPreference::XP_SYSTEM) {
                $taskXp->syncOpenTasks($user);
            } elseif ($previousMode === UserPreference::XP_SYSTEM) {
                $taskXp->restoreManualPoints($user);
            }
        });
    }
}
