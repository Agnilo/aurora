<?php

namespace Tests\Feature;

use App\Services\CoinRewardService;
use Database\Seeders\RewardExplanationSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

final class RewardAdministrationTest extends AuroraModuleTestCase
{
    private const BASE = '/lt/admin/gamification/coin-rewards';

    public function test_activity_coin_page_updates_only_activity_rewards(): void
    {
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        DB::table('coin_reward_settings')->updateOrInsert(['key' => 'streak_11'], ['coins' => 8, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('coin_reward_settings')->updateOrInsert(['key' => 'task_completed'], ['coins' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->get(self::BASE)->assertOk()->assertViewHas('types', CoinRewardService::ACTIVITY_TYPES)
            ->assertDontSee('streak_11/edit', false);
        $this->get(self::BASE . '/task_completed/edit')->assertOk();
        $this->put(self::BASE . '/task_completed', ['coins' => 9])->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.coin-rewards.edit', ['locale' => 'lt']));
        $this->assertSame(9, CoinRewardService::settings()['task_completed']);
        $this->assertSame(8, CoinRewardService::streakCoins(11));
        $this->putJson(self::BASE . '/task_completed', ['coins' => -1])->assertUnprocessable()->assertJsonValidationErrors('coins');
        $this->assertSame(9, CoinRewardService::settings()['task_completed']);
    }

    public function test_old_streak_coin_routes_are_not_available_and_activity_requires_admin(): void
    {
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        DB::table('coin_reward_settings')->updateOrInsert(['key' => 'streak_11'], ['coins' => 8, 'created_at' => now(), 'updated_at' => now()]);
        $this->get(self::BASE . '/streak_11/edit')->assertNotFound();
        $this->putJson(self::BASE . '/streak_11', ['coins' => 99])->assertNotFound();
        $this->actingAs($this->onboardedUser());
        $this->get(self::BASE . '/task_completed/edit')->assertForbidden();
        $this->putJson(self::BASE . '/task_completed', ['coins' => 9])->assertForbidden();
        $this->assertSame(8, CoinRewardService::streakCoins(11));
    }

    public function test_translations_render_independent_reward_amounts(): void
    {
        $this->seed(RewardExplanationSeeder::class);
        foreach (['lt', 'en'] as $locale) {
            app()->setLocale($locale);
            $message = t('progress.reward_rules_next_streak', ['days' => 7, 'xp' => 15, 'amount' => 5]);
            $this->assertStringContainsString('15 XP', $message);
            $this->assertStringContainsString($locale === 'lt' ? '5 monetų' : '5 coins', $message);
            $this->assertStringNotContainsString(':xp', $message);
        }
        $this->assertDatabaseHas('translations', ['group' => 'progress', 'key' => 'reward_rules_streak', 'language_code' => 'lt']);
    }
}
