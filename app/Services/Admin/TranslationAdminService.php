<?php

namespace App\Services\Admin;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TranslationAdminService
{
    public const PAGE_SIZES = [10, 20, 25, 50, 100, 500, 1000, 2000, 5000];

    /**
     * @param \Illuminate\Support\Collection<int, string> $languages
     * @return array<string, mixed>
     */
    public function indexData($languages, ?string $group, ?string $search, string $sort, string $direction, int $perPage): array
    {
        $pageSizes = self::PAGE_SIZES;
        $groups = TranslationGroup::orderBy('name')->get();
        $groups = $groups->map(function ($item) {
            $item->display_label = $item->label();
            return $item;
        });
        $alphabet = app()->getLocale() === 'lt' ? 'aąbcčdeęėfghiįyjklmnopqrsštuųūvwxzž' : 'abcdefghijklmnopqrstuvwxyz';
        $weights = array_flip(preg_split('//u', $alphabet, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $sortLabel = static function (string $label) use ($weights) {
            $chars = preg_split('//u', mb_strtolower($label, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            return implode('', array_map(fn($char) => sprintf('%07d', isset($weights[$char]) ? $weights[$char] + 1 : (ctype_space($char) ? 0 : 100 + mb_ord($char, 'UTF-8'))), $chars));
        };
        $groups = $groups->sortBy(fn($item) => $sortLabel($item->display_label ?? $item->name), SORT_STRING)->values();

        $query = Translation::query()
            ->when($group, fn($q) => $q->where('group', $group))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('key', 'like', "%{$search}%")
                        ->orWhere('value', 'like', "%{$search}%")
                        ->orWhere('group', 'like', "%{$search}%");
                });
            });

        $keyQuery = (clone $query)->select('group', 'key')->groupBy('group', 'key');
        // Only fixed SQL direction tokens may be interpolated into ORDER BY.
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $sqlite = DB::connection()->getDriverName() === 'sqlite';
        if ($sort === 'key') {
            if ($sqlite) {
                $keyQuery->orderByRaw('"group" COLLATE NOCASE ' . $direction)
                    ->orderByRaw('"key" COLLATE NOCASE ' . $direction);
            } else {
                $keyQuery->orderBy('group', $direction)->orderBy('key', $direction);
            }
        } else {
            $language = substr($sort, 5);
            $valueQuery = Translation::query()->from('translations as sort_translation')
                ->select('sort_translation.value')
                ->whereColumn('sort_translation.group', 'translations.group')
                ->whereColumn('sort_translation.key', 'translations.key')
                ->where('sort_translation.language_code', $language)->limit(1);
            $keyQuery->selectSub($valueQuery, 'sort_value')
                ->orderByRaw('CASE WHEN sort_value IS NULL OR sort_value = \'\' THEN 1 ELSE 0 END ASC')
                ->orderByRaw(($sqlite ? 'sort_value COLLATE NOCASE ' : 'sort_value ') . $direction);
        }
        $keyPage = $keyQuery->orderBy('group')->orderBy('key')->paginate($perPage)->withQueryString();

        $pairs = $keyPage->getCollection();
        $translations = collect();
        if ($pairs->isNotEmpty()) {
            /** @var \Illuminate\Support\Collection<int, Translation> $rows */
            $rows = collect();
            foreach ($pairs->chunk(200) as $chunk) {
                $rows = $rows->concat(Translation::query()
                    ->where(function ($query) use ($chunk) {
                        foreach ($chunk as $pair) {
                            $query->orWhere(function ($query) use ($pair) {
                                $query->where('group', $pair->group)->where('key', $pair->key);
                            });
                        }
                    })->orderBy('language_code')->get());
            }
            $groupedRows = $rows->groupBy(fn(Translation $translation) => json_encode([$translation->group, $translation->key], JSON_THROW_ON_ERROR));
            $translations = $pairs->map(fn($pair) => $groupedRows->get(json_encode([$pair->group, $pair->key], JSON_THROW_ON_ERROR)))->filter();
        }

        return compact('translations', 'groups', 'group', 'languages', 'keyPage', 'sort', 'direction', 'perPage', 'pageSizes');
    }

    /**
     * @param array<string, string|null> $values
     */
    public function validateLanguages(array $values): void
    {
        $codes = Language::query()->get(['code'])->map(static fn(Language $language): string => $language->code)->all();
        if (array_diff(array_keys($values), $codes)) {
            throw ValidationException::withMessages(['value' => t('admin.unknown_language')]);
        }
    }

    /**
     * @param array{group: string, key: string, value: array<string, string|null>} $data
     */
    public function create(array $data): bool
    {
        $this->validateLanguages($data['value']);
        if (!TranslationGroup::where('key', $data['group'])->exists()) {
            return false;
        }
        if (!array_filter($data['value'], static fn(?string $value): bool => $value !== null && trim($value) !== '')) {
            throw ValidationException::withMessages(['value' => t('admin.translation_requires_value')]);
        }
        DB::transaction(function () use ($data) {
            foreach ($data['value'] as $langCode => $val) {
                if ($val === null || trim($val) === '')
                    continue;
                Translation::updateOrCreate([
                    'group' => $data['group'],
                    'key' => $data['key'],
                    'language_code' => $langCode,
                ], ['value' => $val]);
            }
        });
        app('translation')->flushCache();
        return true;
    }

    /**
     * @param array{group: string, key: string, value: array<string, string|null>} $data
     */
    public function update(array $data, string $translationGroup, string $translationKey): void
    {
        $this->validateLanguages($data['value']);
        DB::transaction(function () use ($data, $translationGroup, $translationKey) {
            $rows = Translation::where('group', $translationGroup)->where('key', $translationKey)->lockForUpdate()->get();
            abort_if($rows->isEmpty(), 404);
            $conflict = Translation::where('group', $data['group'])->where('key', $data['key'])->whereNotIn('id', $rows->modelKeys())->exists();
            if ($conflict) {
                throw ValidationException::withMessages(['key' => t('admin.translation_conflict')]);
            }
            Translation::whereIn('id', $rows->modelKeys())->update(['group' => $data['group'], 'key' => $data['key']]);
            foreach ($data['value'] as $language => $value) {
                $identity = [
                    'group' => $data['group'],
                    'key' => $data['key'],
                    'language_code' => $language,
                ];
                if ($value === null || trim($value) === '') {
                    Translation::where($identity)->delete();
                    continue;
                }
                Translation::updateOrCreate($identity, ['value' => $value]);
            }
            // A translation key is represented by its language rows, not a separate table.
            // Reject removal of its final non-empty value; use the explicit delete action instead.
            $hasValue = Translation::where('group', $data['group'])->where('key', $data['key'])
                ->get(['value'])->contains(static fn(Translation $translation): bool => trim($translation->value) !== '');
            if (!$hasValue) {
                throw ValidationException::withMessages(['value' => t('admin.translation_requires_value')]);
            }
        });
        app('translation')->flushCache();
    }

    public function delete(string $translationGroup, string $translationKey): void
    {
        $deleted = Translation::where('group', $translationGroup)->where('key', $translationKey)->delete();
        abort_if($deleted === 0, 404);
        app('translation')->flushCache();
    }

    /**
     * @param list<int|string> $selected
     */
    public function bulkDelete(array $selected): int
    {
        $count = DB::transaction(function () use ($selected) {
            /** @var \Illuminate\Support\Collection<int, Translation> $pairs */
            $pairs = collect();
            foreach (array_chunk($selected, 200) as $ids) {
                $pairs = $pairs->concat(Translation::whereIn('id', $ids)->get(['group', 'key']));
            }
            $pairs = $pairs->unique(fn($row) => json_encode([$row->group, $row->key]));
            $count = 0;
            foreach ($pairs as $pair) {
                $deleted = Translation::where('group', $pair->group)->where('key', $pair->key)->delete();
                if ($deleted > 0) {
                    $count++;
                }
            }
            return $count;
        });
        app('translation')->flushCache();
        return $count;
    }

    /**
     * Write the CSV to the supplied stream; the caller owns the stream.
     * @param resource $handle
     */
    public function export($handle): void
    {
        fputcsv($handle, ['group', 'key', 'language_code', 'value'], ',', '"', '');
        // A missing language row is exported as an empty cell, not created in the DB.
        $keys = Translation::query()->select('group', 'key')->distinct();
        $rows = Translation::query()->fromSub($keys, 'translation_keys')
            ->crossJoin('languages')
            ->leftJoin('translations', static function (\Illuminate\Database\Query\JoinClause $join): void {
                $join->on('translations.group', '=', 'translation_keys.group')
                    ->on('translations.key', '=', 'translation_keys.key')
                    ->on('translations.language_code', '=', 'languages.code');
            })
            ->select(['translation_keys.group', 'translation_keys.key', 'languages.code as language_code', 'translations.value'])
            ->orderBy('translation_keys.group')->orderBy('translation_keys.key')->orderBy('languages.id');
        foreach ($rows->cursor() as $translation) {
            fputcsv($handle, [$translation->group, $translation->key, $translation->language_code, $translation->value], ',', '"', '');
        }
    }

    /**
     * Blank cells never delete translations. The legacy add-only mode is kept for callers
     * that explicitly rely on it; the administration UI enables updates.
     * @return array{added: int, updated: int, skipped: int, invalid: int, groups: int}
     */
    public function import(string $path, bool $overwrite = false): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => t('security.invalid_csv')]);
        }
        try {
            $languages = Language::pluck('code')->all();
            $header = fgetcsv($handle, 0, ',', '"', '');
            if (is_array($header)) {
                $header[0] = ltrim($header[0] ?? '', "\xEF\xBB\xBF");
            }
            if ($header !== ['group', 'key', 'language_code', 'value']) {
                throw ValidationException::withMessages(['file' => t('security.invalid_csv')]);
            }
            $summary = DB::transaction(function () use ($handle, $languages, $overwrite) {
                $added = $updated = $skipped = $invalid = $groups = $line = 0;
                $knownGroups = [];
                while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    if (++$line > 100000) {
                        throw ValidationException::withMessages(['file' => __('validation.max.array', ['attribute' => 'CSV', 'max' => 100000])]);
                    }
                    if (count($row) !== 4 || !mb_check_encoding(implode('', $row), 'UTF-8')) {
                        $invalid++;
                        continue;
                    }
                    [$group, $key, $language, $value] = $row;
                    if (!$group || !$key || mb_strlen($group) > 255 || mb_strlen($key) > 255 || mb_strlen($value ?? '') > 10000 || !in_array($language, $languages, true)) {
                        $invalid++;
                        continue;
                    }
                    if ($value === null || trim($value) === '') {
                        $skipped++;
                        continue;
                    }
                    if (!isset($knownGroups[$group])) {
                        $groupModel = TranslationGroup::firstOrCreate(['key' => $group], ['name' => ucfirst(str_replace('_', ' ', $group))]);
                        $groups += (int) $groupModel->wasRecentlyCreated;
                        $knownGroups[$group] = true;
                    }
                    $translation = Translation::firstOrNew([
                        'group' => $group,
                        'key' => $key,
                        'language_code' => $language,
                    ]);
                    if (!$translation->exists) {
                        $translation->value = $value;
                        $translation->save();
                        $added++;
                    } elseif ($overwrite && $translation->value !== $value) {
                        $translation->value = $value;
                        $translation->save();
                        $updated++;
                    } else {
                        $skipped++;
                    }
                }
                return compact('added', 'updated', 'skipped', 'invalid', 'groups');
            });
        } finally {
            fclose($handle);
        }
        app('translation')->flushCache();
        return $summary;
    }
}
