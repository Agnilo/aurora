<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\Admin\GamificationStatisticsService;
use App\Models\Badge;
use App\Models\BadgeCategory;
use App\Services\Admin\BadgeAdminService;
use App\Services\BadgeRules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BadgeAdminController extends Controller
{
    private const PAGE_SIZES = [10, 25, 50, 100];

    /**
     * @return array<string, list<string|\Illuminate\Validation\Rules\In>>
     */
    private function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'integer', 'exists:badge_categories,id'],
            'status' => ['nullable', Rule::in(['published', 'draft'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::PAGE_SIZES)],
            'sort' => ['nullable', Rule::in(['name', 'key', 'active', 'users_count'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return array_fill_keys(['required', 'array', 'min', 'max', 'integer', 'distinct', 'exists', 'in', 'boolean', 'string'], t('badges.admin_invalid'));
    }

    public function index(string $locale, Request $request): \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
    {
        /** @var array<string, mixed> $filters Validated by the rules below. */
        $filters = $request->validate($this->filterRules(), $this->messages());
        $data = app(BadgeAdminService::class)->indexData($filters);
        $badges = $data['badges'];
        if (!$badges instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
            throw new \LogicException('Badge index requires a length-aware paginator.');
        }
        if ($badges->currentPage() > $badges->lastPage()) {
            return redirect()->route('admin.gamification.badges.index', array_merge($filters, ['locale' => $locale, 'page' => $badges->lastPage()]));
        }
        return view('admin.gamification.badges.index', $data + ['stats' => app(GamificationStatisticsService::class)->badges()]);
    }

    public function bulk(string $locale, Request $request): \Illuminate\Http\RedirectResponse
    {
        /** @var array<string, mixed> $data Validated by the rules below. */
        $data = $request->validate($this->filterRules() + [
            'selection' => ['required', Rule::in(['page', 'filtered'])],
            'expected_count' => ['required_if:selection,filtered', 'integer', 'min:0'],
            'ids' => ['exclude_unless:selection,page', 'required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['exclude_unless:selection,page', 'integer', 'distinct', 'exists:badges,id'],
            'action' => ['required', Rule::in(['publish', 'draft', 'delete'])],
        ], $this->messages());
        $count = app(BadgeAdminService::class)->bulk($data);
        return redirect()->route('admin.gamification.badges.index', array_merge($request->only('q', 'category', 'status', 'per_page', 'sort', 'direction'), ['locale' => $locale]))
            ->with('success', t('badges.admin_bulk_done', ['count' => $count]));
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.badges.create', [
            'categories' => BadgeCategory::where('active', true)->whereIn('key', BadgeRules::CATEGORIES)->orderBy('label')->get(),
        ]);
    }

    public function store(string $locale, Request $request): \Illuminate\Http\RedirectResponse
    {
        [$data, $category, $condition] = $this->validated($request);
        app(BadgeAdminService::class)->save(new Badge(), $data, $category, $condition, $request->hasFile('icon') ? $request->file('icon') : null);
        return redirect()->route('admin.gamification.badges.index', $locale)->with('success', t('admin.badge_created'));
    }

    public function edit(string $locale, Badge $badge): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.badges.edit', ['badge' => $badge]);
    }

    public function update(string $locale, Request $request, Badge $badge): \Illuminate\Http\RedirectResponse
    {
        $request->merge(['badge_category_id' => $badge->badge_category_id]);
        [$data, $category, $condition] = $this->validated($request, true);
        app(BadgeAdminService::class)->save($badge, $data, $category, $condition, $request->hasFile('icon') ? $request->file('icon') : null);
        return redirect()->route('admin.gamification.badges.index', $locale)->with('success', t('admin.badge_updated'));
    }

    public function destroy(string $locale, Badge $badge): \Illuminate\Http\RedirectResponse
    {
        app(BadgeAdminService::class)->delete($badge);
        return back()->with('success', t('admin.badge_deleted'));
    }

    /**
     * @return array{array<string, mixed>, \App\Models\BadgeCategory, array<string, int|string>}
     */
    private function validated(Request $request, bool $editing = false): array
    {
        /** @var array{badge_category_id: int|string|bool|float, condition: array<array-key, mixed>} $categoryInput */
        $categoryInput = $request->validate(['badge_category_id' => 'required|integer|exists:badge_categories,id', 'condition' => 'required|array']);
        $category = BadgeCategory::findOrFail((int) $categoryInput['badge_category_id']);
        abort_unless(in_array($category->key, BadgeRules::CATEGORIES, true) && ($editing || $category->active), 422, t('admin.unsupported_badge_category'));
        $key = $category->key === 'general' ? 'event' : BadgeRules::thresholdKey($category->key);
        if ($key === null) {
            throw new \LogicException('Unsupported badge threshold category.');
        }
        $rules = [
            'badge_category_id' => 'required|integer|exists:badge_categories,id',
            'name' => 'required|string|max:255',
            'active' => ['required', 'boolean'],
            'description' => 'nullable|string|max:10000',
            'icon' => ['bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'condition' => 'required|array',
            'condition.' . $key => $category->key === 'general' ? ['required', Rule::in(BadgeRules::EVENTS)] : ['required', 'integer', 'min:1', 'max:1000000'],
        ];
        /** @var array{badge_category_id: int|string|bool|float, name: string, active: bool|int|string, description?: string|null, icon?: \Illuminate\Http\UploadedFile|null, condition: array<array-key, mixed>} $data Validated by the rules below. */
        $data = $request->validate($rules, [
            'active.required' => t('badges.admin_invalid'),
            'active.boolean' => t('badges.admin_invalid'),
            'icon.file' => t('admin.badge_icon_invalid'),
            'icon.image' => t('admin.badge_icon_invalid'),
            'icon.mimes' => t('admin.badge_icon_format'),
            'icon.max' => t('admin.badge_icon_size'),
            'icon.dimensions' => t('admin.badge_icon_dimensions'),
            'icon.uploaded' => t('admin.badge_icon_upload_failed'),
        ]);
        $value = $data['condition'][$key] ?? null;
        if ($key === 'event') {
            if (!is_string($value) || !in_array($value, BadgeRules::EVENTS, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['condition.' . $key => t('badges.admin_invalid')]);
            }
            return [$data, $category, [$key => $value]];
        }
        if (!is_int($value) && !is_string($value) && !is_bool($value) && !is_float($value)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['condition.' . $key => t('badges.admin_invalid')]);
        }
        return [$data, $category, [$key => (int) $value]];
    }
}
