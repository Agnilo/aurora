<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoalBonus extends Model
{
    protected $fillable = [
        'condition_type',
        'condition_value',
        'bonus_xp',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Goal, $this> */
    public function goal(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Bonus, $this> */
    public function bonus(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Bonus::class);
    }
}
