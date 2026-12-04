<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\Admin\GamificationStatisticsService;
use App\Models\{Bonus, BonusContext};
use App\Services\Admin\GamificationCatalogAdminService;
use Illuminate\Http\Request;

class BonusAdminController extends Controller
{
    public function index(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.bonuses.index', ['bonuses' => Bonus::with('bonusContext')->orderBy('id')->get(), 'stats' => app(GamificationStatisticsService::class)->bonuses()]);
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.bonuses.create', ['contexts' => BonusContext::where('active', true)->orderBy('label')->get()]);
    }

    public function store(string $locale, Request $request, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        $service->saveBonus($this->validated($request, true), $locale);
        return redirect()->route('admin.gamification.bonuses.index', $locale)->with('success', t('admin.bonus_created'));
    }

    public function edit(string $locale, Bonus $bonus): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.bonuses.edit', [
            'bonus' => $bonus->load('bonusContext'),
            'contexts' => BonusContext::where('active', true)->orderBy('label')->get(),
        ]);
    }

    public function update(string $locale, Request $request, Bonus $bonus, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        $service->saveBonus($this->validated($request, false), $locale, $bonus);
        return redirect()->route('admin.gamification.bonuses.index', $locale)->with('success', t('admin.bonus_updated'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        $rules = [
            'bonus_context_id' => 'required|integer|exists:bonus_contexts,id',
            'label' => 'required|string|max:255',
            'value' => 'required|numeric|min:0|max:999999.99',
            'active' => 'required|boolean',
            'streak_days' => 'nullable|integer|min:1|max:65535',
        ];
        if ($creating)
            $rules['type'] = 'required|in:flat,multiplier';
        /** @var array<string, mixed> $data Laravel validation returns validated input. */
        $data = $request->validate($rules);
        return $data;
    }
}
