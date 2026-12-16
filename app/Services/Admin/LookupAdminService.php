<?php

namespace App\Services\Admin;

use App\Models\Localization\{Language, Translation};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LookupAdminService
{
    public const SECTIONS = [
        'goals' => [
            'title' => 'lookup.menu.goals',
            'blocks' => [
                'priority' => ['title' => 'lookup.goals.block.priorities', 'table' => 'goal_priorities', 'order_by' => 'order', 'has_color' => true, 'has_icon' => false, 'has_image' => false],
                'status' => ['title' => 'lookup.goals.block.statuses', 'table' => 'goal_statuses', 'order_by' => 'order', 'has_color' => true, 'has_icon' => false, 'has_image' => false],
                'type' => ['title' => 'lookup.goals.block.types', 'table' => 'goal_types', 'order_by' => 'order', 'has_color' => false, 'has_icon' => true, 'has_image' => false],
            ]
        ],
        'tasks' => [
            'title' => 'lookup.menu.tasks',
            'blocks' => [
                'priority' => ['title' => 'lookup.tasks.block.priorities', 'table' => 'task_priorities', 'order_by' => 'order', 'has_color' => true, 'has_icon' => false, 'has_image' => false],
                'status' => ['title' => 'lookup.tasks.block.statuses', 'table' => 'task_statuses', 'order_by' => 'order', 'has_color' => true, 'has_icon' => false, 'has_image' => false],
                'type' => ['title' => 'lookup.tasks.block.types', 'table' => 'task_types', 'order_by' => 'order', 'has_color' => false, 'has_icon' => true, 'has_image' => false],
            ]
        ],
        'categories' => [
            'title' => 'lookup.menu.categories',
            'blocks' => [
                'category' => ['title' => 'lookup.categories.block.categories', 'table' => 'categories', 'order_by' => 'order', 'has_color' => true, 'has_icon' => true, 'has_image' => false],
            ]
        ],
    ];

    public const ICONS = ['heart', 'star', 'sun', 'moon', 'check', 'x', 'alert-circle', 'smile', 'calendar', 'clock', 'flame', 'leaf', 'book', 'flag', 'map-pin', 'target', 'thumbs-up', 'sparkles', 'trophy'];

    /**
     * @return array{title: string, table: string, order_by: string, has_color: bool, has_icon: bool, has_image: bool, section: string, type: string}
     */
    public function resolveBlock(string $section, string $type): array
    {
        abort_unless(isset(self::SECTIONS[$section]['blocks'][$type]), 404);
        return self::SECTIONS[$section]['blocks'][$type] + ['section' => $section, 'type' => $type];
    }

    /**
     * @return array<string, mixed>
     */
    public function listing(string $section): array
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $blocks = [];
        foreach (self::SECTIONS[$section]['blocks'] as $type => $def) {
            $items = DB::table($def['table'])->orderBy($def['order_by'])->get()->map(function ($row) use ($section, $type) {
                $slug = Str::slug($this->lookupName($row), '_');
                $key = "lookup.$section.$type.$slug";
                return ['row' => $row, 'slug' => $slug, 'full_key' => $key, 'label' => t($key)];
            });
            $blocks[] = ['type' => $type, 'title' => t($def['title']), 'items' => $items, 'has_color' => $def['has_color'], 'has_icon' => $def['has_icon']];
        }
        app('translation')->flushCache();
        return ['section' => $section, 'blocks' => $blocks, 'sectionsConfig' => self::SECTIONS];
    }

    /**
     * @return array<string, mixed>
     */
    public function editData(string $section, string $type, int $id): array
    {
        $def = $this->resolveBlock($section, $type);
        $item = DB::table($def['table'])->find($id);
        abort_unless($item instanceof \stdClass, 404);
        $slug = Str::slug($this->lookupName($item), '_');
        $keyWithoutGroup = "$section.$type.$slug";
        $fullKey = "lookup.$keyWithoutGroup";
        $languages = Language::query()->orderByDesc('is_default')->orderBy('code')->get();
        $translations = Translation::where('group', 'lookup')->where('key', $keyWithoutGroup)
            ->whereIn('language_code', $languages->pluck('code'))->get()->keyBy('language_code');
        app('translation')->flushCache();
        return compact('section', 'type', 'item', 'slug', 'fullKey', 'keyWithoutGroup', 'languages', 'translations')
            + ['title' => t($def['title']), 'blockDefinition' => $def, 'iconList' => self::ICONS];
    }

    /**
     * @param array{value: array<string, string|null>, color?: string|null, color_hex?: string|null, icon?: string|null, icon_custom?: string|null, image?: \Illuminate\Http\UploadedFile|null} $data
     */
    public function create(string $section, string $type, array $data, string $mainValue): void
    {
        $def = $this->resolveBlock($section, $type);
        DB::transaction(function () use ($def, $section, $type, $data, $mainValue) {
            $maxOrder = DB::table($def['table'])->max('order') ?? 0;
            if (!is_numeric($maxOrder)) {
                throw new \LogicException('Invalid lookup order in the database.');
            }
            $insert = ['name' => $mainValue, 'order' => (int) $maxOrder + 1];
            $insert += $this->appearance($def, $data);
            DB::table($def['table'])->insertGetId($insert);
            $this->saveTranslations($section . '.' . $type . '.' . Str::slug($mainValue, '_'), $data['value'], false);
        });
        app('translation')->flushCache();
    }

    /**
     * @param array{value: array<string, string|null>, color?: string|null, color_hex?: string|null, icon?: string|null, icon_custom?: string|null, image?: \Illuminate\Http\UploadedFile|null} $data
     */
    public function update(string $section, string $type, int $id, array $data): void
    {
        $def = $this->resolveBlock($section, $type);
        DB::transaction(function () use ($def, $section, $type, $id, $data) {
            $item = DB::table($def['table'])->lockForUpdate()->find($id);
            abort_unless($item instanceof \stdClass, 404);
            $update = $this->appearance($def, $data);
            if ($update)
                DB::table($def['table'])->where('id', $id)->update($update);
            $this->saveTranslations($section . '.' . $type . '.' . Str::slug($this->lookupName($item), '_'), $data['value'], true);
        });
        app('translation')->flushCache();
    }

    /**
     * @param array<string, mixed> $def
     * @param array{value: array<string, string|null>, color?: string|null, color_hex?: string|null, icon?: string|null, icon_custom?: string|null, image?: \Illuminate\Http\UploadedFile|null} $data
     * @return array<string, string|null>
     */
    private function appearance(array $def, array $data): array
    {
        $result = [];
        if ($def['has_color']) {
            $color = ($data['color_hex'] ?? null) ?: ($data['color'] ?? null);
            $result['color'] = $color ? '#' . ltrim($color, '#') : null;
        }
        if ($def['has_icon']) {
            $icon = $data['icon'] ?? null;
            if ($icon === '_custom')
                $icon = $data['icon_custom'] ?? null;
            $result['icon'] = $icon ?: null;
        }
        return $result;
    }

    /**
     * @param array<string, string|null> $values
     */
    private function saveTranslations(string $key, array $values, bool $updating): void
    {
        foreach (Language::query()->get(['code']) as $language) {
            $code = $language->code;
            if (!array_key_exists($code, $values)) {
                continue;
            }
            $value = $values[$code];
            $identity = ['group' => 'lookup', 'key' => $key, 'language_code' => $code];
            if ($value === null || trim($value) === '') {
                if ($updating) {
                    Translation::where($identity)->delete();
                }
            } else {
                Translation::updateOrCreate($identity, ['value' => $value]);
            }
        }
    }

    private function lookupName(\stdClass $row): string
    {
        $name = $row->name ?? null;
        if (!is_string($name)) {
            throw new \LogicException('Invalid lookup name in the database.');
        }
        return $name;
    }

    public function delete(string $section, string $type, int $id): void
    {
        $def = $this->resolveBlock($section, $type);
        DB::transaction(function () use ($def, $id, $section, $type) {
            $item = DB::table($def['table'])->lockForUpdate()->find($id);
            abort_unless($item instanceof \stdClass, 404);
            if ($def['table'] === 'categories') {
                foreach (['goals', 'tasks', 'habits'] as $table) {
                    if (DB::table($table)->where('category_id', $id)->exists()) {
                        throw ValidationException::withMessages(['category_id' => t('plans.assignment.category_in_use')]);
                    }
                }
            }
            DB::table($def['table'])->where('id', $id)->delete();
            Translation::where('group', 'lookup')->where('key', "$section.$type." . Str::slug($this->lookupName($item), '_'))->delete();
        }, 3);
        app('translation')->flushCache();
    }

    /**
     * @param array<array-key, array{id: int|string, order: int|string}> $order
     */
    public function reorder(string $section, string $type, array $order): void
    {
        $def = $this->resolveBlock($section, $type);
        DB::transaction(function () use ($def, $order) {
            foreach ($order as $row) {
                DB::table($def['table'])->where('id', $row['id'])->update(['order' => $row['order']]);
            }
        });
    }
}
