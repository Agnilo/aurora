<?php

namespace Tests\Feature;

use App\Services\CoinRewardService;
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

class CoinRewardAdminTest extends AuroraModuleTestCase
{
    private const BASE = '/lt/admin/gamification/coin-rewards';

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    public function test_admin_can_edit_one_coin_reward_without_changing_other_rewards(): void
    {
        $before = CoinRewardService::settings();
        $this->get(self::BASE)->assertOk();
        $this->get(self::BASE . '/task_completed/edit')->assertOk();
        $this->put(self::BASE . '/task_completed', ['coins' => 17])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.coin-rewards.edit', ['locale' => 'lt']));
        $before['task_completed'] = 17;
        $this->assertEquals($before, CoinRewardService::settings());
    }

    public function test_invalid_reward_and_unknown_activity_leave_settings_unchanged(): void
    {
        $before = CoinRewardService::settings();
        foreach ([-1, 10001, 1.5] as $coins) {
            $this->putJson(self::BASE . '/task_completed', ['coins' => $coins])
                ->assertUnprocessable()->assertJsonValidationErrors('coins');
        }
        $this->get(self::BASE . '/unknown/edit')->assertNotFound();
        $this->putJson(self::BASE . '/unknown', ['coins' => 9])->assertNotFound();
        $this->assertEquals($before, CoinRewardService::settings());
    }

    public function test_regular_user_cannot_edit_or_update_coin_reward(): void
    {
        $before = CoinRewardService::settings();
        $this->actingAs($this->onboardedUser());
        $this->get(self::BASE . '/task_completed/edit')->assertForbidden();
        $this->putJson(self::BASE . '/task_completed', ['coins' => 99])->assertForbidden();
        $this->assertEquals($before, CoinRewardService::settings());
    }
}
