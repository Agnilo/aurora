<?php

namespace App\Services\Admin;

use App\Models\Level;
use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use Illuminate\Support\Facades\DB;

class LevelAdminService
{
    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public function save(Level $level, array $data, string $locale): array
    {
        $errors = DB::transaction(function () use ($level, $data, $locale) {
            $editing = $level->exists;
            $query = Level::query()->when($editing, fn($q) => $q->where('id', '!=', $level->id));
            $overlap = (clone $query)->where('level_from', '<=', $data['level_to'])->where('level_to', '>=', $data['level_from'])->exists();
            if ($overlap) {
                return ['level_from' => t('admin.range_overlap')];
            }
            $previous = (clone $query)->where('level_to', '<', $data['level_from'])->orderByDesc('level_to')->first();
            if ($previous && $data['xp_required'] <= $previous->xp_required) {
                return [
                    'xp_required' => $editing
                        ? t('admin.range_xp_min', ['from' => $previous->level_from, 'to' => $previous->level_to])
                        : t('admin.range_xp_min_value', ['from' => $previous->level_from, 'to' => $previous->level_to, 'xp' => $previous->xp_required])
                ];
            }
            $attributes = array_intersect_key($data, array_flip(['level_from', 'level_to', 'xp_required', 'reward_coins']));
            if (!$editing) {
                $levelFrom = $data['level_from'] ?? null;
                if (!is_scalar($levelFrom)) {
                    throw new \LogicException('Expected validated starting level.');
                }
                $attributes['translation_key'] = 'level.' . (string) $levelFrom;
            }
            $level->fill($attributes)->save();
            $identity = ['group' => 'gamification', 'key' => $level->translation_key, 'language_code' => $locale];
            if (!$editing) {
                Translation::create($identity + ['value' => $data['title']]);
            } else {
                Translation::updateOrCreate($identity, ['value' => $data['title']]);
                $defaultLocale = config('app.fallback_locale', 'lt');
                if ($locale === $defaultLocale) {
                    foreach (Language::where('is_active', true)->pluck('code') as $lang) {
                        if ($lang === $defaultLocale)
                            continue;
                        Translation::firstOrCreate(array_replace($identity, ['language_code' => $lang]), ['value' => $data['title']]);
                    }
                }
            }
            return [];
        });
        if (!$errors)
            app('translation')->flushCache();
        return $errors;
    }

    public function delete(Level $level): bool
    {
        $deleted = DB::transaction(function () use ($level) {
            if ($level->hasUsers())
                return false;
            Translation::where('group', 'gamification')->where('key', $level->translation_key)->delete();
            $level->delete();
            return true;
        });
        if ($deleted)
            app('translation')->flushCache();
        return $deleted;
    }
}
