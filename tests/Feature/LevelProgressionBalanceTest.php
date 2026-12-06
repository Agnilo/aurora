<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LevelsService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LevelBalanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class LevelProgressionBalanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_curve_is_non_decreasing_and_uses_configured_thresholds(): void
    {
        $previous = 0;
        $total = 0;
        for ($level = 1; $level <= 34; $level++) {
            $cost = LevelsService::xpForNextLevel($level);
            $this->assertNotNull($cost);
            $this->assertGreaterThanOrEqual($previous, $cost);
            $total += $cost;
            $previous = $cost;
        }
        $this->assertSame(40350, $total);
        $this->assertNull(LevelsService::xpForNextLevel(35));
        $this->assertSame(84, LevelsService::xpForNextLevel(1));
        $this->assertSame(525, LevelsService::xpForNextLevel(14));
        $this->assertSame(540, LevelsService::xpForNextLevel(15));
    }

    public function test_new_user_and_level_boundaries_use_balanced_catalog(): void
    {
        $user = User::factory()->create();
        $game = $user->gameDetails()->firstOrFail();
        $this->assertEquals(84, $game->xp_next);
        foreach ([[83, 1, 84], [84, 2, 182], [3750, 15, 4290], [7349, 19, 7350], [7350, 20, 8250], [36100, 34, 40350], [50000, 34, 40350]] as [$xp, $level, $next]) {
            LevelsService::syncTotalXp($game, $xp);
            $this->assertEquals($level, $game->fresh()->level);
            $this->assertEquals($next, $game->fresh()->xp_next);
        }
        $coins = $game->fresh()->coins;
        $this->assertEquals(640, $coins);
        LevelsService::syncTotalXp($game, 0);
        LevelsService::syncTotalXp($game, 50000);
        $this->assertEquals(34, $game->fresh()->level);
        $this->assertEquals($coins, $game->fresh()->coins);
    }

    private function restoreOldCatalog(): void
    {
        DB::table('levels')->where('level_from', '>=', 20)->delete();
        foreach ([[1, 450, 0], [5, 1200, 10], [10, 2100, 50], [15, 3200, 200]] as [$from, $xp, $coins]) {
            DB::table('levels')->where('level_from', $from)->update(['xp_required' => $xp, 'reward_coins' => $coins]);
        }
        DB::table('translations')->where('group', 'gamification')->whereIn('key', ['level.20_24', 'level.25', 'level.30'])->delete();
    }

    public function test_existing_database_upgrade_preserves_earned_rewards_and_is_idempotent(): void
    {
        $this->restoreOldCatalog();
        $user = User::factory()->create();
        $game = $user->gameDetails()->firstOrFail();
        LevelsService::syncTotalXp($game, 7000);
        $before = $game->fresh();
        $awards = DB::table('user_coin_awards')->where('user_id', $user->id)->orderBy('id')->get()->toArray();
        $this->seed(LevelBalanceSeeder::class);
        $after = $game->fresh();
        $this->assertEquals($before->xp, $after->xp);
        $this->assertEquals($before->coins, $after->coins);
        $this->assertEquals($before->level, $after->level);
        $this->assertEquals($before->max_level, $after->max_level);
        $this->assertEquals(7350, $after->xp_next);
        $this->assertEquals($awards, DB::table('user_coin_awards')->where('user_id', $user->id)->orderBy('id')->get()->toArray());
        $this->assertDatabaseCount('levels', 7);
        $this->assertSame(6, DB::table('translations')->where('group', 'gamification')->whereIn('key', ['level.20_24', 'level.25', 'level.30'])->count());
        $this->seed(LevelBalanceSeeder::class);
        $this->assertEquals($after->getAttributes(), $game->fresh()->getAttributes());
    }

    public function test_modified_admin_configuration_is_not_overwritten(): void
    {
        $this->restoreOldCatalog();
        DB::table('levels')->where('level_from', 1)->update(['xp_required' => 500]);
        try {
            $this->seed(LevelBalanceSeeder::class);
            $this->fail('Expected custom configuration to be rejected.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('No data changed', $error->getMessage());
        }
        $this->assertDatabaseCount('levels', 4);
        $this->assertDatabaseHas('levels', ['level_from' => 1, 'xp_required' => 500]);
    }
}
