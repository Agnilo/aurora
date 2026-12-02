<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class XpRule extends Model
{
    protected $fillable = [
        'key',
        'label',
        'xp',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Category, $this> */
    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
