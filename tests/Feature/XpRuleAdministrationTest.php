<?php

namespace Tests\Feature;

use App\Models\{Bonus, BonusContext, XpRule};
use Spatie\Permission\Models\Role;
use Tests\Support\AuroraModuleTestCase;

final class XpRuleAdministrationTest extends AuroraModuleTestCase
{
    private const BASE = '/lt/admin/gamification/xp-rules';

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    }

    private function bonus(string $context, string $key, float $value, string $type = 'multiplier'): Bonus
    {
        $record = BonusContext::firstOrCreate(['key' => $context], ['label' => $context, 'active' => true]);
        return Bonus::create(['key' => $key, 'label' => $key, 'bonus_context_id' => $record->id, 'type' => $type, 'value' => $value, 'active' => true]);
    }

    public function test_index_groups_only_activity_xp_and_editable_premiums(): void
    {
        XpRule::create(['key' => 'task_difficulty_low', 'label' => 'Low', 'xp' => 5, 'active' => true]);
        $legacy = XpRule::create(['key' => 'task_complete', 'label' => 'Obsolete', 'xp' => 10, 'active' => true]);
        $stage = $this->bonus('milestone_multiplication', 'test_stage', 1.2);
        $manual = $this->bonus('task_multiplication', 'test_high_priority', 2);
        $streak = $this->bonus('streak', 'test_streak', 5, 'flat');
        $response = $this->get(self::BASE)->assertOk()->assertSee('+20 %')->assertSee('×2');
        $response->assertViewHas('rules', fn($rules) => $rules->pluck('key')->all() === ['task_difficulty_low']);
        $response->assertViewHas('premiums', fn($rules) => array_values($rules->modelKeys()) === [$stage->id]);
        $response->assertViewHas('manualBonuses', fn($rules) => array_values($rules->modelKeys()) === [$manual->id]);
        $this->get(self::BASE . '/' . $legacy->id . '/edit')->assertNotFound();
        $this->get(self::BASE . '/bonus/' . $streak->id . '/edit')->assertNotFound();
        $this->putJson(self::BASE . '/bonus/' . $streak->id, ['value' => 99, 'active' => 1])->assertNotFound();
    }

    public function test_percentage_edit_preserves_identity_and_manual_multiplier_units(): void
    {
        $stage = $this->bonus('milestone_multiplication', 'test_stage', 1.2);
        $manual = $this->bonus('task_multiplication', 'test_high_priority', 2);
        $this->get(self::BASE . '/bonus/' . $stage->id . '/edit')->assertOk()->assertViewHas('percentage', true);
        $this->put(self::BASE . '/bonus/' . $stage->id, ['value' => 25, 'active' => 1])->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.xp-rules.index', ['locale' => 'lt']));
        $this->assertEquals(1.25, $stage->fresh()->value);
        $this->assertSame('test_stage', $stage->fresh()->key);
        $this->put(self::BASE . '/bonus/' . $manual->id, ['value' => 1.75, 'active' => 0])->assertSessionHasNoErrors()->assertRedirect(route('admin.gamification.xp-rules.index', ['locale' => 'lt']));
        $this->assertEquals(1.75, $manual->fresh()->value);
        $this->assertFalse($manual->fresh()->active);
        $this->assertTrue($stage->fresh()->active);
    }

    public function test_non_admin_and_invalid_value_cannot_change_premium(): void
    {
        $stage = $this->bonus('goal_multiplication', 'test_goal', 1.3);
        $url = self::BASE . '/bonus/' . $stage->id;
        $this->putJson($url, ['value' => -101, 'active' => 1])->assertUnprocessable()->assertJsonValidationErrors('value');
        $this->actingAs($this->onboardedUser());
        $this->get($url . '/edit')->assertForbidden();
        $this->putJson($url, ['value' => 50, 'active' => 1])->assertForbidden();
        $this->assertEquals(1.3, $stage->fresh()->value);
    }
}
