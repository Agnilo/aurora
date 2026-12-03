<?php

namespace App\Models\Localization;

use Illuminate\Database\Eloquent\Model;
use App\Models\Localization\Translation;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string|null $display_label Label populated for the admin listing.
 */
class TranslationGroup extends Model
{
    protected $table = 'translation_groups';

    protected $fillable = ['name', 'key'];

    /** @return HasMany<Translation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'group', 'key');
    }

    public function label(): string
    {
        $translation = Translation::where('group', 'group')
            ->where('key', $this->key . '.group')
            ->where('language_code', app()->getLocale())
            ->first(['value']);

        return $translation->value ?? $this->name;
    }
}
