<?php

namespace App\Services\Admin;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Localization\TranslationGroup;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TranslationGroupService
{
    public function create(string $name, string $key): void
    {
        try {
            DB::transaction(function () use ($name, $key) {
                $group = TranslationGroup::create(['name' => $name, 'key' => $key]);
                $this->ensureGroupTranslations($group);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (TranslationGroup::where('key', $key)->orWhere('name', $name)->exists()) {
                throw ValidationException::withMessages(['name' => t('admin.group_exists_not_created')]);
            }
            throw $exception;
        }
        app('translation')->flushCache();
    }

    public function update(TranslationGroup $group, string $name): void
    {
        try {
            DB::transaction(function () use ($group, $name) {
                $group->update(['name' => $name]);
                $this->ensureGroupTranslations($group);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if (TranslationGroup::where('name', $name)->where('id', '!=', $group->id)->exists()) {
                throw ValidationException::withMessages(['name' => t('admin.group_exists_not_updated')]);
            }
            throw $exception;
        }
        app('translation')->flushCache();
    }

    public function delete(TranslationGroup $group): bool
    {
        $deleted = DB::transaction(function () use ($group): bool {
            $current = TranslationGroup::query()->lockForUpdate()->findOrFail($group->id);
            // No foreign key on translations.group: refuse to orphan existing translations.
            if ($current->key === 'group' || $current->translations()->exists()) {
                return false;
            }
            Translation::query()->where('group', 'group')
                ->where('key', $current->key . '.group')->delete();
            return (bool) $current->delete();
        }, 3);
        if ($deleted) {
            app('translation')->flushCache();
        }
        return $deleted;
    }

    private function ensureGroupTranslations(TranslationGroup $group): void
    {
        foreach (Language::where('is_active', true)->pluck('code') as $lang) {
            Translation::firstOrCreate([
                'group' => 'group',
                'key' => $group->key . '.group',
                'language_code' => $lang,
            ], ['value' => $group->name]);
        }
    }
}
