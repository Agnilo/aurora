<?php

namespace App\Models\Preferences;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $player_type_override
 * @property string|null $gamification_level
 * @property string|null $xp_mode
 * @property bool|null $show_streak
 * @property list<int>|null $priority_category_ids
 * @property int|null $active_assessment_id
 * @property \Illuminate\Support\Carbon|null $confirmed_at
 * @property \Illuminate\Support\Carbon|null $motivation_remind_at
 */
class UserPreference extends Model
{
    public const XP_MANUAL = 'manual';

    public const XP_SYSTEM = 'system';

    public const GAMIFICATION_HIDDEN = 'hidden';

    public const GAMIFICATION_SUBTLE = 'subtle';

    public const GAMIFICATION_PROMINENT = 'prominent';

    protected $fillable = [
        'user_id',
        'xp_mode',
        'gamification_level',
        'show_streak',
        'priority_category_ids',
        'confirmed_at',
        'onboarding_completed_at',
        'motivation_offer_seen_at',
        'motivation_remind_at',
    ];

    protected function casts(): array
    {
        return [
            'show_streak' => 'boolean',
            'priority_category_ids' => 'array',
            'confirmed_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'motivation_offer_seen_at' => 'datetime',
            'motivation_remind_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<UserAssessment, $this> */
    public function activeAssessment(): BelongsTo
    {
        return $this->belongsTo(UserAssessment::class, 'active_assessment_id');
    }
}
