<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\{Bonus, BonusContext};
use App\Services\Admin\GamificationStatisticsService;
use App\Services\CoinRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StreakRewardAdminController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        $bonuses = Bonus::query()->whereHas('bonusContext', fn($query) => $query->where('key', 'streak'))
            ->where('type', 'flat')->whereBetween('streak_days', [1, 65535])
            ->orderBy('streak_days')->orderBy('id')->get();
        $rewards = $bonuses->map(fn(Bonus $bonus): array => [
            'bonus' => $bonus,
            'day' => (int) $bonus->streak_days,
            'xp' => (int) $bonus->value,
            'coins' => CoinRewardService::streakCoins((int) $bonus->streak_days),
        ]);
        return view('admin.gamification.streak-rewards.index', [
            'rewards' => $rewards,
            'stats' => app(GamificationStatisticsService::class)->bonuses(),
        ]);
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.streak-rewards.form', ['bonus' => null, 'day' => null, 'xp' => 0, 'coins' => 0]);
    }

    public function store(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        /** @var array{streak_days: int|numeric-string, xp: int|numeric-string, coins: int|numeric-string, active: bool|int|string} $data */
        $data = $request->validate([
            'streak_days' => 'required|integer|min:1|max:65535',
            'xp' => 'required|integer|min:0|max:999999',
            'coins' => 'required|integer|min:0|max:10000',
            'active' => 'required|boolean',
        ]);
        $day = (int) $data['streak_days'];
        DB::transaction(function () use ($data, $day): void {
            $context = BonusContext::where('key', 'streak')->lockForUpdate()->firstOrFail();
            $key = 'streak_' . $day;
            if (Bonus::where('key', $key)->exists() || $context->bonuses()->where('streak_days', $day)->exists()) {
                throw ValidationException::withMessages(['streak_days' => t('form_validation.rule.unique', ['attribute' => t('admin.consistency.streak_days')])]);
            }
            Bonus::create([
                'key' => $key,
                'label' => $key,
                'bonus_context_id' => $context->id,
                'type' => 'flat',
                'streak_days' => $day,
                'value' => (int) $data['xp'],
                'active' => (bool) $data['active'],
            ]);
            $this->saveCoins($day, (int) $data['coins']);
        }, 3);
        return redirect()->route('admin.gamification.streak-rewards.index', $locale)->with('success', t('admin.bonus_created'));
    }

    public function edit(string $locale, Bonus $bonus): \Illuminate\Contracts\View\View
    {
        $day = $this->day($bonus);
        return view('admin.gamification.streak-rewards.form', [
            'bonus' => $bonus,
            'day' => $day,
            'xp' => (int) $bonus->value,
            'coins' => CoinRewardService::streakCoins($day),
        ]);
    }

    public function update(Request $request, string $locale, Bonus $bonus): \Illuminate\Http\RedirectResponse
    {
        $this->day($bonus);
        /** @var array{xp: int|numeric-string, coins: int|numeric-string, active: bool|int|string} $data */
        $data = $request->validate([
            'streak_days' => 'prohibited',
            'xp' => 'required|integer|min:0|max:999999',
            'coins' => 'required|integer|min:0|max:10000',
            'active' => 'required|boolean',
        ]);
        DB::transaction(function () use ($bonus, $data): void {
            $record = Bonus::query()->lockForUpdate()->findOrFail($bonus->id);
            $day = $this->day($record);
            $record->update(['value' => (int) $data['xp'], 'active' => (bool) $data['active']]);
            $this->saveCoins($day, (int) $data['coins']);
        }, 3);
        return redirect()->route('admin.gamification.streak-rewards.index', $locale)->with('success', t('admin.bonus_updated'));
    }

    private function day(Bonus $bonus): int
    {
        $day = (int) $bonus->streak_days;
        abort_unless(($bonus->bonusContext->key ?? '') === 'streak' && $bonus->type === 'flat' && $day >= 1 && $day <= 65535, 404);
        return $day;
    }

    private function saveCoins(int $day, int $coins): void
    {
        $key = 'streak_' . $day;
        $query = DB::table('coin_reward_settings')->where('key', $key);
        if ($query->exists()) {
            $query->update(['coins' => $coins, 'updated_at' => now()]);
        } else {
            DB::table('coin_reward_settings')->insert(['key' => $key, 'coins' => $coins, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
