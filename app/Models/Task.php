<?php

namespace App\Models;

use App\Models\Concerns\HasRichDescription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int|null $quantity_target
 * @property string|null $quantity_unit
 * @property int $quantity_step
 * @property int $quantity_progress
 */
class Task extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<self>> */
    use HasFactory;
    use HasRichDescription;

    protected $fillable = [
        'milestone_id',
        'goal_id',
        'user_id',
        'scheduled_on',
        'archived_at',
        'category_id',
        'status_id',
        'type_id',
        'priority_id',
        'title',
        'description',
        'points',
        'manual_points',
        'completed_at',
        'quantity_target',
        'quantity_unit',
        'quantity_step',
        'quantity_progress',
        'is_favorite',
        'is_important',
    ];

    protected $casts = ['completed_at' => 'datetime', 'scheduled_on' => 'date', 'archived_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            if ($task->milestone_id) {
                $task->goal_id = Milestone::findOrFail($task->milestone_id)->goal_id;
            }
            if ($task->goal_id) {
                $goal = Goal::findOrFail($task->goal_id);
                $task->user_id = $goal->user_id;
                if ($task->milestone_id && !$task->completed_at) {
                    $task->category_id = $goal->category_id;
                }
            }
        });
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder<Task> $query
     * @return \Illuminate\Database\Eloquent\Builder<Task>
     */
    public function scopeForGoalProgress($query)
    {
        return $query->where(fn($q) => $q->whereNull('archived_at')->orWhereNotNull('completed_at'));
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder<Task> $query
     * @param User $user
     * @return \Illuminate\Database\Eloquent\Builder<Task>
     */
    public function scopeOwnedBy($query, $user)
    {
        return $query->where('user_id', $user->id);
    }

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

    /** @return BelongsTo<Milestone, $this> */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<TaskStatus, $this> */
    public function status(): BelongsTo
    {
        return $this->belongsTo(TaskStatus::class, 'status_id');
    }

    /** @return BelongsTo<TaskType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TaskType::class, 'type_id');
    }

    /** @return BelongsTo<TaskPriority, $this> */
    public function priority(): BelongsTo
    {
        return $this->belongsTo(TaskPriority::class, 'priority_id');
    }

    /** @return HasOne<PointsLog, $this> */
    public function pointsLog(): HasOne
    {
        return $this->hasOne(PointsLog::class);
    }
}
