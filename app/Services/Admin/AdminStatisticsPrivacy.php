<?php

namespace App\Services\Admin;

/**
 * Redacts dashboard output before it reaches the view. This is a disclosure
 * control, not a guarantee of anonymity or a substitute for access control.
 *
 * @phpstan-type RawStats array{users:int,activeUsers:int,assessedUsers:int,optedInUsers:int,profiles:array<string,int>,assessmentTotal:int,repeatUsers:int}
 * @phpstan-type RawPreferences array{users:int,gamification:array<string,int>,xp:array<string,int>,allCategories:int,customCategories:int,categories:list<array{name:string,count:int}>}
 * @phpstan-type SafeStats array{users:int,activeUsers:?int,assessedUsers:?int,optedInUsers:?int,profiles:array<string,int>,assessmentTotal:?int,repeatUsers:?int}
 * @phpstan-type SafePreferences array{users:?int,gamification:array<string,int>,xp:array<string,int>,allCategories:?int,customCategories:?int,categories:list<array{name:string,count:int}>}
 */
final class AdminStatisticsPrivacy
{
    public const MIN_CONTRIBUTORS = 5;

    public function count(int $count, int $population): ?int
    {
        return $count >= self::MIN_CONTRIBUTORS && $population - $count >= self::MIN_CONTRIBUTORS
            ? $count : null;
    }

    private function cohortCount(int $count, int $population): ?int
    {
        // Completed-onboarding/assessment cohort sizes may equal the entire
        // population. This is eligibility metadata, not a preference result.
        if ($count === $population && $count >= self::MIN_CONTRIBUTORS) {
            return $count;
        }
        return $this->count($count, $population);
    }

    /**
     * Suppress a whole distribution rather than reveal a hidden cell by
     * subtraction from the total. Empty categories may be shown only when
     * the remaining counts are safe and the population is large enough.
     *
     * @param array<array-key,int> $counts
     */
    public function distributionVisible(array $counts, int $population): bool
    {
        if ($population < 2 * self::MIN_CONTRIBUTORS || $counts === []) {
            return false;
        }
        foreach ($counts as $count) {
            if ($count !== 0 && $this->count($count, $population) === null) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param RawStats $raw
     * @return SafeStats
     */
    public function statistics(array $raw): array
    {
        $users = $raw['users'];
        $assessed = $this->cohortCount($raw['assessedUsers'], $users);
        $repeat = $assessed === null ? null : $this->count($raw['repeatUsers'], $assessed);
        return [
            'users' => $users,
            'activeUsers' => $this->count($raw['activeUsers'], $users),
            'assessedUsers' => $assessed,
            'optedInUsers' => $this->count($raw['optedInUsers'], $users),
            'profiles' => $assessed !== null && $this->distributionVisible($raw['profiles'], $assessed) ? $raw['profiles'] : [],
            'assessmentTotal' => $repeat !== null ? $raw['assessmentTotal'] : null,
            'repeatUsers' => $repeat,
        ];
    }

    /**
     * @param RawPreferences $raw
     * @return SafePreferences
     */
    public function personalization(array $raw, int $population): array
    {
        $users = $this->cohortCount($raw['users'], $population);
        $game = $users !== null && $this->distributionVisible($raw['gamification'], $users);
        $xp = $users !== null && $this->distributionVisible($raw['xp'], $users);
        // Category selections are meaningful within the custom-selection cohort.
        $custom = $raw['customCategories'];
        $categories = $users !== null
            && $this->count($raw['allCategories'], $users) !== null
            && $this->count($custom, $users) !== null
            && $this->distributionVisible(array_column($raw['categories'], 'count'), $custom);
        return [
            'users' => $game || $xp || $categories ? $users : null,
            'gamification' => $game ? $raw['gamification'] : [],
            'xp' => $xp ? $raw['xp'] : [],
            'allCategories' => $categories ? $raw['allCategories'] : null,
            'customCategories' => $categories ? $custom : null,
            'categories' => $categories ? $raw['categories'] : [],
        ];
    }
}
