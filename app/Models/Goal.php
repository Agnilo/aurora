<?php

namespace App\Models;

use App\Models\Concerns\HasRichDescription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goal extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<self>> */
    use HasFactory;
    use HasRichDescription;

    protected $fillable = [
        'user_id',
        'category_id',
        'status_id',
        'type_id',
        'priority_id',
        'title',
        'description',
        'color',
        'deadline',
        'start_date',
        'end_date',
        'progress',
        'is_completed',
        'is_favorite',
        'is_important',
        'visibility',
        'reminder_date',
        'tags',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'is_favorite' => 'boolean',
        'is_important' => 'boolean',
        'reminder_date' => 'datetime',
        'tags' => 'array',
        'deadline' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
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

    /** @return BelongsTo<GoalPriority, $this> */
    public function priority(): BelongsTo
    {
        return $this->belongsTo(GoalPriority::class, 'priority_id');
    }

    /** @return BelongsTo<GoalStatus, $this> */
    public function status(): BelongsTo
    {
        return $this->belongsTo(GoalStatus::class, 'status_id');
    }

    /** @return BelongsTo<GoalType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(GoalType::class, 'type_id');
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** @return HasMany<Task, $this> */
    public function directTasks(): HasMany
    {
        return $this->hasMany(Task::class)->whereNull('milestone_id');
    }

    /** @return HasMany<Habit, $this> */
    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    /** @return HasMany<Milestone, $this> */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    public function recalculateProgress(): ?int
    {
        \App\Services\GamificationService::recalcGoalProgress($this);
        return $this->progress;
    }
}
