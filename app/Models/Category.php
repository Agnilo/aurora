<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Localization\Translation;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read string $translated_name
 * @property-read string|null $image_url
 */
class Category extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'name',
        'color',
        'icon',
        'image',
        'max_points',
        'order',
    ];

    /** @return HasMany<Goal, $this> */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** @return HasMany<CategoryLevel, $this> */
    public function categoryLevels(): HasMany
    {
        return $this->hasMany(CategoryLevel::class);
    }

    /** @return HasMany<Translation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'entity_id')
            ->where('entity_type', 'categories.category');
    }

    /**
     * @return string
     */
    public function translatedName()
    {
        $key = "categories.category.{$this->id}.name";
        return t($key, $this->translated_name);
    }

    public function getTranslatedNameAttribute(): string
    {
        $slug = Str::slug($this->name, '_');

        return t("lookup.categories.category.{$slug}", $this->name);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image)
            return null;

        return asset('storage/categories/' . $this->image);
    }
}
