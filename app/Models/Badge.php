<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property array<string, mixed>|null $condition
 * @property-read string $translated_name
 * @property-read string $translated_description
 * @property-read \Illuminate\Database\Eloquent\Relations\Pivot|null $pivot
 */
class Badge extends Model
{
    protected $fillable = [
        'badge_category_id',
        'key',
        'name',
        'description',
        'icon_path',
        'condition',
        'active',
    ];

    protected $attributes = ['active' => true];

    protected $casts = [
        'condition' => 'array',
        'active' => 'boolean',
    ];

    public function getTranslatedNameAttribute(): string
    {
        return t('gamification.badge_name.' . Str::slug($this->name, '_'), $this->name);
    }

    public function getTranslatedDescriptionAttribute(): string
    {
        $description = (string) $this->description;

        return $description === '' ? '' : t('gamification.badge_description.' . Str::slug($description, '_'), $description);
    }

    /** @return BelongsTo<BadgeCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BadgeCategory::class, 'badge_category_id', 'id');
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('awarded_at')->withTimestamps();
    }
}
