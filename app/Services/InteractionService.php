<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class InteractionService
{
    public const ZONE = 'Europe/Vilnius';
    public const RETENTION_DAYS = 90;
    public const BUCKET_SECONDS = 900;

    /** Map only named, first-party feature pages; never store the URL. */
    public const ROUTES = [
        'dashboard' => 'dashboard',
        'goals.index' => 'goals',
        'goals.show' => 'goals',
        'category.show' => 'goals',
        'plans.index' => 'plans',
        'calendar.index' => 'calendar',
        'focus.index' => 'focus',
        'progress.index' => 'progress',
        'mascot.edit' => 'mascot',
        'profile.badges' => 'badges',
        'leaderboard.index' => 'community',
    ];

    public function enabled(User $user): bool
    {
        return DB::table('interaction_preferences')->where('user_id', $user->id)->exists();
    }

    public function setEnabled(User $user, bool $enabled): void
    {
        DB::transaction(function () use ($user, $enabled): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($enabled) {
                DB::table('interaction_preferences')->insertOrIgnore(['user_id' => $user->id]);
            } else {
                DB::table('interaction_preferences')->where('user_id', $user->id)->delete();
                DB::table('interaction_buckets')->where('user_id', $user->id)->delete();
            }
        }, 3);
    }

    public function record(User $user, string $route): void
    {
        $section = self::ROUTES[$route] ?? null;
        if ($section === null || !$this->enabled($user)) {
            return;
        }
        $now = CarbonImmutable::now(self::ZONE);
        $day = $now->toDateString();
        $bucket = intdiv($now->getTimestamp(), self::BUCKET_SECONDS);
        DB::transaction(function () use ($user, $section, $day, $bucket): void {
            // Serialize preference changes and recording for this user.
            if (User::query()->whereKey($user->id)->lockForUpdate()->first() === null || !$this->enabled($user)) {
                return;
            }
            DB::table('interaction_buckets')->insertOrIgnore([
                'user_id' => $user->id,
                'section' => $section,
                'activity_date' => $day,
                'bucket' => $bucket,
            ]);
        }, 3);
    }

    /**
     * Counts distinct 15-minute activity windows, not page views or motivation.
     * Dates are inclusive; results are private to the supplied user.
     * @return array<string, int>
     */
    public function counts(User $user, CarbonImmutable $from, CarbonImmutable $through): array
    {
        if (!$this->enabled($user)) {
            return [];
        }
        $first = max($from->setTimezone(self::ZONE)->toDateString(), $this->retentionStart());
        $last = min($through->setTimezone(self::ZONE)->toDateString(), CarbonImmutable::today(self::ZONE)->toDateString());
        if ($first > $last) {
            return [];
        }
        $rows = DB::table('interaction_buckets')->where('user_id', $user->id)
            ->whereBetween('activity_date', [$first, $last])
            ->selectRaw('section, COUNT(*) AS total')->groupBy('section')->get();
        $counts = [];
        foreach ($rows as $row) {
            $section = $row->section;
            $total = $row->total;
            if (is_string($section) && in_array($section, self::ROUTES, true) && is_numeric($total)) {
                $counts[$section] = (int) $total;
            }
        }
        ksort($counts);
        return $counts;
    }

    public function prune(): int
    {
        return DB::table('interaction_buckets')->where('activity_date', '<', $this->retentionStart())->delete();
    }

    private function retentionStart(): string
    {
        return CarbonImmutable::today(self::ZONE)->subDays(self::RETENTION_DAYS - 1)->toDateString();
    }
}
