<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\BadgeCategory;
use App\Services\Admin\GamificationCatalogAdminService;
use Illuminate\Http\Request;

class BadgeCategoryAdminController extends Controller
{
    public function index(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.badge-categories.index', ['categories' => BadgeCategory::orderBy('id')->get()]);
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.badge-categories.create');
    }

    public function store(string $locale, Request $request, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        $service->saveBadgeCategory($this->validated($request), $locale);
        return redirect()->route('admin.gamification.badge-categories.index', $locale)->with('success', t('admin.badge_category_created'));
    }

    public function edit(string $locale, BadgeCategory $badgeCategory): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.badge-categories.edit', ['category' => $badgeCategory]);
    }

    public function update(string $locale, Request $request, BadgeCategory $badgeCategory, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        $service->saveBadgeCategory($this->validated($request), $locale, $badgeCategory);
        return redirect()->route('admin.gamification.badge-categories.index', $locale)->with('success', t('admin.badge_category_updated'));
    }

    public function destroy(string $locale, BadgeCategory $badgeCategory, GamificationCatalogAdminService $service): \Illuminate\Http\RedirectResponse
    {
        if (!$service->deleteBadgeCategory($badgeCategory)) {
            return back()->with('error', t('admin.category_has_badges'));
        }
        return back()->with('success', t('admin.badge_category_deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        /** @var array<string, mixed> $data Laravel validation returns validated input. */
        $data = $request->validate(['label' => 'required|string|max:255', 'active' => 'required|boolean']);
        return $data;
    }
}
