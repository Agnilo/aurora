<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Preferences\UserAssessment;
use App\Models\User;
use App\Services\Preferences\SurveyPreferencesService;

final class AdminPersonalizationStatisticsService
{
    public function __construct(private readonly SurveyPreferencesService $preferences)
    {
    }

    /** @return array{users:int, gamification:array<string,int>, xp:array<string,int>, allCategories:int, customCategories:int, categories:list<array{name:string,count:int}>} */
    public function overview(): array
    {
        $gamification = ['prominent' => 0, 'subtle' => 0, 'hidden' => 0];
        $xp = ['system' => 0, 'manual' => 0];
        $users = 0;
        $allCategories = 0;
        $customCategories = 0;
        $categories = Category::query()->orderBy('order')->orderBy('id')->get();
        $counts = [];
        foreach ($categories as $category) {
            $counts[$category->id] = 0;
        }

        // The same completed-onboarding criterion as EnsureOnboardingCompleted.
        User::query()->whereHas('assessments', static function ($query): void {
            $query->where('type', UserAssessment::TYPE_ONBOARDING)->whereNotNull('completed_at')
                ->where(static function ($eligible): void {
                    $eligible->whereNotNull('recommended_preferences')->orWhereNotNull('profile_scores');
                });
        })->with('preferences')->chunkById(200, function ($batch) use (&$users, &$gamification, &$xp, &$allCategories, &$customCategories, &$counts): void {
            $surveys = [];
            $records = UserAssessment::query()->whereIn('user_id', $batch->modelKeys())
                ->where('type', UserAssessment::TYPE_ONBOARDING)->whereNotNull('completed_at')
                ->whereNotNull('recommended_preferences')->orderBy('user_id')->orderByDesc('completed_at')->orderByDesc('id')->cursor();
            foreach ($records as $record) {
                if (!isset($surveys[$record->user_id]) && !empty($record->recommended_preferences)) {
                    $surveys[$record->user_id] = $record->effectiveSurveyPreferences();
                }
            }
            foreach ($batch as $user) {
                $resolved = $this->preferences->resolveWithSurvey($user, $surveys[$user->id] ?? []);
                $game = $resolved['gamification_level'] ?? null;
                $mode = $resolved['xp_mode'] ?? null;
                $ids = $resolved['priority_category_ids'] ?? null;
                if (!is_string($game) || !isset($gamification[$game]) || !is_string($mode) || !isset($xp[$mode]) || !is_array($ids)) {
                    throw new \LogicException('Invalid resolved dashboard preferences.');
                }
                $users++;
                $gamification[$game]++;
                $xp[$mode]++;
                if ($ids === []) {
                    $allCategories++;
                    continue;
                }
                $customCategories++;
                $selected = [];
                foreach ($ids as $id) {
                    if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                        $selected[(int) $id] = true;
                    }
                }
                foreach ($selected as $id => $unused) {
                    if (isset($counts[$id])) {
                        $counts[$id]++;
                    }
                }
            }
        });
        $rows = [];
        foreach ($categories as $category) {
            $rows[] = ['name' => $category->translatedName(), 'count' => $counts[$category->id]];
        }
        return [
            'users' => $users,
            'gamification' => $gamification,
            'xp' => $xp,
            'allCategories' => $allCategories,
            'customCategories' => $customCategories,
            'categories' => $rows
        ];
    }
}
