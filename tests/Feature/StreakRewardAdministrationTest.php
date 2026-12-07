<?php

namespace Tests\Feature;

use App\Models\{Bonus, BonusContext};
use App\Services\{CoinRewardService, GamificationService};
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

final class StreakRewardAdministrationTest extends AuroraModuleTestCase
{
    private const BASE = '/lt/admin/gamification/streak-rewards';
    private BonusContext $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $this->context = BonusContext::firstOrCreate(['key' => 'streak'], ['label' => 'streak', 'active' => true]);
    }

    private function createRule(int $day = 11): Bonus
    {
        $this->post(self::BASE, ['streak_days' => $day, 'xp' => 25, 'coins' => 8, 'active' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.streak-rewards.index', ['locale' => 'lt']));
        return Bonus::where('key', 'streak_' . $day)->firstOrFail();
    }

    public function test_create_and_edit_share_xp_and_coin_form_without_rewriting_awards(): void
    {
        $this->get(self::BASE)->assertOk();
        $this->get(self::BASE . '/create')->assertOk();
        $activities = CoinRewardService::settings();
        $rule = $this->createRule();
        $this->assertEquals($this->context->id, $rule->bonus_context_id);
        $this->assertEquals(25, $rule->value);
        $this->assertSame(8, CoinRewardService::streakCoins(11));
        GamificationService::applyStreakBonus($this->owner, 11);
        $this->get(self::BASE . '/' . $rule->id . '/edit')->assertOk()->assertViewHas('coins', 8);
        $this->put(self::BASE . '/' . $rule->id, ['xp' => 40, 'coins' => 12, 'active' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.streak-rewards.index', ['locale' => 'lt']));
        $this->assertEquals(40, $rule->fresh()->value);
        $this->assertSame(12, CoinRewardService::streakCoins(11));
        $this->assertEquals($activities, CoinRewardService::settings());
        GamificationService::applyStreakBonus($this->owner, 11);
        $this->assertDatabaseHas('user_coin_awards', ['user_id' => $this->owner->id, 'award_type' => 'streak', 'awardable_id' => $rule->id, 'coins' => 8]);
        $this->assertEquals(25, $this->owner->pointsLog()->sum('amount'));
        $other = $this->onboardedUser();
        GamificationService::applyStreakBonus($other, 11);
        $this->assertDatabaseHas('user_coin_awards', ['user_id' => $other->id, 'award_type' => 'streak', 'awardable_id' => $rule->id, 'coins' => 12]);
        $this->assertEquals(40, $other->pointsLog()->sum('amount'));
    }

    public function test_duplicate_and_invalid_values_cannot_change_existing_rule(): void
    {
        $rule = $this->createRule();
        $url = self::BASE . '/' . $rule->id;
        $this->postJson(self::BASE, ['streak_days' => 11, 'xp' => 99, 'coins' => 99, 'active' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('streak_days');
        $this->putJson($url, ['streak_days' => 12, 'xp' => 99, 'coins' => 99, 'active' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('streak_days');
        $this->putJson($url, ['xp' => -1, 'coins' => -1, 'active' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['xp', 'coins']);
        $this->assertEquals(25, $rule->fresh()->value);
        $this->assertSame(8, CoinRewardService::streakCoins(11));
        $this->assertDatabaseMissing('coin_reward_settings', ['key' => 'streak_12']);
        $this->assertSame(1, Bonus::where('key', 'streak_11')->count());
        $this->put($url, ['xp' => 0, 'coins' => 0, 'active' => 0])->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.streak-rewards.index', ['locale' => 'lt']));
        $this->assertFalse($rule->fresh()->active);
        $this->assertSame(0, CoinRewardService::streakCoins(11));
    }

    public function test_other_bonus_context_and_non_admin_are_rejected(): void
    {
        $rule = $this->createRule();
        $context = BonusContext::firstOrCreate(['key' => 'task_multiplication'], ['label' => 'tasks', 'active' => true]);
        $otherRule = Bonus::create(['key' => 'test_manual_rule', 'label' => 'test', 'type' => 'flat', 'value' => 5, 'active' => true, 'bonus_context_id' => $context->id]);
        $this->get(self::BASE . '/' . $otherRule->id . '/edit')->assertNotFound();
        $this->putJson(self::BASE . '/' . $otherRule->id, ['xp' => 0, 'coins' => 0, 'active' => 0])->assertNotFound();
        $this->actingAs($this->onboardedUser());
        $this->get(self::BASE)->assertForbidden();
        $this->postJson(self::BASE, ['streak_days' => 12, 'xp' => 5, 'coins' => 5, 'active' => 1])->assertForbidden();
        $this->putJson(self::BASE . '/' . $rule->id, ['xp' => 0, 'coins' => 0, 'active' => 0])->assertForbidden();
        $this->assertEquals(25, $rule->fresh()->value);
        $this->assertSame(8, CoinRewardService::streakCoins(11));
    }
}
