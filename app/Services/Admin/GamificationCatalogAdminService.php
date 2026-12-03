<?php

namespace App\Services\Admin;

use App\Models\{BadgeCategory, Bonus, BonusContext};
use App\Models\Localization\{Language, Translation};
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class GamificationCatalogAdminService
{
    /**
     * @param array<string, mixed> $data
     */
    public function saveBonus(array $data, string $locale, ?Bonus $bonus = null): void
    {
        DB::transaction(function () use ($data, $locale, $bonus) {
            $contextId = $data['bonus_context_id'] ?? null;
            $label = $data['label'] ?? null;
            if (!is_scalar($contextId) || !is_string($label)) {
                throw new \LogicException('Expected validated bonus context and label.');
            }
            $context = BonusContext::findOrFail((int) $contextId);
            $key = $bonus->key ?? ($context->key . '_' . Str::slug($label, '_'));
            if ($context->key === 'streak') {
                $streakDays = $data['streak_days'] ?? null;
                if (!is_scalar($streakDays)) {
                    throw ValidationException::withMessages(['streak_days' => t('security.streak_days_required')]);
                }
                $key = 'streak_' . (string) $streakDays;
            }
            $unique = Rule::unique('bonuses', 'key');
            if ($bonus)
                $unique->ignore($bonus->id);
            Validator::make(['key' => $key], ['key' => ['required', 'string', 'max:255', $unique]])->validate();
            $attributes = [
                'key' => $key,
                'bonus_context_id' => $context->id,
                'label' => $key,
                'value' => $data['value'],
                'streak_days' => $data['streak_days'] ?? null,
                'active' => $data['active'],
            ];
            if ($bonus) {
                $bonus->update($attributes);
            } else {
                Bonus::create($attributes + ['type' => $data['type']]);
            }
            $this->saveLabel('bonus.' . $key, $locale, $label, !$bonus);
        });
        app('translation')->flushCache();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function saveContext(array $data, string $locale, ?BonusContext $context = null): void
    {
        DB::transaction(function () use ($data, $locale, $context) {
            $label = $data['label'] ?? null;
            if (!is_string($label)) {
                throw new \LogicException('Expected validated bonus context label.');
            }
            $attributes = ['description' => $data['description'] ?? null, 'active' => $data['active']];
            if ($context) {
                $context->update($attributes);
                $key = $context->label;
            } else {
                $key = Str::slug($label, '_');
                Validator::make(['key' => $key], ['key' => 'required|string|max:255|unique:bonus_contexts,key'])->validate();
                BonusContext::create($attributes + ['key' => $key, 'label' => $key]);
            }
            $this->saveLabel($key, $locale, $label, !$context);
        });
        app('translation')->flushCache();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function saveBadgeCategory(array $data, string $locale, ?BadgeCategory $category = null): void
    {
        DB::transaction(function () use ($data, $locale, $category) {
            $label = $data['label'] ?? null;
            if (!is_string($label)) {
                throw new \LogicException('Expected validated badge category label.');
            }
            if ($category) {
                $category->update(['active' => $data['active']]);
                $translationKey = $category->label;
            } else {
                $key = Str::slug($label, '_');
                Validator::make(['key' => $key], ['key' => 'required|string|max:255|unique:badge_categories,key'])->validate();
                $translationKey = 'badge_category.' . $key;
                BadgeCategory::create(['key' => $key, 'label' => $translationKey, 'active' => $data['active']]);
            }
            $this->saveLabel($translationKey, $locale, $label, !$category);
        });
        app('translation')->flushCache();
    }

    public function deleteBadgeCategory(BadgeCategory $category): bool
    {
        return DB::transaction(function () use ($category) {
            $record = BadgeCategory::query()->lockForUpdate()->findOrFail($category->id);
            if ($record->badges()->exists())
                return false;
            $record->delete();
            return true;
        });
    }

    private function saveLabel(string $key, string $locale, string $label, bool $creating): void
    {
        $identity = ['group' => 'gamification', 'key' => $key, 'language_code' => $locale];
        if ($creating) {
            Translation::create($identity + ['value' => $label]);
        } else {
            Translation::updateOrCreate($identity, ['value' => $label]);
        }
        $defaultLocale = config('app.fallback_locale', 'lt');
        if ($locale === $defaultLocale) {
            foreach (Language::where('is_active', true)->pluck('code') as $language) {
                if ($language === $defaultLocale)
                    continue;
                Translation::firstOrCreate(['group' => 'gamification', 'key' => $key, 'language_code' => $language], ['value' => $label]);
            }
        }
    }
}
