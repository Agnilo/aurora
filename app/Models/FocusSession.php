<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FocusSession extends Model
{
    protected $fillable = ['user_id', 'task_id', 'category_id', 'task_title', 'mode', 'status', 'active_slot', 'planned_seconds', 'elapsed_seconds', 'running_since', 'started_epoch', 'finished_epoch', 'revision'];
    protected $casts = ['planned_seconds' => 'integer', 'elapsed_seconds' => 'integer', 'running_since' => 'integer', 'started_epoch' => 'integer', 'finished_epoch' => 'integer', 'revision' => 'integer'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function elapsedAt(int $now): int
    {
        return min($this->planned_seconds, $this->elapsed_seconds + ($this->status === 'running' ? max(0, $now - $this->running_since) : 0));
    }
}
