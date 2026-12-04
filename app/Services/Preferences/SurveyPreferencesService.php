<?php

namespace App\Services\Preferences;

use App\Models\Preferences\UserAssessment;
use App\Models\Preferences\UserPreference;
use App\Models\User;

class SurveyPreferencesService
{
    /**
     * @return array<string, mixed>
     */
    public function latest(User $user): array
    {
        $assessment = $user->assessments()
            ->where('type', UserAssessment::TYPE_ONBOARDING)
            ->whereNotNull('completed_at')
            ->whereNotNull('recommended_preferences')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->cursor()
            ->first(fn(UserAssessment $record) => !empty($record->recommended_preferences));

        return $assessment?->effectiveSurveyPreferences() ?? [];
    }

    public function gamificationLevel(User $user): string
    {
        $value = $this->resolveFields($user, ['gamification_level'])['gamification_level'] ?? null;
        if (!is_string($value)) {
            throw new \LogicException('Invalid resolved preference: gamification_level.');
        }
        return $value;
    }

    public function xpMode(User $user): string
    {
        $value = $this->resolveFields($user, ['xp_mode'])['xp_mode'] ?? null;
        if (!is_string($value)) {
            throw new \LogicException('Invalid resolved preference: xp_mode.');
        }
        return $value;
    }

    public function showStreak(User $user): bool
    {
        $value = $this->resolveFields($user, ['gamification_level', 'show_streak'])['show_streak'] ?? null;
        if (!is_bool($value)) {
            throw new \LogicException('Invalid resolved preference: show_streak.');
        }
        return $value;
    }

    /** @return array<array-key, mixed> */
    public function categoryIds(User $user): array
    {
        $value = $this->resolveFields($user, ['priority_category_ids'])['priority_category_ids'] ?? null;
        if (!is_array($value)) {
            throw new \LogicException('Invalid resolved preference: priority_category_ids.');
        }
        return $value;
    }

    /** @return array<string, mixed> */
    public function resolve(User $user): array
    {
        return $this->resolveFields($user, [
            'gamification_level',
            'xp_mode',
            'show_streak',
            'priority_category_ids',
        ]);
    }

    /**
     * Apply the same rules using a preloaded latest survey for batched reporting.
     * The supplied survey must already be normalized by effectiveSurveyPreferences().
     * @param array<string, mixed> $survey
     * @return array<string, mixed>
     */
    public function resolveWithSurvey(User $user, array $survey): array
    {
        return $this->resolveFields($user, [
            'gamification_level',
            'xp_mode',
            'show_streak',
            'priority_category_ids',
        ], $survey);
    }

    /**
     * @param list<'gamification_level'|'xp_mode'|'show_streak'|'priority_category_ids'> $fields
     * @param array<string,mixed>|null $survey
     * @return array<string, mixed>
     */
    private function resolveFields(User $user, array $fields, ?array $survey = null): array
    {
        $user->loadMissing('preferences');
        $preferences = $user->preferences;
        $resolved = [];
        foreach ($fields as $field) {
            // Hidden mode suppresses streak presentation, without changing the saved choice.
            if ($field === 'show_streak' && ($resolved['gamification_level'] ?? null) === UserPreference::GAMIFICATION_HIDDEN) {
                $resolved[$field] = false;
                continue;
            }
            $override = $preferences?->{$field};
            if ($this->valid($field, $override)) {
                $resolved[$field] = $override;
                continue;
            }
            $survey ??= $this->latest($user);
            $value = $survey[$field] ?? null;
            $resolved[$field] = $this->valid($field, $value) ? $value : match ($field) {
                'gamification_level' => UserPreference::GAMIFICATION_SUBTLE,
                'xp_mode' => UserPreference::XP_MANUAL,
                'show_streak' => true,
                'priority_category_ids' => [],
            };
        }
        return $resolved;
    }

    /** @param 'gamification_level'|'xp_mode'|'show_streak'|'priority_category_ids' $field */
    private function valid(string $field, mixed $value): bool
    {
        return match ($field) {
            'gamification_level' => in_array($value, [UserPreference::GAMIFICATION_HIDDEN, UserPreference::GAMIFICATION_SUBTLE, UserPreference::GAMIFICATION_PROMINENT], true),
            'xp_mode' => in_array($value, [UserPreference::XP_MANUAL, UserPreference::XP_SYSTEM], true),
            'show_streak' => is_bool($value),
            'priority_category_ids' => is_array($value),
        };
    }
}
