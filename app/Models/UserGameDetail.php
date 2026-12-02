<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read float $xp_percent
 */
class UserGameDetail extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<self>> */
    use HasFactory;

    protected $table = 'user_game_details';

    protected $fillable = [
        'user_id',
        'level',
        'max_level',
        'xp',
        'xp_next',
        'coins',
        'streak_current',
        'streak_best',
        'last_activity_date',
    ];

    protected $casts = [
        'level' => 'integer',
        'max_level' => 'integer',
        'xp' => 'integer',
        'xp_next' => 'integer',
        'last_activity_date' => 'date',
    ];

    protected $appends = ['xp_percent'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getXpPercentAttribute(): float
    {
        if ($this->xp_next <= 0) {
            return 0;
        }

        return min(
            100,
            round(($this->xp / $this->xp_next) * 100, 2)
        );
    }
}
