<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\BonusContext;
use App\Services\Admin\GamificationCatalogAdminService;
use Illuminate\Http\Request;

class BonusContextAdminController extends Controller
{
    public function index($locale)
    {
        return view('admin.gamification.bonus-contexts.index', ['contexts' => BonusContext::orderBy('id')->get()]);
    }

    public function create($locale)
    {
        return view('admin.gamification.bonus-contexts.create');
    }

    public function store($locale, Request $request, GamificationCatalogAdminService $service)
    {
        $service->saveContext($this->validated($request), $locale);
        return redirect()->route('admin.gamification.bonus-contexts.index', $locale)->with('success', t('admin.bonus_context_created'));
    }

    public function edit($locale, BonusContext $bonusContext)
    {
        return view('admin.gamification.bonus-contexts.edit', ['context' => $bonusContext]);
    }

    public function update($locale, Request $request, BonusContext $bonusContext, GamificationCatalogAdminService $service)
    {
        $service->saveContext($this->validated($request), $locale, $bonusContext);
        return redirect()->route('admin.gamification.bonus-contexts.index', $locale)->with('success', t('admin.bonus_context_updated'));
    }

    private function validated(Request $request): array
    {
        return $request->validate(['label' => 'required|string|max:255', 'description' => 'nullable|string|max:500', 'active' => 'required|boolean']);
    }
}
