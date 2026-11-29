<?php

namespace App\Providers;

use App\Models\Goal;
use App\Models\HabitCompletion;
use App\Models\Preferences\UserAssessment;
use App\Services\BadgeAwardingService;
use Illuminate\Support\ServiceProvider;

class BadgeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Goal::created(function (Goal $goal): void {
            if ($user = $goal->user)
                BadgeAwardingService::check($user, 'general');
        });
        HabitCompletion::saved(function (HabitCompletion $entry): void {
            if ($entry->completed_at && ($entry->wasRecentlyCreated || $entry->wasChanged('completed_at'))) {
                if ($user = $entry->habit?->user)
                    BadgeAwardingService::check($user, 'habit');
            }
        });
        UserAssessment::saved(function (UserAssessment $assessment): void {
            if (
                $assessment->completed_at && $assessment->scoring_version && $assessment->profile_scores
                && ($assessment->wasRecentlyCreated || $assessment->wasChanged(['completed_at', 'scoring_version', 'profile_scores']))
            ) {
                if ($user = $assessment->user)
                    BadgeAwardingService::check($user, 'general');
            }
        });
    }
}
