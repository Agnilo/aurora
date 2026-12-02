<?php

namespace App\Services\Admin;

use App\Models\Localization\Language;
use Illuminate\Support\Facades\DB;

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
            if ($language->exists && $language->is_default) {
                $data['is_default'] = true;
            }
            if ($data['is_default']) {
                Language::query()->when($language->exists, fn($query) => $query->where('id', '!=', $language->id))->update(['is_default' => false]);
            }
            $language->fill($data)->save();
        });
    }

    public function delete(Language $language): bool
    {
        if ($language->is_default) {
            return false;
        }
        $language->delete();
        return true;
    }
}
