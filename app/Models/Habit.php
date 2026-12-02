<?php

namespace App\Models;

use App\Models\Concerns\HasRichDescription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int|null $quantity_target
 * @property string|null $quantity_unit
 * @property int $quantity_step
 * @property list<int>|null $weekdays
 */
class Habit extends Model
{
    use HasRichDescription;

    protected $guarded = ['id'];
    protected $casts = ['weekdays' => 'array', 'starts_on' => 'date', 'ends_on' => 'date', 'archived_at' => 'datetime'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Goal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<TaskPriority, $this> */
    public function priority(): BelongsTo
    {
        return $this->belongsTo(TaskPriority::class, 'priority_id');
    }

    /** @return HasMany<HabitCompletion, $this> */
    public function completions(): HasMany
    {
        return $this->hasMany(HabitCompletion::class);
    }

    /** @return HasOne<HabitCompletion, $this> */
    public function latestCompletion(): HasOne
    {
        return $this->hasOne(HabitCompletion::class)->ofMany('period_start', 'max');
    }

    public function getCurrentCompletionAttribute(): ?HabitCompletion
    {
        $entry = $this->latestCompletion;
        return $entry?->period_start->toDateString() === $this->period() ? $entry : null;
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone)->startOfDay();
    }

    public function period(): string
    {
        return ($this->frequency === 'weekly' ? $this->today()->startOfWeek(1) : $this->today())->toDateString();
    }

    public function dueToday(): bool
    {
        $today = $this->today();
        return !$this->archived_at && $today->toDateString() >= $this->starts_on->toDateString()
            && (!$this->ends_on || $today->toDateString() <= $this->ends_on->toDateString())
            && ($this->frequency === 'weekly' || in_array($today->dayOfWeekIso, $this->weekdays ?? [], true));
    }
}
