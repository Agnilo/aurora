<?php

namespace App\Services\Preferences;

use App\Models\User;

class StreakVisibilityService
{
    public function visible(User $user): bool
    {
        return app(SurveyPreferencesService::class)->showStreak($user);
    }
}
