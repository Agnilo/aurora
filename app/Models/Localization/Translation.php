<?php

namespace App\Models\Localization;

use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    protected $fillable = [
        'group',
        'key',
        'language_code',
        'value',
    ];

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Language, $this> */
    public function language(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Language::class, 'language_code', 'code');
    }
}
