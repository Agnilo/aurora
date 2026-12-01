<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\{Bonus, BonusContext};
use App\Services\Admin\GamificationCatalogAdminService;
use Illuminate\Http\Request;

class BonusAdminController extends Controller
{
    public function index($locale)
    {
        return view('admin.gamification.bonuses.index', ['bonuses' => Bonus::with('bonusContext')->orderBy('id')->get()]);
    }

    public function create($locale)
    {
        return view('admin.gamification.bonuses.create', ['contexts' => BonusContext::where('active', true)->orderBy('label')->get()]);
    }

    public function store($locale, Request $request, GamificationCatalogAdminService $service)
    {
        $service->saveBonus($this->validated($request, true), $locale);
        return redirect()->route('admin.gamification.bonuses.index', $locale)->with('success', t('admin.bonus_created'));
    }

    public function edit($locale, Bonus $bonus)
    {
        return view('admin.gamification.bonuses.edit', [
            'bonus' => $bonus->load('bonusContext'),
            'contexts' => BonusContext::where('active', true)->orderBy('label')->get(),
        ]);
    }

    public function update($locale, Request $request, Bonus $bonus, GamificationCatalogAdminService $service)
    {
        $service->saveBonus($this->validated($request, false), $locale, $bonus);
        return redirect()->route('admin.gamification.bonuses.index', $locale)->with('success', t('admin.bonus_updated'));
    }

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
        return $request->validate($rules);
    }
}
