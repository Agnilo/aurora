<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BonusContext extends Model
{
    protected $fillable = [
        'key',
        'label',
        'description',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<Bonus, $this> */
    public function bonuses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Bonus::class);
    }

}
