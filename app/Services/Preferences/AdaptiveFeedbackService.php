<?php

namespace App\Services\Preferences;

use App\Models\Preferences\UserPreference;
use App\Models\User;
use InvalidArgumentException;

class AdaptiveFeedbackService
{
    public function __construct(private readonly MotivationProfileService $profiles)
    {
    }

    /**
     * @param array{xp?: int, coins?: int, level?: int|null, badges?: list<array{name: string, image?: string|null, description?: string, id?: int}>} $reward
     * @return list<array{kind: string, message: string, title: string, detail: string, amount?: string, image?: string|null, description?: string}>
     */
    public function completion(User $user, string $activity, array $reward, bool $goalCompleted = false, bool $milestoneCompleted = false): array
    {
        if (!in_array($activity, ['task', 'habit'], true)) {
            throw new InvalidArgumentException('Unsupported completion activity.');
        }
        $level = $this->profiles->gamificationLevel($user);
        if ($level === UserPreference::GAMIFICATION_HIDDEN) {
            $message = t('celebration.' . $activity . '_saved');
            return [['kind' => 'confirmation', 'message' => $message, 'title' => $message, 'detail' => '', 'amount' => '']];
        }
        $types = $level === UserPreference::GAMIFICATION_PROMINENT
            ? AdaptiveGamificationService::focusTypes(
                $this->profiles->scores($user),
                $level,
                $user->preferences?->player_type_override
            )
            : [];

        $notices = self::compose(
            $activity,
            $reward,
            $types,
            false,
            false,
            static fn(string $key, array $replace, string $fallback): string => t($key, $replace, $fallback),
            true
        );
        if ($activity === 'task' && $milestoneCompleted) {
            $notices[] = self::achievement('milestone', t('celebration.milestone_title'), t('adaptive_feedback.milestone_completed'));
        }
        if ($activity === 'task' && $goalCompleted) {
            $notices[] = self::achievement('goal', t('celebration.goal_title'), t('adaptive_feedback.goal_completed'));
        }
        $earnedLevel = $reward['level'] ?? 0;
        if ($earnedLevel > 0) {
            $notices[] = self::achievement('level', t('celebration.level_title'), t('celebration.level_detail', ['level' => $earnedLevel]), (string) $earnedLevel);
        }
        foreach ($reward['badges'] ?? [] as $badge) {
            $notices[] = self::achievement('badge', t('celebration.badge_title'), $badge['name'], '', $badge['image'] ?? null, $badge['description'] ?? '');
        }
        return $notices;
    }

    /**
     * @return array{kind: string, message: string, title: string, detail: string, amount: string, image: string|null, description: string}
     */
    private static function achievement(string $kind, string $title, string $detail, string $amount = '', ?string $image = null, string $description = ''): array
    {
        return [
            'kind' => $kind,
            'message' => trim($title . ' ' . $detail),
            'title' => $title,
            'detail' => $detail,
            'amount' => $amount,
            'image' => $image,
            'description' => $description,
        ];
    }

    /**
     * @param array{xp?: int, coins?: int} $reward
     * @param list<string> $types
     * @param callable(string, array<string, int>, string): string $translate
     * @return ($structured is true ? list<array{kind: string, message: string, title: string, detail: string, amount?: string, image?: string|null, description?: string}> : list<string>)
     */
    public static function compose(string $activity, array $reward, array $types, bool $goalCompleted, bool $milestoneCompleted, callable $translate, bool $structured = false): array
    {
        if (!in_array($activity, ['task', 'habit'], true)) {
            throw new InvalidArgumentException('Unsupported completion activity.');
        }

        $reward = ['xp' => (int) ($reward['xp'] ?? 0), 'coins' => (int) ($reward['coins'] ?? 0)];
        $baseKey = $activity === 'task' ? 'gamification.task_done' : 'gamification.habit_done';
        $parts = [$translate($baseKey, $reward, $baseKey)];

        if ($activity === 'task' && $goalCompleted) {
            $parts[] = $translate('adaptive_feedback.goal_completed', [], '');
        }
        if ($activity === 'task' && $milestoneCompleted) {
            $parts[] = $translate('adaptive_feedback.milestone_completed', [], '');
        }

        $allowed = ['philanthropist', 'socializer', 'free_spirit', 'achiever', 'player', 'disruptor'];
        $types = array_values(array_intersect($allowed, $types));
        if (count($types) <= 2) {
            foreach ($types as $type) {
                $parts[] = $translate('adaptive_feedback.' . $type, [], '');
            }
        }

        $parts = array_values(array_unique(array_filter(array_map('trim', $parts))));
        $main = implode(' ', $parts);
        $messages = [
            $structured ? [
                'kind' => 'activity',
                'message' => $main,
                'title' => $parts[0] ?? $main,
                'detail' => implode(' ', array_slice($parts, 1)),
            ] : $main
        ];
        if ($reward['xp'] > 0) {
            $xpNotice = trim($translate('gamification.xp_earned', ['xp' => $reward['xp']], ''));
            if ($xpNotice !== '') {
                $messages[] = $structured ? self::rewardNotice('xp', $reward['xp'], $xpNotice, $translate) : $xpNotice;
            }
        }
        if ($reward['coins'] > 0) {
            $coinNotice = trim($translate('gamification.coins_earned', ['coins' => $reward['coins']], ''));
            if ($coinNotice !== '') {
                $messages[] = $structured ? self::rewardNotice('coins', $reward['coins'], $coinNotice, $translate) : $coinNotice;
            }
        }

        return $messages;
    }

    /**
     * @param callable(string, array<string, int>, string): string $translate
     * @return array{kind: string, message: string, title: string, detail: string, amount: string}
     */
    private static function rewardNotice(string $kind, int $amount, string $message, callable $translate): array
    {
        $title = trim($translate('gamification.toast_' . $kind . '_title', [], ''));
        return [
            'kind' => $kind,
            'message' => $message,
            'title' => $title !== '' ? $title : $message,
            'detail' => $title !== '' ? $translate('gamification.toast_' . $kind . '_detail', [], '') : '',
            'amount' => $title !== '' ? '+' . $amount . ($kind === 'xp' ? ' XP' : '') : '',
        ];
    }
}
