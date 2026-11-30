<?php

namespace App\Services\Preferences;

use App\Models\User;

class StreakVisibilityService
{
    public function visible(User $user): bool
    {
        $user->loadMissing('preferences');

        if (app(MotivationProfileService::class)->gamificationLevel($user) === 'hidden') {
            return false;
        }

        return (bool) ($user->preferences?->show_streak
            ?? app(SurveyPreferencesService::class)->latest($user)['show_streak'] ?? true);
    }
}
