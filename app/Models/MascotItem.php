<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property string $compatibility */
class MascotItem extends Model
{
    public const COMPATIBILITIES = ['female', 'male', 'mixed'];

    protected $attributes = ['compatibility' => 'mixed'];

    protected $fillable = ['slot', 'key', 'translation_key', 'layers', 'hair_base_color', 'hair_colors', 'color', 'compatibility', 'price', 'active', 'sort_order'];

    protected $casts = ['layers' => 'array', 'hair_colors' => 'array', 'price' => 'integer', 'active' => 'boolean'];

    /** @return \Illuminate\Database\Eloquent\Relations\HasMany<UserMascotItem, $this> */
    public function paidPurchases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserMascotItem::class)->where('price_paid', '>', 0);
    }
}
