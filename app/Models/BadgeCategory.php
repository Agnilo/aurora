<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BadgeCategory extends Model
{
    protected $fillable = [
        'key',
        'label',
        'active',
    ];

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<Badge, $this> */
    public function badges(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(
            Badge::class,
            'badge_category_id',
            'id'
        );
    }
}
