<?php

namespace App\Services\Preferences;

use App\Models\Preferences\UserAssessment;
use App\Models\User;

final class MotivationOverviewService
{
    public function __construct(private readonly MotivationProfileService $profiles)
    {
    }

    /** @return array<string, mixed> */
    public function pageData(User $user, mixed $requestedComparison = null): array
    {
        $active = $this->profiles->active($user);
        $scores = $active === null ? [] : $this->validScores($active);
        $history = $user->assessments()->whereNotNull('completed_at')
            ->whereNotNull('scoring_version')->whereNotNull('profile_scores')
            ->orderByDesc('completed_at')->orderByDesc('id')->limit(20)->get();
        $comparisons = [];
        if ($active !== null && $scores !== []) {
            foreach ($history as $record) {
                if (
                    $record->id !== $active->id
                    && $record->scoring_version === $active->scoring_version
                    && $record->questionnaire_version === $active->questionnaire_version
                    && $this->validScores($record) !== []
                ) {
                    $comparisons[] = $record;
                }
            }
        }
        $comparison = null;
        if ($requestedComparison === null) {
            $comparison = $comparisons[0] ?? null;
        } elseif (is_int($requestedComparison) || is_string($requestedComparison)) {
            foreach ($comparisons as $record) {
                if ((string) $record->id === (string) $requestedComparison) {
                    $comparison = $record;
                    break;
                }
            }
        }
        $previousScores = $comparison === null ? [] : $this->validScores($comparison);
        $rows = [];
        $axes = [];
        $currentPoints = [];
        $previousPoints = [];
        $rings = [2 => [], 5 => [], 8 => [], 11 => [], 14 => []];
        $highest = $scores === [] ? null : max($scores);
        foreach (UserAssessment::PLAYER_TYPES as $i => $type) {
            $angle = -M_PI / 2 + $i * 2 * M_PI / 6;
            $x = cos($angle);
            $y = sin($angle);
            $axes[] = ['x' => 120 + 86 * $x, 'y' => 120 + 86 * $y, 'lx' => 120 + 103 * $x, 'ly' => 120 + 103 * $y, 'number' => $i + 1];
            foreach (array_keys($rings) as $value) {
                $rings[$value][] = $this->point(120 + 86 * $value / 14 * $x, 120 + 86 * $value / 14 * $y);
            }
            $score = $scores[$type] ?? null;
            $previous = $previousScores[$type] ?? null;
            if ($score !== null) {
                $currentPoints[] = $this->point(120 + 86 * $score / 14 * $x, 120 + 86 * $score / 14 * $y);
            }
            if ($previous !== null) {
                $previousPoints[] = $this->point(120 + 86 * $previous / 14 * $x, 120 + 86 * $previous / 14 * $y);
            }
            $rows[] = [
                'type' => $type,
                'number' => $i + 1,
                'score' => $score,
                'previous' => $previous,
                'delta' => $score !== null && $previous !== null ? $score - $previous : null,
                'dominant' => $score !== null && $score === $highest
            ];
        }
        $chart = [
            'axes' => $axes,
            'rings' => array_map(static fn(array $points): string => implode(' ', $points), $rings),
            'current' => implode(' ', $currentPoints),
            'previous' => implode(' ', $previousPoints)
        ];
        $layout = app(DashboardPersonalizationService::class)->forUser($user);
        return compact('active', 'scores', 'history', 'comparisons', 'comparison', 'rows', 'chart', 'layout');
    }

    /** @return array<string, int> */
    private function validScores(UserAssessment $assessment): array
    {
        // JSON storage can contain an old or incomplete result.
        $stored = $assessment->getAttribute('profile_scores');
        if (!is_array($stored) || count($stored) !== count(UserAssessment::PLAYER_TYPES)) {
            return [];
        }
        $scores = [];
        foreach (UserAssessment::PLAYER_TYPES as $type) {
            $score = $stored[$type] ?? null;
            if (!is_int($score) || $score < 2 || $score > 14) {
                return [];
            }
            $scores[$type] = $score;
        }
        return $scores;
    }

    private function point(float $x, float $y): string
    {
        return number_format($x, 2, '.', '') . ',' . number_format($y, 2, '.', '');
    }
}
