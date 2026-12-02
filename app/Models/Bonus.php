<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bonus extends Model
{
    protected $fillable = [
        'key',
        'bonus_context_id',
        'label',
        'type',
        'value',
        'streak_days',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'value' => 'float',
    ];

    /** @return HasMany<GoalBonus, $this> */
    public function goals(): HasMany
    {
        return $this->hasMany(GoalBonus::class);
    }

    /** @return BelongsTo<BonusContext, $this> */
    public function bonusContext(): BelongsTo
    {
        return $this->belongsTo(BonusContext::class, 'bonus_context_id');
    }
}
