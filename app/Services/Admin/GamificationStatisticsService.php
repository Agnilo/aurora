<?php

namespace App\Services\Admin;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class GamificationStatisticsService
{
    /** @return array<string, mixed> */
    public function overview(): array
    {
        $since = now()->subDays(30);
        $awards = DB::table('user_coin_awards');
        $purchases = DB::table('user_mascot_items')->where('price_paid', '>', 0);
        $badges = DB::table('badge_user');
        $games = DB::table('user_game_details');

        return [
            'users' => User::count(),
            'badgeUsers' => (clone $badges)->distinct()->count('user_id'),
            'badgeAwards' => (clone $badges)->count(),
            'badgeAwardsRecent' => (clone $badges)->where('awarded_at', '>=', $since)->count(),
            'coinsAwarded' => $this->integer((clone $awards)->sum('coins')),
            'coinsSpent' => $this->integer((clone $purchases)->sum('price_paid')),
            'coinsBalance' => $this->integer((clone $games)->sum('coins')),
            'coinsAwardedRecent' => $this->integer((clone $awards)->where('awarded_at', '>=', $since)->sum('coins')),
            'coinsSpentRecent' => $this->integer((clone $purchases)->where('created_at', '>=', $since)->sum('price_paid')),
            'buyers' => (clone $purchases)->distinct()->count('user_id'),
            'purchaseCount' => (clone $purchases)->count(),
            'purchaseCountRecent' => (clone $purchases)->where('created_at', '>=', $since)->count(),
            'gameUsers' => (clone $games)->count(),
            'levels' => (clone $games)->select('level')->selectRaw('COUNT(*) AS total')
                ->groupBy('level')->orderBy('level')->get(),
            'topBadges' => Badge::query()->whereHas('users')->withCount('users')
                ->orderByDesc('users_count')->orderBy('id')->limit(6)->get(),
            'topPurchases' => (clone $purchases)->join('mascot_items', 'mascot_items.id', '=', 'user_mascot_items.mascot_item_id')
                ->select('mascot_items.id', 'mascot_items.translation_key', 'mascot_items.slot')
                ->selectRaw('COUNT(*) AS total, SUM(user_mascot_items.price_paid) AS spent')
                ->groupBy('mascot_items.id', 'mascot_items.translation_key', 'mascot_items.slot')
                ->orderByDesc('total')->orderBy('mascot_items.id')->limit(6)->get(),
        ];
    }

    private function integer(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw new \LogicException('Invalid gamification aggregate.');
        }
        return (int) $value;
    }
}
