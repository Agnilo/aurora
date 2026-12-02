<?php

namespace App\Services\Admin;

use App\Models\Badge;
use App\Models\BadgeCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BadgeAdminService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function indexData(array $filters): array
    {
        $query = $this->filteredQuery($filters);
        $protectedCount = (clone $query)->whereHas('users')->count();
        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';
        $badges = $query->with('category')->withCount('users')->orderBy($sort, $direction)->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 25))->appends($filters);
        $categories = BadgeCategory::all()->sortBy(fn($category) => mb_strtolower(t('gamification.' . $category->label)));
        return compact('badges', 'categories', 'filters', 'protectedCount', 'sort', 'direction');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Badge>
     * @param array<string, mixed> $filters
     */
    private function filteredQuery(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = Badge::query();
        if (!empty($filters['category']))
            $query->where('badge_category_id', $filters['category']);
        if (!empty($filters['status']))
            $query->where('active', $filters['status'] === 'published');
        $search = trim($filters['q'] ?? '');
        if ($search !== '') {
            $ids = (clone $query)->get(['id', 'key', 'name'])->filter(
                fn($badge) =>
                    mb_stripos($badge->key, $search) !== false || mb_stripos($badge->name, $search) !== false || mb_stripos($badge->translated_name, $search) !== false
            )->pluck('id')->all();
            $query->whereIntegerInRaw('id', $ids);
        }
        return $query;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function bulk(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $query = $this->filteredQuery($data);
            if ($data['selection'] === 'page')
                $query->whereIn('id', $data['ids']);
            $selected = $query->orderBy('id')->lockForUpdate()->get();
            if (
                $selected->isEmpty() || ($data['selection'] === 'page' && $selected->count() !== count($data['ids']))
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
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, int|string> $condition
     */
    public function save(Badge $badge, array $data, BadgeCategory $category, array $condition, ?UploadedFile $icon): void
    {
        $attributes = ['name' => $data['name'], 'description' => $data['description'] ?? '', 'condition' => $condition, 'active' => (bool) $data['active']];
        if (!$badge->exists) {
            $attributes += ['badge_category_id' => $category->id, 'key' => $this->generateKey($data['name']), 'icon_path' => null];
        }
        $badge->fill($attributes);
        if ($icon) {
            $path = $icon->store('badges', 'public');
            if ($path === false) {
                throw ValidationException::withMessages(['icon' => t('admin.badge_icon_upload_failed')]);
            }
            $badge->icon_path = $path;
        }
        $badge->save();
    }

    public function delete(Badge $badge): void
    {
        DB::transaction(function () use ($badge) {
            $locked = Badge::query()->lockForUpdate()->findOrFail($badge->id);
            if ($locked->users()->exists())
                throw ValidationException::withMessages(['ids' => t('badges.admin_delete_used')]);
            $locked->delete();
        }, 3);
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
}
