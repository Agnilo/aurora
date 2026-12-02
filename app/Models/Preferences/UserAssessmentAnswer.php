<?php

namespace App\Models\Preferences;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|int|list<int|string>|null $value JSON-cast questionnaire answer.
 */
class UserAssessmentAnswer extends Model
{
    protected $fillable = [
        'user_assessment_id',
        'assessment_question_id',
        'value',
        'position',
        'answered_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
            'position' => 'integer',
            'answered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<UserAssessment, $this> */
    public function userAssessment(): BelongsTo
    {
        return $this->belongsTo(UserAssessment::class);
    }

    /** @return BelongsTo<AssessmentQuestion, $this> */
    public function assessmentQuestion(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class);
    }
}
