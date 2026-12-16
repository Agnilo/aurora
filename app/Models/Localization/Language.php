<?php

namespace App\Models\Localization;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    public const CORE_CODES = ['lt', 'en'];

    protected $fillable = [
        'code',
        'name',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function isProtected(): bool
    {
        return $this->is_default || in_array($this->code, self::CORE_CODES, true);
    }

    public function deletionBlockedReason(): ?string
    {
        if ($this->is_default) {
            return 'admin.consistency.cannot_delete_default_language';
        }
        if (in_array($this->code, self::CORE_CODES, true)) {
            return 'admin.language_core_protected';
        }
        return $this->is_active ? 'admin.language_active_protected' : null;
    }

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<Translation, $this> */
    public function translations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Translation::class, 'language_code', 'code');
    }
}
