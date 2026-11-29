<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\BadgeCategory;
use App\Services\BadgeRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BadgeAdminController extends Controller
{
    private const PAGE_SIZES = [10, 25, 50, 100];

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

    private function messages(): array
    {
        return array_fill_keys(['required', 'array', 'min', 'max', 'integer', 'distinct', 'exists', 'in', 'boolean', 'string'], t('badges.admin_invalid'));
    }

    private function filteredQuery(array $filters)
    {
        $query = Badge::query();
        if (!empty($filters['category']))
            $query->where('badge_category_id', $filters['category']);
        if (!empty($filters['status']))
            $query->where('active', $filters['status'] === 'published');
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            // Compare translated text as well as the stored name/key; SQLite LIKE is ASCII-only by default.
            $ids = (clone $query)->get(['id', 'key', 'name'])->filter(
                fn($badge) =>
                    mb_stripos($badge->key, $search) !== false ||
                    mb_stripos($badge->name, $search) !== false ||
                    mb_stripos($badge->translated_name, $search) !== false
            )->pluck('id')->all();
            $query->whereIntegerInRaw('id', $ids);
        }
        return $query;
    }

    public function index($locale, Request $request)
    {
        $filters = $request->validate($this->filterRules(), $this->messages());
        $query = $this->filteredQuery($filters);
        $protectedCount = (clone $query)->whereHas('users')->count();
        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';
        $badges = $query->with('category')->withCount('users')
            ->orderBy($sort, $direction)->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 25))->appends($filters);
        if ($badges->currentPage() > $badges->lastPage()) {
            return redirect()->route('admin.gamification.badges.index', array_merge($filters, ['locale' => $locale, 'page' => $badges->lastPage()]));
        }
        $categories = BadgeCategory::all()->sortBy(fn($category) => mb_strtolower(t('gamification.' . $category->label)));
        return view('admin.gamification.badges.index', compact('badges', 'categories', 'filters', 'protectedCount', 'sort', 'direction'));
    }

    public function bulk($locale, Request $request)
    {
        $data = $request->validate($this->filterRules() + [
            'selection' => ['required', Rule::in(['page', 'filtered'])],
            'expected_count' => ['required_if:selection,filtered', 'integer', 'min:0'],
            'ids' => ['exclude_unless:selection,page', 'required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['exclude_unless:selection,page', 'integer', 'distinct', 'exists:badges,id'],
            'action' => ['required', Rule::in(['publish', 'draft', 'delete'])],
        ], $this->messages());
        $count = DB::transaction(function () use ($data) {
            $query = $this->filteredQuery($data);
            if ($data['selection'] === 'page')
                $query->whereIn('id', $data['ids']);
            $selected = $query->orderBy('id')->lockForUpdate()->get();
            if (
                $selected->isEmpty()
                || ($data['selection'] === 'page' && $selected->count() !== count($data['ids']))
                || ($data['selection'] === 'filtered' && $selected->count() !== (int) $data['expected_count'])
            ) {
                throw ValidationException::withMessages(['ids' => t('badges.admin_invalid')]);
            }
            $ids = $selected->pluck('id');
            if ($data['action'] === 'delete') {
                if (Badge::whereIn('id', $ids)->whereHas('users')->exists()) {
                    throw ValidationException::withMessages(['ids' => t('badges.admin_delete_used')]);
                }
                Badge::whereIn('id', $ids)->delete();
            } else {
                Badge::whereIn('id', $ids)->update(['active' => $data['action'] === 'publish']);
            }
            return $selected->count();
        }, 3);
        return redirect()->route('admin.gamification.badges.index', array_merge($request->only('q', 'category', 'status', 'per_page', 'sort', 'direction'), ['locale' => $locale]))
            ->with('success', t('badges.admin_bulk_done', ['count' => $count]));
    }

    public function create($locale)
    {
        return view('admin.gamification.badges.create', [
            'categories' => BadgeCategory::where('active', true)->whereIn('key', BadgeRules::CATEGORIES)->orderBy('label')->get(),
        ]);
    }

    public function store($locale, Request $request)
    {
        [$data, $category, $condition] = $this->validated($request);
        $iconPath = $request->hasFile('icon') ? $request->file('icon')->store('badges', 'public') : null;
        Badge::create([
            'badge_category_id' => $category->id,
            'key' => $this->generateKey($data['name']),
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'icon_path' => $iconPath,
            'condition' => $condition,
            'active' => (bool) $data['active'],
        ]);
        return redirect()->route('admin.gamification.badges.index', $locale)->with('success', t('admin.badge_created'));
    }

    public function edit($locale, Badge $badge)
    {
        return view('admin.gamification.badges.edit', ['badge' => $badge]);
    }

    public function update($locale, Request $request, Badge $badge)
    {
        $request->merge(['badge_category_id' => $badge->badge_category_id]);
        [$data, $category, $condition] = $this->validated($request, true);
        $badge->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'condition' => $condition,
            'active' => (bool) $data['active'],
        ]);
        if ($request->hasFile('icon'))
            $badge->icon_path = $request->file('icon')->store('badges', 'public');
        $badge->save();
        return redirect()->route('admin.gamification.badges.index', $locale)->with('success', t('admin.badge_updated'));
    }

    public function destroy($locale, Badge $badge)
    {
        DB::transaction(function () use ($badge) {
            $locked = Badge::query()->lockForUpdate()->findOrFail($badge->id);
            if ($locked->users()->exists()) {
                throw ValidationException::withMessages(['ids' => t('badges.admin_delete_used')]);
            }
            $locked->delete();
        }, 3);
        return back()->with('success', t('admin.badge_deleted'));
    }

    private function generateKey(string $name): string
    {
        $base = Str::slug($name, '_');
        $base = $base === '' ? 'badge' : $base;
        $key = $base;
        $i = 1;
        while (Badge::where('key', $key)->exists())
            $key = $base . '_' . $i++;
        return $key;
    }

    private function validated(Request $request, bool $editing = false): array
    {
        $request->validate(['badge_category_id' => 'required|integer|exists:badge_categories,id', 'condition' => 'required|array']);
        $category = BadgeCategory::findOrFail($request->badge_category_id);
        abort_unless(in_array($category->key, BadgeRules::CATEGORIES, true) && ($editing || $category->active), 422, t('admin.unsupported_badge_category'));
        $key = $category->key === 'general' ? 'event' : BadgeRules::thresholdKey($category->key);
        $rules = [
            'badge_category_id' => 'required|integer|exists:badge_categories,id',
            'name' => 'required|string|max:255',
            'active' => ['required', 'boolean'],
            'description' => 'nullable|string|max:10000',
            'icon' => ['bail', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'condition' => 'required|array',
            'condition.' . $key => $category->key === 'general' ? ['required', Rule::in(BadgeRules::EVENTS)] : ['required', 'integer', 'min:1', 'max:1000000'],
        ];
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
        $value = $data['condition'][$key];
        return [$data, $category, [$key => $key === 'event' ? $value : (int) $value]];
    }
}
