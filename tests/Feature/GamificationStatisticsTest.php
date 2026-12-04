<?php

namespace Tests\Feature;

use App\Models\MascotItem;
use App\Models\UserCoinAward;
use App\Models\UserMascotItem;
use App\Services\Admin\GamificationStatisticsService;
use Tests\Support\AuroraModuleTestCase;

class GamificationStatisticsTest extends AuroraModuleTestCase
{
    public function test_recorded_coin_awards_and_paid_purchases_are_counted_separately(): void
    {
        $service = app(GamificationStatisticsService::class);
        $before = $service->overview();
        $paid = MascotItem::create(['slot' => 'outfit', 'key' => 'stats_paid', 'translation_key' => 'test.stats_paid', 'layers' => [], 'price' => 999]);
        $free = MascotItem::create(['slot' => 'outfit', 'key' => 'stats_free', 'translation_key' => 'test.stats_free', 'layers' => [], 'price' => 0]);
        UserCoinAward::create(['user_id' => $this->owner->id, 'award_type' => 'stats_test', 'awardable_id' => 1, 'coins' => 80, 'awarded_at' => now()]);
        UserCoinAward::create(['user_id' => $this->owner->id, 'award_type' => 'stats_test', 'awardable_id' => 2, 'coins' => 15, 'awarded_at' => now()->subDays(40)]);
        UserMascotItem::create(['user_id' => $this->owner->id, 'mascot_item_id' => $paid->id, 'price_paid' => 25]);
        UserMascotItem::create(['user_id' => $this->owner->id, 'mascot_item_id' => $free->id, 'price_paid' => 0]);
        $after = $service->overview();
        $this->assertSame($before['coinsAwarded'] + 95, $after['coinsAwarded']);
        $this->assertSame($before['coinsAwardedRecent'] + 80, $after['coinsAwardedRecent']);
        $this->assertSame($before['coinsSpent'] + 25, $after['coinsSpent']);
        $this->assertSame($before['coinsSpentRecent'] + 25, $after['coinsSpentRecent']);
        $this->assertSame($before['purchaseCount'] + 1, $after['purchaseCount']);
        $this->assertSame($before['purchaseCountRecent'] + 1, $after['purchaseCountRecent']);
        $this->assertSame($before['coinsBalance'], $after['coinsBalance']);
        $purchase = $after['topPurchases']->firstWhere('id', $paid->id);
        $this->assertNotNull($purchase);
        $this->assertSame('outfit', $purchase->slot);
        $this->assertSame(25, (int) $purchase->spent);
        $this->assertSame($after['coinsSpent'], $service->coins()['coinsSpent']);
        $this->assertSame($after['purchaseCount'], $service->mascot()['purchaseCount']);
        $this->assertSame(1, $paid->paidPurchases()->count());
        $this->assertEquals(25, $paid->paidPurchases()->sum('price_paid'));
        $this->assertSame(0, $free->paidPurchases()->count());
    }
}
