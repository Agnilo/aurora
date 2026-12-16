<?php

namespace App\Services\Admin;

use App\Models\Localization\{Language, Translation};
use App\Models\MascotItem;
use App\Services\{MascotAssetUploadService, MascotHairColors, MascotService};
use Illuminate\Support\Facades\{DB, File};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MascotItemAdminService
{
    public const SLOTS = [
        'hair' => ['hair-back', 'hair-front'],
        'outfit' => ['outfit'],
        'top' => ['top'],
        'bottom' => ['bottom'],
        'shoes' => ['shoes'],
        'body' => ['body'],
        'accessory' => ['accessory'],
        'background' => ['background'],
        'eye_color' => ['eyes'],
        'expression' => ['expression'],
        'blush' => ['blush'],
    ];

    public function __construct(private readonly MascotAssetUploadService $assets, private readonly MascotService $mascot)
    {
    }

    /** @return array<string, string> */
    public static function slotOptions(): array
    {
        $labels = [];
        foreach (array_keys(self::SLOTS) as $slot) {
            $labels[$slot] = t('mascot.slot.' . $slot);
        }
        // ICU follows Lithuanian/English collation when available. The ASCII
        // fallback also works without ext-intl, including on local Windows.
        $locale = app()->getLocale();
        $collator = class_exists(\Collator::class) ? new \Collator($locale) : null;
        uasort($labels, static function (string $a, string $b) use ($collator): int {
            $comparison = $collator?->compare($a, $b);
            return is_int($comparison) ? $comparison : strnatcasecmp(Str::ascii($a), Str::ascii($b));
        });
        return $labels;
    }

    /**
     * @param array<string, mixed> $filters
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, MascotItem>
     */
    public function listing(array $filters)
    {
        $perPage = $filters['per_page'] ?? 24;
        if (!is_scalar($perPage)) {
            throw ValidationException::withMessages(['per_page' => t('mascot.admin.invalid_value')]);
        }
        $slots = array_keys(self::slotOptions());
        $cases = [];
        foreach ($slots as $position => $slot) {
            $cases[] = 'WHEN ? THEN ' . $position;
        }
        $slotOrder = 'CASE slot ' . implode(' ', $cases) . ' ELSE ' . count($slots) . ' END';
        return MascotItem::query()->whereIn('slot', $slots)
            ->withCount('paidPurchases')->withSum('paidPurchases', 'price_paid')
            ->when(!empty($filters['slot']), fn($q) => $q->where('slot', $filters['slot']))
            ->when(!empty($filters['status']), fn($q) => $q->where('active', $filters['status'] === 'published'))
            ->when(!empty($filters['compatibility']), fn($q) => $q->where('compatibility', $filters['compatibility']))
            ->orderByRaw($slotOrder, $slots)->orderBy('sort_order')->orderBy('id')
            ->paginate((int) $perPage)->withQueryString();
    }

    /** @return list<string> */
    public static function languageCodes(): array
    {
        $codes = Language::query()->orderBy('code')->get(['code'])
            ->map(static fn(Language $language): string => $language->code)->all();
        return array_values(array_unique([...Language::CORE_CODES, ...$codes]));
    }

    /**
     * @return array<string, mixed>
     */
    public function formData(MascotItem $item): array
    {
        $names = [];
        if ($item->exists) {
            [$group, $key] = explode('.', $item->translation_key, 2);
            $names = Translation::where('group', $group)->where('key', $key)->pluck('value', 'language_code')->all();
        }
        $catalog = $this->mascot->catalog();
        $defaults = config('mascot.defaults');
        if (!is_array($defaults)) {
            throw new \LogicException('Invalid mascot defaults configuration.');
        }
        $fixed = [];
        $current = array_map(static function (mixed $path): string {
            if (!is_string($path)) {
                throw new \LogicException('Invalid mascot layer path.');
            }
            return asset($path);
        }, $item->layers ?? []);
        $isDefault = $item->exists && isset($this->protectedDefaultKeys()[$item->slot][$item->key]);
        $simulatorCharacters = [];
        foreach (['female', 'male'] as $character) {
            $simulatorCharacters[$character] = [
                'catalog' => $this->mascot->catalog(null, $character),
                'defaults' => $this->mascot->defaultsForCharacter($character),
            ];
        }
        return compact('item', 'names', 'catalog', 'defaults', 'fixed', 'current', 'isDefault') + ['simulatorCharacters' => $simulatorCharacters];
    }

    /**
     * @param array<array-key, int|string> $ids
     */
    public function applyAction(array $ids, string $action, ?int $price, ?string $compatibility = null): void
    {
        if ($action === 'compatibility' && !in_array($compatibility, MascotItem::COMPATIBILITIES, true)) {
            throw ValidationException::withMessages(['compatibility' => t('mascot.admin.invalid_value')]);
        }
        if ($action === 'price' && ($price === null || $price < 0 || $price > 1000000)) {
            throw ValidationException::withMessages(['price' => t('mascot.admin.invalid_value')]);
        }
        DB::transaction(function () use ($ids, $action, $price, $compatibility) {
            $items = MascotItem::query()->whereIn('id', $ids)->whereIn('slot', array_keys(self::SLOTS))->orderBy('id')->lockForUpdate()->get();
            if ($items->count() !== count($ids)) {
                throw ValidationException::withMessages(['ids' => t('mascot.admin.invalid_value')]);
            }
            $protectedDefaults = $this->protectedDefaultKeys();
            if ($action === 'compatibility') {
                foreach ($items as $item) {
                    $this->validateCompatibility($item, $compatibility, $protectedDefaults);
                }
                foreach ($items as $item) {
                    $item->update(['compatibility' => $compatibility]);
                }
                return;
            }
            foreach ($items as $item) {
                if ($action === 'delete' && isset($protectedDefaults[$item->slot][$item->key])) {
                    throw ValidationException::withMessages(['ids' => t('mascot.admin.default_protected')]);
                }
                if ($action !== 'delete') {
                    $active = match ($action) { 'publish' => true, 'draft' => false, default => (bool) $item->active};
                    $this->validateChange($item, $active, $action === 'price' ? $price : (int) $item->price, $protectedDefaults);
                    if ($action === 'publish' && !$this->hasValidLayers($item)) {
                        throw ValidationException::withMessages(['ids' => t('mascot.admin.invalid_png')]);
                    }
                }
            }
            if ($action === 'delete') {
                if ($this->usedItemIds($items) !== []) {
                    throw ValidationException::withMessages(['ids' => t('mascot.admin.delete_used')]);
                }
                foreach ($items as $item)
                    $item->delete();
                return;
            }
            if ($action === 'draft' || ($action === 'price' && $price > 0)) {
                $this->grantSavedFreeItems($items->filter(fn($item) => $item->active && (int) $item->price === 0));
            }
            foreach ($items as $item) {
                if ($action === 'price') {
                    $item->price = $price;
                } else
                    $item->active = $action === 'publish';
                $item->save();
            }
        }, 3);
    }

    /** @return array<string, array<string, list<string>>> */
    public function protectedDefaultKeys(): array
    {
        $protected = [];
        foreach (['female', 'male'] as $character) {
            // Explicit selections remain protected even if an asset is temporarily unavailable.
            $stored = DB::table('mascot_character_defaults')->where('character', $character)->pluck('item_key', 'slot');
            $resolved = $this->mascot->defaultsForCharacter($character);
            foreach ($this->mascot->activeSlots('separate') as $slot) {
                $keys = [$stored[$slot] ?? null, $resolved[$slot] ?? null];
                foreach (array_unique(array_filter($keys, 'is_string')) as $key) {
                    $protected[$slot][$key][] = $character;
                }
            }
        }
        return $protected;
    }

    /** @param array<string, array<string, list<string>>> $protectedDefaults */
    private function validateCompatibility(MascotItem $item, string $compatibility, array $protectedDefaults): void
    {
        foreach ($protectedDefaults[$item->slot][$item->key] ?? [] as $character) {
            if ($compatibility !== 'mixed' && $compatibility !== $character) {
                throw ValidationException::withMessages(['compatibility' => t('mascot.admin.default_protected')]);
            }
        }
    }

    /** @param array<string, array<string, list<string>>> $protectedDefaults */
    private function validateChange(MascotItem $item, bool $active, int $price, array $protectedDefaults): void
    {
        $isDefault = $item->exists && isset($protectedDefaults[$item->slot][$item->key]);
        if ($isDefault && !$active) {
            throw ValidationException::withMessages(['active' => t('mascot.admin.default_protected')]);
        }
        if ($isDefault && $price !== 0) {
            throw ValidationException::withMessages(['price' => t('mascot.admin.free_locked')]);
        }
        if ($item->slot === 'body' && $price !== 0) {
            throw ValidationException::withMessages(['price' => t('mascot.admin.skin_free')]);
        }
    }

    private function hasValidLayers(MascotItem $item): bool
    {
        $layers = $item->layers ?? [];
        if (count($layers) !== count(self::SLOTS[$item->slot]))
            return false;
        foreach (self::SLOTS[$item->slot] as $layer) {
            $path = $layers[$layer] ?? null;
            if (!is_string($path) || !preg_match('~^images/mascot/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.png$~D', $path))
                return false;
            $size = @getimagesize(public_path($path));
            if (!$size || $size[2] !== IMAGETYPE_PNG || [$size[0], $size[1]] !== config('mascot.canvas'))
                return false;
        }
        return true;
    }

    /**
     * @param \Illuminate\Support\Collection<int, MascotItem> $items
     * @return list<int>
     */
    public function usedItemIds($items): array
    {
        if ($items->isEmpty())
            return [];
        $used = [];
        foreach (DB::table('user_mascot_items')->whereIn('mascot_item_id', $items->pluck('id'))
            ->distinct()->pluck('mascot_item_id') as $id) {
            if (!is_int($id) && !is_string($id)) {
                throw new \LogicException('Invalid stored mascot item ID.');
            }
            $used[$id] = true;
        }
        $bySlot = [];
        foreach ($items as $item)
            $bySlot[$item->slot][$item->key] = $item->id;
        if (count($used) < $items->count()) {
            DB::table('user_mascots')->select(['id', 'selection'])->chunkById(200, function ($rows) use ($bySlot, $items, &$used) {
                foreach ($rows as $row) {
                    $selection = $this->decodeSelection($row->selection);
                    if (!is_array($selection))
                        continue;
                    foreach ($bySlot as $slot => $keys) {
                        $key = $selection[$slot] ?? null;
                        if (is_string($key) && isset($keys[$key]))
                            $used[$keys[$key]] = true;
                    }
                    if (count($used) === $items->count())
                        return false;
                }
            });
        }
        return array_map('intval', array_keys($used));
    }

    /**
     * @param \Illuminate\Support\Collection<int, MascotItem> $items
     */
    private function grantSavedFreeItems($items): void
    {
        if ($items->isEmpty())
            return;
        $now = now();
        DB::table('user_mascots')->select(['id', 'user_id', 'selection'])->chunkById(200, function ($rows) use ($items, $now) {
            foreach ($rows as $row) {
                $selection = $this->decodeSelection($row->selection);
                if (!is_array($selection)) {
                    continue;
                }
                foreach ($items as $item) {
                    if (($selection[$item->slot] ?? null) !== $item->key)
                        continue;
                    DB::table('user_mascot_items')->insertOrIgnore([
                        'user_id' => $row->user_id,
                        'mascot_item_id' => $item->id,
                        'price_paid' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    /** @return array<array-key, mixed>|null */
    private function decodeSelection(mixed $value): ?array
    {
        if (!is_string($value)) {
            throw new \LogicException('Invalid stored mascot selection type.');
        }
        $selection = json_decode($value, true);
        return is_array($selection) ? $selection : null;
    }

    private function uploadedLayer(mixed $file, string $field): \Illuminate\Http\UploadedFile
    {
        if (!$file instanceof \Illuminate\Http\UploadedFile) {
            throw ValidationException::withMessages([$field => t('mascot.admin.invalid_png')]);
        }
        return $file;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function save(MascotItem $item, array $data): void
    {
        $slot = $data['slot'] ?? null;
        if (!is_string($slot) || !isset(self::SLOTS[$slot])) {
            throw ValidationException::withMessages(['slot' => t('mascot.admin.invalid_value')]);
        }
        if (array_key_exists('compatibility', $data) && !in_array($data['compatibility'], MascotItem::COMPATIBILITIES, true)) {
            throw ValidationException::withMessages(['compatibility' => t('mascot.admin.invalid_value')]);
        }
        $price = $data['price'] ?? null;
        if (!is_scalar($price)) {
            throw ValidationException::withMessages(['price' => t('mascot.admin.invalid_value')]);
        }
        $price = (int) $price;
        $sortOrder = $data['sort_order'] ?? null;
        if (!is_scalar($sortOrder)) {
            throw ValidationException::withMessages(['sort_order' => t('mascot.admin.invalid_value')]);
        }
        $sortOrder = (int) $sortOrder;
        $baseColor = $data['hair_base_color'] ?? null;
        if ($baseColor !== null && !is_string($baseColor)) {
            throw ValidationException::withMessages(['hair_base_color' => t('mascot.admin.invalid_value')]);
        }
        if ($slot === 'body' && $price !== 0) {
            throw ValidationException::withMessages(['price' => t('mascot.admin.skin_free')]);
        }
        if ($item->exists && $slot === 'accessory' && $item->key === 'none' && isset($data['accessory'])) {
            throw ValidationException::withMessages(['accessory' => t('mascot.admin.none_locked')]);
        }
        if ($item->exists && $slot === 'blush' && $item->key === 'none' && isset($data['blush'])) {
            throw ValidationException::withMessages(['blush' => t('mascot.admin.none_blush_locked')]);
        }
        $existing = $item->layers ?? [];
        foreach (self::SLOTS[$slot] as $layer) {
            $existingPath = $existing[$layer] ?? null;
            if (!isset($data[$layer]) && (!is_string($existingPath) || !is_file(public_path($existingPath)))) {
                throw ValidationException::withMessages([$layer => t('mascot.admin.required_png')]);
            }
        }
        $newPaths = [];
        $colorPaths = [];
        if ($slot === 'hair') {
            if ($baseColor === null) {
                throw ValidationException::withMessages(['hair_base_color' => t('mascot.admin.required')]);
            }
            if (isset(($item->hair_colors ?? [])[$baseColor])) {
                throw ValidationException::withMessages(['hair_base_color' => t('mascot.hair_color.base_conflict')]);
            }
            foreach (array_keys(MascotHairColors::PALETTE) as $color) {
                $hasBack = isset($data['hair-color-' . $color . '-back']);
                $hasFront = isset($data['hair-color-' . $color . '-front']);
                if (($color === $baseColor && ($hasBack || $hasFront)) || ($hasBack !== $hasFront)) {
                    throw ValidationException::withMessages(['hair_colors' => t('mascot.hair_color.pair_required')]);
                }
            }
        }
        try {
            foreach (self::SLOTS[$slot] as $layer) {
                if (isset($data[$layer]))
                    $newPaths[$layer] = $this->assets->store($this->uploadedLayer($data[$layer], $layer), $layer);
            }
            if ($slot === 'hair') {
                foreach (array_keys(MascotHairColors::PALETTE) as $color) {
                    foreach (['back', 'front'] as $side) {
                        $field = 'hair-color-' . $color . '-' . $side;
                        if (isset($data[$field]))
                            $colorPaths[$color]['hair-' . $side] = $this->assets->store($this->uploadedLayer($data[$field], $field), $field);
                    }
                }
            }
            DB::transaction(function () use ($item, $data, $slot, $price, $sortOrder, $baseColor, $newPaths, $colorPaths) {
                $record = $item->exists ? MascotItem::query()->lockForUpdate()->findOrFail($item->id) : $item;
                $record->slot = $slot;
                $protectedDefaults = $this->protectedDefaultKeys();
                $this->validateChange($record, (bool) $data['active'], $price, $protectedDefaults);
                if ($record->exists) {
                    $compatibility = $data['compatibility'] ?? $record->compatibility;
                    if (!is_string($compatibility)) {
                        throw ValidationException::withMessages(['compatibility' => t('mascot.admin.invalid_value')]);
                    }
                    $this->validateCompatibility($record, $compatibility, $protectedDefaults);
                }
                if ($record->exists && $record->active && (int) $record->price === 0 && (!$data['active'] || $price > 0)) {
                    $this->grantSavedFreeItems(collect([$record]));
                }
                $key = $record->exists ? $record->key : 'item-' . Str::uuid();
                $translationKey = $record->exists ? $record->translation_key : 'mascot.option.' . $slot . '.' . $key;
                $layers = array_replace($record->layers ?? [], $newPaths);
                if ($slot === 'hair') {
                    // The base color was required before uploading any hair layers.
                    if (isset(($record->hair_colors ?? [])[$baseColor])) {
                        throw ValidationException::withMessages(['hair_base_color' => t('mascot.hair_color.base_conflict')]);
                    }
                    $record->hair_base_color = $baseColor;
                    $record->hair_colors = array_replace($record->hair_colors ?? [], $colorPaths);
                }
                $record->fill([
                    'slot' => $slot,
                    'key' => $key,
                    'translation_key' => $translationKey,
                    'compatibility' => $data['compatibility'] ?? $record->compatibility,
                    'layers' => array_intersect_key($layers, array_flip(self::SLOTS[$slot])),
                    'price' => $price,
                    'sort_order' => $sortOrder,
                    'active' => (bool) $data['active'],
                ])->save();
                [$group, $nameKey] = explode('.', $translationKey, 2);
                foreach (self::languageCodes() as $lang) {
                    $field = 'name_' . $lang;
                    if (!array_key_exists($field, $data)) {
                        continue; // An omitted field is not an instruction to delete a translation.
                    }
                    $value = $data[$field];
                    $identity = ['group' => $group, 'key' => $nameKey, 'language_code' => $lang];
                    if ($value === null || (is_string($value) && trim($value) === '')) {
                        if (in_array($lang, Language::CORE_CODES, true)) {
                            throw ValidationException::withMessages([$field => t('mascot.admin.required')]);
                        }
                        Translation::query()->where($identity)->delete();
                    } elseif (is_string($value)) {
                        Translation::updateOrCreate($identity, ['value' => $value]);
                    } else {
                        throw ValidationException::withMessages([$field => t('mascot.admin.invalid_value')]);
                    }
                }
            });
        } catch (\Throwable $error) {
            foreach ($newPaths as $path)
                File::delete(public_path($path));
            foreach ($colorPaths as $layers) {
                foreach ($layers as $path)
                    File::delete(public_path($path));
            }
            throw $error;
        }
        app('translation')->flushCache();
    }
}
