<?php

namespace App\Services\Preferences;

use App\Models\Preferences\UserAssessment;
use App\Models\Preferences\UserPreference;
use App\Models\User;

class SurveyPreferencesService
{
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

    public function resolve(User $user): array
    {
        $user->loadMissing('preferences');
        $preferences = $user->preferences;
        $survey = $this->latest($user);

        return [
            'gamification_level' => $preferences?->gamification_level
                ?? $survey['gamification_level'] ?? UserPreference::GAMIFICATION_SUBTLE,
            'xp_mode' => $preferences?->xp_mode
                ?? $survey['xp_mode'] ?? UserPreference::XP_MANUAL,
            'show_streak' => (bool) ($preferences?->show_streak
                ?? $survey['show_streak'] ?? true),
            'priority_category_ids' => $preferences?->priority_category_ids
                ?? $survey['priority_category_ids'] ?? [],
        ];
    }
}
