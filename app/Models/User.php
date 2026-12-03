<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

use App\Models\Preferences\UserAssessment;
use App\Models\Preferences\UserPreference;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property-read UserDetails $details
 * @property-read int $total_xp
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted()
    {
        static::created(function (User $user) {
            $user->gameDetails()->create([
                'level' => 1,
                'xp' => 0,
                'xp_next' => 100,
                'coins' => 0,
                'streak_current' => 0,
                'streak_best' => 0,
                'last_activity_date' => now(),
            ]);

            foreach (Category::all() as $category) {
                $user->categoryLevels()->create([
                    'category_id' => $category->id,
                    'level' => 1,
                    'xp' => 0,
                    'xp_next' => 100,
                ]);
            }
        });
    }

    /** @return HasMany<Goal, $this> */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /** @return HasOne<UserGameDetail, $this> */
    public function gameDetails(): HasOne
    {
        return $this->hasOne(UserGameDetail::class);
    }

    /** @return HasMany<CategoryLevel, $this> */
    public function categoryLevels(): HasMany
    {
        return $this->hasMany(CategoryLevel::class);
    }

    /** @return HasMany<PointsLog, $this> */
    public function pointsLog(): HasMany
    {
        return $this->hasMany(PointsLog::class);
    }

    public function getDetailsAttribute(): UserDetails
    {
        return $this->detailsRelation ?? new UserDetails([
            'user_id' => $this->id,
            'birthdate' => null,
            'gender' => null,
            'description' => null,
            'handle' => null,
        ]);
    }

    /** @return HasOne<UserDetails, $this> */
    public function detailsRelation(): HasOne
    {
        return $this->hasOne(UserDetails::class);
    }

    /** @return BelongsToMany<Badge, $this> */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class)
            ->withPivot('awarded_at')
            ->withTimestamps();
    }

    /** @return HasManyThrough<Milestone, Goal, $this> */
    public function milestones(): HasManyThrough
    {
        return $this->hasManyThrough(
            Milestone::class,
            Goal::class,
            'user_id',
            'goal_id',
            'id',
            'id'
        );
    }

    public function getTotalXpAttribute(): int
    {
        return (int) $this->pointsLog()
            ->whereIn('type', [
                'task_completed',
                'habit_completed',
                'milestone_completed',
                'goal_completed',
                'streak',
            ])
            ->sum('amount');
    }

    /** @return HasMany<UserAssessment, $this> */
    public function assessments(): HasMany
    {
        return $this->hasMany(UserAssessment::class);
    }

    /** @return HasOne<UserPreference, $this> */
    public function preferences(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }
}
