<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\Admin\GamificationStatisticsService;
use App\Services\CoinRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CoinRewardAdminController extends Controller
{
    public function edit(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.coin-rewards.edit', [
            'settings' => CoinRewardService::settings(),
            'types' => CoinRewardService::ACTIVITY_TYPES,
            'stats' => app(GamificationStatisticsService::class)->coins(),
        ]);
    }

    public function editActivity(string $locale, string $activity): \Illuminate\Contracts\View\View
    {
        abort_unless(in_array($activity, CoinRewardService::ACTIVITY_TYPES, true), 404);
        $coins = CoinRewardService::settings()[$activity] ?? null;
        abort_if($coins === null, 404);

        return view('admin.gamification.coin-rewards.form', compact('activity', 'coins'));
    }

    public function updateActivity(Request $request, string $locale, string $activity): \Illuminate\Http\RedirectResponse
    {
        abort_unless(in_array($activity, CoinRewardService::ACTIVITY_TYPES, true), 404);
        abort_unless(DB::table('coin_reward_settings')->where('key', $activity)->exists(), 404);

        /** @var array{coins: int|string|bool|float} $data Validated by the rules below. */
        $data = $request->validate([
            'coins' => ['required', 'integer', 'min:0', 'max:10000'],
        ], ['coins.*' => t('gamification.coin_rewards.invalid')]);

        DB::table('coin_reward_settings')->where('key', $activity)->update([
            'coins' => (int) $data['coins'],
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.gamification.coin-rewards.edit', ['locale' => $locale])
            ->with('success', t('gamification.coin_rewards.saved'));
    }

    public function update(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $types = CoinRewardService::ACTIVITY_TYPES;
        $rules = ['rewards' => ['required', 'array:' . implode(',', $types)]];
        $messages = [];
        foreach ($types as $type) {
            $rules['rewards.' . $type] = ['required', 'integer', 'min:0', 'max:10000'];
            foreach (['required', 'integer', 'min', 'max'] as $rule) {
                $messages['rewards.' . $type . '.' . $rule] = t('gamification.coin_rewards.invalid');
            }
        }
        $messages['rewards.required'] = t('gamification.coin_rewards.invalid');
        $messages['rewards.array'] = t('gamification.coin_rewards.invalid');
        /** @var array{rewards: array<string, int|string|bool|float>} $data Validated by the rules below. */
        $data = $request->validate($rules, $messages);

        DB::transaction(function () use ($data, $types) {
            foreach ($types as $type) {
                DB::table('coin_reward_settings')->where('key', $type)->update([
                    'coins' => (int) $data['rewards'][$type],
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.gamification.coin-rewards.edit', ['locale' => $locale])
            ->with('success', t('gamification.coin_rewards.saved'));
    }
}
