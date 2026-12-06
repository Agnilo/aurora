<?php

namespace Tests\Feature;

use App\Models\{Bonus, BonusContext};
use App\Services\{GamificationService, PersonalProgressService};
use Illuminate\Support\Facades\DB;
use Tests\Support\AuroraModuleTestCase;

class RewardTransparencyTest extends AuroraModuleTestCase
{
    public function test_streak_preview_matches_awarding_and_skips_already_awarded_rules(): void
    {
        $ctx = BonusContext::firstOrCreate(['key' => 'streak'], ['label' => 'Streak', 'active' => true]);
        Bonus::where('bonus_context_id', $ctx->id)->update(['active' => false]);
        $create = fn(string $key, int $days, int $value, bool $active = true, string $type = 'flat') => Bonus::create([
            'key' => $key, 'label' => $key, 'bonus_context_id' => $ctx->id,
            'type' => $type, 'value' => $value, 'streak_days' => $days, 'active' => $active,
        ]);
        $create('test_streak_disabled', 2, 20, false);
        $create('test_streak_multiplier', 3, 2, true, 'multiplier');
        $first = $create('streak_999', 5, 11);
        $create('test_streak_duplicate', 5, 99);
        $create('test_streak_later', 9, 17);
        foreach ([5 => 3, 9 => 7] as $day => $coins) {
            DB::table('coin_reward_settings')->updateOrInsert(['key' => 'streak_' . $day], ['coins' => $coins, 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->assertSame(['day' => 5, 'coins' => 3, 'xp' => 11], GamificationService::nextStreakReward(1, $this->owner));
        GamificationService::applyStreakBonus($this->owner, 5);
        $this->assertDatabaseHas('user_coin_awards', ['user_id' => $this->owner->id, 'award_type' => 'streak', 'awardable_id' => $first->id, 'coins' => 3]);
        $this->assertSame(['day' => 9, 'coins' => 7, 'xp' => 17], GamificationService::nextStreakReward(0, $this->owner));
        $this->assertNull(GamificationService::nextStreakReward(9, $this->owner));
        $this->assertSame(['day' => 5, 'coins' => 3, 'xp' => 11], GamificationService::nextStreakReward(0, $this->onboardedUser()));
    }

    public function test_current_reward_rules_are_read_from_database_and_respect_visibility(): void
    {
        DB::table('coin_reward_settings')->where('key', 'task_completed')->update(['coins' => 23]);
        $this->preference(['gamification_level' => 'subtle', 'show_streak' => false]);
        $data = app(PersonalProgressService::class)->pageData($this->owner, 'week', null);
        $this->assertSame(23, $data['rewardRules']['task_completed']);
        $this->assertNull($data['nextStreakReward']);
        $this->get('/lt/progress')->assertOk()->assertSee('data-reward-rules', false)->assertDontSee('data-streak-reward-rules', false);

        $this->preference(['gamification_level' => 'hidden']);
        $data = app(PersonalProgressService::class)->pageData($this->owner, 'week', null);
        $this->assertSame([], $data['rewardRules']);
        $this->assertNull($data['nextStreakReward']);
        $this->get('/lt/progress')->assertOk()->assertDontSee('data-reward-rules', false);
    }
}
