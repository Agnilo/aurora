<?php

namespace App\Services\Preferences;

use App\Models\User;
use App\Services\InteractionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WeeklyReflectionService
{
    public const FACTORS = ['progress', 'routine', 'freedom', 'focus', 'meaning', 'satisfaction', 'community', 'xp', 'badges', 'mascot', 'unsure', 'none'];
    private const GAME_FACTORS = ['xp', 'badges', 'mascot'];

    public function __construct(private readonly InteractionService $interactions, private readonly MotivationProfileService $profiles)
    {
    }

    public function week(mixed $value): CarbonImmutable
    {
        $today = CarbonImmutable::today(InteractionService::ZONE);
        if (
            is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) === 1
            && (int) $parts[1] >= 1900 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            $candidate = CarbonImmutable::parse($value, InteractionService::ZONE);
            if ($candidate->lte($today)) {
                return $candidate->startOfWeek(CarbonImmutable::MONDAY);
            }
        }
        return $today->startOfWeek(CarbonImmutable::MONDAY);
    }

    /** @return array<string, mixed> */
    public function pageData(User $user, mixed $requested): array
    {
        $start = $this->week($requested);
        $end = $start->addDays(6);
        $today = CarbonImmutable::today(InteractionService::ZONE);
        $enabled = $this->interactions->enabled($user);
        $coverageStart = $today->subDays(InteractionService::RETENTION_DAYS - 1);
        $outsideRetention = $end->lt($coverageStart);
        $partialRetention = !$outsideRetention && $start->lt($coverageStart);
        $counts = $enabled ? $this->interactions->counts($user, $start, $end) : [];
        arsort($counts, SORT_NUMERIC);
        $max = max([1, ...array_values($counts)]);
        $sections = [];
        foreach ($counts as $section => $count) {
            $sections[] = ['key' => $section, 'count' => $count, 'relative' => $count / $max * 100];
        }
        $stored = DB::table('weekly_reflections')->where('user_id', $user->id)
            ->where('week_start', $start->toDateString())->value('factors');
        $decoded = is_string($stored) ? json_decode($stored, true) : null;
        $selected = [];
        if (is_array($decoded)) {
            foreach (self::FACTORS as $factor) {
                if (in_array($factor, $decoded, true)) {
                    $selected[] = $factor;
                }
            }
        }
        $options = self::FACTORS;
        if ($this->profiles->gamificationLevel($user) === 'hidden') {
            $options = array_values(array_filter($options, static fn(string $factor): bool =>
                !in_array($factor, self::GAME_FACTORS, true) || in_array($factor, $selected, true)));
        }
        $previous = $start->subWeek();
        $next = $start->addWeek();
        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'previous' => $previous->year >= 1900 ? $previous->toDateString() : null,
            'next' => $next->lte($today) ? $next->toDateString() : null,
            'current' => $end->gte($today),
            'enabled' => $enabled,
            'outsideRetention' => $outsideRetention,
            'partialRetention' => $partialRetention,
            'sections' => $sections,
            'selected' => $selected,
            'options' => $options,
            'saved' => is_string($stored),
        ];
    }

    /** @param list<string> $factors */
    public function save(User $user, string $week, array $factors): void
    {
        $this->assertWeek($week);
        if (
            $factors === [] || array_diff($factors, self::FACTORS) !== []
            || count(array_unique($factors)) !== count($factors)
            || (count($factors) > 1 && (in_array('none', $factors, true) || in_array('unsure', $factors, true)))
        ) {
            throw ValidationException::withMessages(['factors' => t('progress.weekly_invalid_factors')]);
        }
        DB::table('weekly_reflections')->upsert([
            [
                'user_id' => $user->id,
                'week_start' => $week,
                'factors' => json_encode($factors, JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ], ['user_id', 'week_start'], ['factors', 'updated_at']);
    }

    public function delete(User $user, string $week): void
    {
        $this->assertWeek($week);
        DB::table('weekly_reflections')->where('user_id', $user->id)->where('week_start', $week)->delete();
    }

    private function assertWeek(string $week): void
    {
        if ($this->week($week)->toDateString() !== $week) {
            throw ValidationException::withMessages(['week' => t('progress.weekly_invalid_week')]);
        }
    }
}
