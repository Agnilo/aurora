<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AggregateStatisticsConsentService
{
    public function enabled(User $user): bool
    {
        return DB::table('aggregate_statistics_consents')->where('user_id', $user->id)->exists();
    }

    public function setEnabled(User $user, bool $enabled): void
    {
        DB::transaction(function () use ($user, $enabled): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (!$enabled) {
                DB::table('aggregate_statistics_consents')->where('user_id', $user->id)->delete();
                return;
            }
            $timestamp = CarbonImmutable::now(InteractionService::ZONE)->getTimestamp();
            DB::table('aggregate_statistics_consents')->insertOrIgnore([
                'user_id' => $user->id,
                'consented_at' => now(),
                // Exclude the current partially elapsed interval, including pre-consent visits.
                'first_bucket' => intdiv($timestamp, InteractionService::BUCKET_SECONDS) + 1,
            ]);
        }, 3);
    }
}
