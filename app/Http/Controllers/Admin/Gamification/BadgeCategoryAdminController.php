<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\BadgeCategory;
use App\Services\Admin\GamificationCatalogAdminService;
use Illuminate\Http\Request;

class BadgeCategoryAdminController extends Controller
{
    public function index($locale)
    {
        return view('admin.gamification.badge-categories.index', ['categories' => BadgeCategory::orderBy('id')->get()]);
    }

    public function create($locale)
    {
        return view('admin.gamification.badge-categories.create');
    }

    public function store($locale, Request $request, GamificationCatalogAdminService $service)
    {
        $service->saveBadgeCategory($this->validated($request), $locale);
        return redirect()->route('admin.gamification.badge-categories.index', $locale)->with('success', t('admin.badge_category_created'));
    }

    public function edit($locale, BadgeCategory $badgeCategory)
    {
        return view('admin.gamification.badge-categories.edit', ['category' => $badgeCategory]);
    }

    public function update($locale, Request $request, BadgeCategory $badgeCategory, GamificationCatalogAdminService $service)
    {
        $service->saveBadgeCategory($this->validated($request), $locale, $badgeCategory);
        return redirect()->route('admin.gamification.badge-categories.index', $locale)->with('success', t('admin.badge_category_updated'));
    }

    public function destroy($locale, BadgeCategory $badgeCategory, GamificationCatalogAdminService $service)
    {
        if (!$service->deleteBadgeCategory($badgeCategory)) {
            return back()->with('error', t('admin.category_has_badges'));
        }
        return back()->with('success', t('admin.badge_category_deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate(['label' => 'required|string|max:255', 'active' => 'required|boolean']);
    }
}
