<?php

namespace App\Services\Admin;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class GamificationStatisticsService
{
    /** @return array<string, mixed> */
    public function levels(): array
    {
        $games = DB::table('user_game_details');
        return [
            'gameUsers' => (clone $games)->count(),
            'averageLevel' => $this->decimal((clone $games)->avg('level') ?? 0),
            'maxLevel' => $this->integer((clone $games)->max('level') ?? 0),
            'levels' => (clone $games)->select('level')->selectRaw('COUNT(*) AS total')
                ->groupBy('level')->orderBy('level')->get(),
        ];
    }

    /** @return array<string, mixed> */
    public function coins(): array
    {
        $since = now()->subDays(30);
        $awards = DB::table('user_coin_awards');
        $purchases = DB::table('user_mascot_items')->where('price_paid', '>', 0);
        return [
            'coinsAwarded' => $this->integer((clone $awards)->sum('coins')),
            'coinsSpent' => $this->integer((clone $purchases)->sum('price_paid')),
            'coinsBalance' => $this->integer(DB::table('user_game_details')->sum('coins')),
            'coinsAwardedRecent' => $this->integer((clone $awards)->where('awarded_at', '>=', $since)->sum('coins')),
            'coinsSpentRecent' => $this->integer((clone $purchases)->where('created_at', '>=', $since)->sum('price_paid')),
            'coinSources' => (clone $awards)->select('award_type as type')->selectRaw('SUM(coins) AS total, COUNT(*) AS entries')
                ->groupBy('award_type')->orderByDesc('total')->orderBy('award_type')->get(),
        ];
    }

    /** @return array<string, mixed> */
    public function badges(): array
    {
        $badges = DB::table('badge_user');
        return [
            'users' => User::count(),
            'badgeCatalogCount' => Badge::count(),
            'badgeUsers' => (clone $badges)->distinct()->count('user_id'),
            'badgeAwards' => (clone $badges)->count(),
            'badgeAwardsRecent' => (clone $badges)->where('awarded_at', '>=', now()->subDays(30))->count(),
            'topBadges' => Badge::query()->whereHas('users')->withCount('users')
                ->orderByDesc('users_count')->orderBy('id')->limit(6)->get(),
        ];
    }

    /** @return array<string, mixed> */
    public function mascot(): array
    {
        $purchases = DB::table('user_mascot_items')->where('price_paid', '>', 0);
        return [
            'users' => User::count(),
            'buyers' => (clone $purchases)->distinct()->count('user_id'),
            'coinsSpent' => $this->integer((clone $purchases)->sum('price_paid')),
            'purchaseCount' => (clone $purchases)->count(),
            'purchaseCountRecent' => (clone $purchases)->where('created_at', '>=', now()->subDays(30))->count(),
            'topPurchases' => (clone $purchases)->join('mascot_items', 'mascot_items.id', '=', 'user_mascot_items.mascot_item_id')
                ->select('mascot_items.id', 'mascot_items.translation_key', 'mascot_items.slot')
                ->selectRaw('COUNT(*) AS total, SUM(user_mascot_items.price_paid) AS spent')
                ->groupBy('mascot_items.id', 'mascot_items.translation_key', 'mascot_items.slot')
                ->orderByDesc('total')->orderBy('mascot_items.id')->limit(6)->get(),
        ];
    }

    /** @return array<string, mixed> */
    public function xp(): array
    {
        $points = DB::table('points_log');
        return [
            'xpTotal' => $this->integer((clone $points)->sum('amount')),
            'xpSources' => (clone $points)->select('type')->selectRaw('SUM(COALESCE(amount, 0)) AS total, COUNT(*) AS entries')
                ->groupBy('type')->orderByDesc('total')->orderBy('type')->get(),
        ];
    }

    /** @return array<string, mixed> */
    public function bonuses(): array
    {
        $streaks = DB::table('points_log')->where('type', 'streak');
        return [
            'streakCount' => (clone $streaks)->count(),
            'streakXp' => $this->integer((clone $streaks)->sum('amount')),
            'streakCoins' => $this->integer(DB::table('user_coin_awards')->where('award_type', 'streak')->sum('coins')),
        ];
    }

    /** @return array<string, mixed> */
    public function overview(): array
    {
        return $this->levels() + $this->coins() + $this->badges() + $this->mascot();
    }

    private function integer(mixed $value): int
    {
        if (!is_numeric($value)) {
            throw new \LogicException('Invalid gamification aggregate.');
        }
        return (int) $value;
    }

    private function decimal(mixed $value): float
    {
        if (!is_numeric($value)) {
            throw new \LogicException('Invalid gamification aggregate.');
        }
        return (float) $value;
    }
}
