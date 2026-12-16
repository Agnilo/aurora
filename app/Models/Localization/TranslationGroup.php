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
        return t('group.' . $this->key . '.group', [], $this->name);
    }
}
