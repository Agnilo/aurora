<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryLevel extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'level',
        'xp',
        'xp_next',
    ];

    protected $casts = [
        'level' => 'integer',
        'xp' => 'integer',
        'xp_next' => 'integer',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getProgressPercentAttribute(): float
    {
        $xp = $this->xp ?? 0;
        $max = $this->xp_next ?? 100;

        if ($max <= 0)
            return 0;

        return max(0, min(100, ($xp / $max) * 100));
    }

    public function getFullSquaresAttribute(): int
    {
        return (int) floor($this->progress_percent / 10);
    }

    public function getPartialFillAttribute(): int
    {
        return (int) round(fmod($this->progress_percent, 10) * 10);
    }

    public function getLevelNameAttribute(): string
    {
        return match (true) {
            $this->level <= 1 => t('gamification.area_level.seed'),
            $this->level <= 2 => t('gamification.area_level.growing'),
            $this->level <= 4 => t('gamification.area_level.stable'),
            default => t('gamification.area_level.thriving'),
        };
    }

}
