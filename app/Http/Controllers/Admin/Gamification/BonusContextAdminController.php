<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\BonusContext;
use App\Services\Admin\GamificationCatalogAdminService;
use Illuminate\Http\Request;

class BonusContextAdminController extends Controller
{
    public function index(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.bonus-contexts.index', ['contexts' => BonusContext::orderBy('id')->get()]);
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.bonus-contexts.create');
    }

    public function store(string $locale, Request $request, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        $service->saveContext($this->validated($request), $locale);
        return redirect()->route('admin.gamification.bonus-contexts.index', $locale)->with('success', t('admin.bonus_context_created'));
    }

    public function edit(string $locale, BonusContext $bonusContext): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.bonus-contexts.edit', ['context' => $bonusContext]);
    }

    public function update(string $locale, Request $request, BonusContext $bonusContext, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        $service->saveContext($this->validated($request), $locale, $bonusContext);
        return redirect()->route('admin.gamification.bonus-contexts.index', $locale)->with('success', t('admin.bonus_context_updated'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        /** @var array<string, mixed> $data Laravel validation returns validated input. */
        $data = $request->validate(['label' => 'required|string|max:255', 'description' => 'nullable|string|max:500', 'active' => 'required|boolean']);
        return $data;
    }
}
