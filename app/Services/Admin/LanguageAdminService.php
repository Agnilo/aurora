<?php

namespace App\Services\Admin;

use App\Models\Localization\Language;
use App\Services\TranslationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LanguageAdminService
{
    /**
     * @param array<string, mixed> $data
     */
    public function save(Language $language, array $data): void
    {
        $data['is_active'] = !empty($data['is_active']);
        $data['is_default'] = !empty($data['is_default']);
        DB::transaction(function () use ($language, $data) {
            // Serialize catalog changes on databases supporting row locks.
            $languages = Language::query()->orderBy('id')->lockForUpdate()->get();
            if ($language->exists) {
                $current = $languages->firstWhere('id', $language->id);
                abort_if($current === null, 404);
                $language->refresh();
                if (($data['code'] ?? $current->code) !== $current->code) {
                    throw ValidationException::withMessages(['code' => __('validation.in', ['attribute' => t('dashboard.language_code')])]);
                }
                $data['code'] = $current->code;
                if ($current->is_default) {
                    $data['is_default'] = true;
                }
            }
            if (!$languages->contains('is_default', true)) {
                $data['is_default'] = true;
            }
            if ($data['is_default'] || in_array($data['code'] ?? null, Language::CORE_CODES, true)) {
                $data['is_active'] = true;
            }
            if ($data['is_default']) {
                Language::query()->when($language->exists, fn($query) => $query->where('id', '!=', $language->id))->update(['is_default' => false]);
            }
            $language->fill($data)->save();
            if (!$language->is_active) {
                DB::table('users')->where('preferred_locale', $language->code)->update([
                    'preferred_locale' => app(\App\Services\LocaleCatalog::class)->defaultCode(),
                ]);
            }
        });
        app(TranslationService::class)->flushCache();
    }

    public function delete(Language $language): bool
    {
        $deleted = DB::transaction(function () use ($language): bool {
            $languages = Language::query()->orderBy('id')->lockForUpdate()->get();
            $current = $languages->firstWhere('id', $language->id);
            if ($current === null || $current->deletionBlockedReason() !== null) {
                return false;
            }
            // Delete only this language’s translations, including old empty rows.
            DB::table('users')->where('preferred_locale', $current->code)->update([
                'preferred_locale' => app(\App\Services\LocaleCatalog::class)->defaultCode(),
            ]);
            $current->translations()->delete();
            return (bool) $current->delete();
        });
        if ($deleted) {
            app(TranslationService::class)->flushCache();
        }
        return $deleted;
    }
}
