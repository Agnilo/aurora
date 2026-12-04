<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\AdminAggregateStatisticsService;
use App\Services\AggregateStatisticsConsentService;
use App\Services\InteractionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\AuroraModuleTestCase;

class AdminAggregateStatisticsTest extends AuroraModuleTestCase
{
    public function test_small_groups_and_preconsent_records_are_excluded_and_revocation_removes_contribution(): void
    {
        $consent = app(AggregateStatisticsConsentService::class);
        $personal = app(InteractionService::class);
        $statistics = app(AdminAggregateStatisticsService::class);
        $users = User::factory()->count(5)->create();
        $nonConsenting = User::factory()->create();
        $now = CarbonImmutable::now(InteractionService::ZONE);
        $week = $now->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $oldWeek = $now->startOfWeek(CarbonImmutable::MONDAY)->subWeek()->toDateString();
        $bucket = intdiv($now->getTimestamp(), InteractionService::BUCKET_SECONDS) - 2;
        $bucketDate = CarbonImmutable::createFromTimestamp($bucket * InteractionService::BUCKET_SECONDS, InteractionService::ZONE)->toDateString();
        $olderBucketDate = CarbonImmutable::createFromTimestamp(($bucket - 1) * InteractionService::BUCKET_SECONDS, InteractionService::ZONE)->toDateString();
        foreach ($users as $user) {
            $personal->setEnabled($user, true);
            $consent->setEnabled($user, true);
            // Make the consent timestamp deterministic without manipulating the global clock.
            DB::table('aggregate_statistics_consents')->where('user_id', $user->id)->update([
                'consented_at' => now()->subHours(3),
                'first_bucket' => $bucket,
            ]);
            DB::table('weekly_reflections')->insert([
                ['user_id' => $user->id, 'week_start' => $oldWeek, 'factors' => '["community"]', 'created_at' => now()->subDays(2), 'updated_at' => now()],
                ['user_id' => $user->id, 'week_start' => $week, 'factors' => '["progress"]', 'created_at' => now(), 'updated_at' => now()],
            ]);
            DB::table('interaction_buckets')->insert([
                ['user_id' => $user->id, 'section' => 'goals', 'activity_date' => $bucketDate, 'bucket' => $bucket],
                ['user_id' => $user->id, 'section' => 'community', 'activity_date' => $olderBucketDate, 'bucket' => $bucket - 1],
            ]);
        }
        $personal->setEnabled($nonConsenting, true);
        DB::table('weekly_reflections')->insert(['user_id' => $nonConsenting->id, 'week_start' => $week, 'factors' => '["progress"]', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('interaction_buckets')->insert(['user_id' => $nonConsenting->id, 'section' => 'goals', 'activity_date' => $bucketDate, 'bucket' => $bucket]);
        $this->assertSame(['reflections' => ['progress' => 5], 'interactions' => ['goals' => 5]], $statistics->overview());

        $revoked = $users->firstOrFail();
        $consent->setEnabled($revoked, false);
        $this->assertSame(['reflections' => [], 'interactions' => []], $statistics->overview());
        $this->assertTrue($personal->enabled($revoked));
        $this->assertDatabaseHas('weekly_reflections', ['user_id' => $revoked->id, 'week_start' => $week]);
        $consent->setEnabled($revoked, true);
        $this->assertSame(['reflections' => [], 'interactions' => []], $statistics->overview());
    }

    public function test_consent_is_optional_and_cannot_be_set_for_another_account(): void
    {
        $other = $this->onboardedUser();
        $consent = app(AggregateStatisticsConsentService::class);
        $url = route('profile.aggregate-statistics.save', ['locale' => 'lt']);
        $this->assertFalse($consent->enabled($this->owner));
        $this->post($url, ['aggregate_enabled' => '1', 'user_id' => $other->id])->assertRedirect(route('profile.privacy', ['locale' => 'lt']));
        $this->assertTrue($consent->enabled($this->owner));
        $this->assertFalse($consent->enabled($other));
        $this->assertFalse(app(InteractionService::class)->enabled($this->owner));
        $this->post($url, ['aggregate_enabled' => '0'])->assertRedirect(route('profile.privacy', ['locale' => 'lt']));
        $this->assertFalse($consent->enabled($this->owner));
    }
}
