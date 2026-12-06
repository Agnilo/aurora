<?php

namespace Tests\Feature;

use App\Models\{Bonus, BonusContext};
use App\Services\{CoinRewardService, GamificationService};
use Database\Seeders\CoinBalanceSeeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\AuroraModuleTestCase;

final class CoinEconomyBalanceTest extends AuroraModuleTestCase
{
    private function oldSettings(): void
    {
        foreach (['task_completed' => 2, 'habit_completed' => 1, 'milestone_completed' => 5, 'goal_completed' => 10] as $key => $coins) {
            DB::table('coin_reward_settings')->where('key', $key)->update(['coins' => $coins]);
        }
    }

    private function streak(int $day, int $xp): Bonus
    {
        $context = BonusContext::firstOrCreate(['key' => 'streak'], ['label' => 'Streak', 'active' => true]);
        return Bonus::create(['key' => 'streak_' . $day, 'label' => 'Streak', 'type' => 'flat', 'value' => $xp, 'streak_days' => $day, 'bonus_context_id' => $context->id, 'active' => true]);
    }

    public function test_upgrade_is_idempotent_and_preserves_earned_rewards(): void
    {
        $this->oldSettings();
        $rule = $this->streak(7, 15);
        CoinRewardService::awardOnce($this->owner, 'streak', $rule->id, 15);
        $this->owner->pointsLog()->create(['type' => 'streak', 'points' => 15, 'amount' => 15]);
        $this->owner->gameDetails()->update(['xp' => 15]);
        $this->streak(9, 17);
        $this->seed(CoinBalanceSeeder::class);
        $first = DB::table('coin_reward_settings')->orderBy('key')->get()->toArray();
        $this->seed(CoinBalanceSeeder::class);
        $this->assertEquals($first, DB::table('coin_reward_settings')->orderBy('key')->get()->toArray());
        $this->assertEquals(['task_completed' => 1, 'habit_completed' => 1, 'milestone_completed' => 3, 'goal_completed' => 5], CoinRewardService::settings());
        $this->assertSame(5, CoinRewardService::streakCoins(7));
        $this->assertSame(17, CoinRewardService::streakCoins(9));
        GamificationService::applyStreakBonus($this->owner, 7);
        $this->assertEquals(15, $this->owner->gameDetails()->value('coins'));
        $this->assertEquals(15, $this->owner->gameDetails()->value('xp'));
        $this->assertEquals(15, $this->owner->pointsLog()->sum('amount'));
        $this->assertDatabaseHas('user_coin_awards', ['awardable_id' => $rule->id, 'award_type' => 'streak', 'coins' => 15]);
    }

    public function test_new_streak_awards_independent_xp_and_coins_only_once(): void
    {
        $this->oldSettings();
        $rule = $this->streak(7, 15);
        $this->seed(CoinBalanceSeeder::class);
        $this->assertSame(['day' => 7, 'coins' => 5, 'xp' => 15], GamificationService::nextStreakReward(0, $this->owner));
        GamificationService::applyStreakBonus($this->owner, 7);
        GamificationService::applyStreakBonus($this->owner, 7);
        $this->assertDatabaseHas('user_coin_awards', ['awardable_id' => $rule->id, 'award_type' => 'streak', 'coins' => 5]);
        $this->assertEquals(5, $this->owner->gameDetails()->value('coins'));
        $this->assertEquals(15, $this->owner->pointsLog()->sum('amount'));
        $this->assertSame(1, $this->owner->pointsLog()->count());
        $this->assertNull(GamificationService::nextStreakReward(0, $this->owner));
    }

    public function test_unconfigured_streak_can_award_xp_without_coins(): void
    {
        $rule = $this->streak(11, 25);
        $this->assertSame(0, CoinRewardService::streakCoins(11));
        GamificationService::applyStreakBonus($this->owner, 11);
        GamificationService::applyStreakBonus($this->owner, 11);
        $this->assertEquals(0, $this->owner->gameDetails()->value('coins'));
        $this->assertEquals(25, $this->owner->pointsLog()->sum('amount'));
        $this->assertDatabaseHas('user_coin_awards', ['awardable_id' => $rule->id, 'award_type' => 'streak', 'coins' => 0]);
    }

    public function test_custom_activity_setting_prevents_partial_upgrade(): void
    {
        $this->oldSettings();
        DB::table('coin_reward_settings')->where('key', 'goal_completed')->update(['coins' => 99]);
        $before = DB::table('coin_reward_settings')->orderBy('key')->get()->toArray();
        try {
            $this->seed(CoinBalanceSeeder::class);
            $this->fail('Customized setting must be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('goal_completed', $exception->getMessage());
        }
        $this->assertEquals($before, DB::table('coin_reward_settings')->orderBy('key')->get()->toArray());
    }
}
