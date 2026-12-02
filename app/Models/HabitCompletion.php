<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $quantity_progress
 */
class HabitCompletion extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['period_start' => 'date', 'completed_at' => 'datetime'];

    /**
     * @param \DateTimeInterface|string|int|float|null $value
     */
    public function setPeriodStartAttribute($value): void
    {
        $this->attributes['period_start'] = \Carbon\Carbon::parse($value)->toDateString();
    }

    /** @return BelongsTo<Habit, $this> */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
