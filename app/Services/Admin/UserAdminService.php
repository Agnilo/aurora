<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\User;
use App\Services\Preferences\PreferenceUpdateService;
use App\Services\Preferences\OnboardingAssessmentService;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class UserAdminService
{
    /**
     * @return array<string, mixed>
     */
    public function editData(User $user, bool $hasAssessment, int $assessmentId): array
    {
        $roles = Role::orderBy('name')->get();
        $user->load('preferences');
        $assessments = $this->completedProfiles($user)->get();
        $latest = $assessments->first();
        $activeAssessment = $hasAssessment ? $assessments->firstWhere('id', $assessmentId) : $latest;
        abort_if($hasAssessment && !$activeAssessment, 404);
        $activeAssessment?->load('answers.assessmentQuestion');
        return [
            'user' => $user,
            'roles' => $roles,
            'categories' => Category::orderBy('order')->orderBy('id')->get(),
            'assessments' => $assessments,
            'editable' => $latest !== null && $activeAssessment?->is($latest) === true,
            'activeAssessment' => $activeAssessment,
            'assessmentQuestions' => $activeAssessment ? app(OnboardingAssessmentService::class)->adminQuestions()->sortBy('sort_order') : collect(),
        ];
    }

    /**
     * @param array{name: string, email: string, roles?: array<array-key, string>} $data
     */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            if ($user->isDirty('email'))
                $user->email_verified_at = null;
            $user->save();
            $user->syncRoles($data['roles'] ?? []);
        });
    }

    /**
     * @param array{answers: array<array-key, mixed>, player_type_override?: string, gamification_level: string, xp_mode: string, show_streak: string, priority_mode: string, priority_category_ids?: array<array-key, int|string|bool|float>, active_assessment_id: int|string|bool|float} $data
     */
    public function updatePreferences(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $latest = $this->completedProfiles($user)->lockForUpdate()->first();
            abort_unless($latest && (int) $data['active_assessment_id'] === (int) $latest->id, 409);
            $preferences = $user->preferences()->lockForUpdate()->firstOrCreate([]);
            if (array_key_exists('player_type_override', $data)) {
                $preferences->player_type_override = $data['player_type_override'] === 'survey' ? null : $data['player_type_override'];
            }
            $preferences->active_assessment_id = (int) $data['active_assessment_id'];
            $preferences->save();
            $user->unsetRelation('preferences');
            app(OnboardingAssessmentService::class)->reviseActive($user, (int) $latest->id, $data['answers']);
            app(PreferenceUpdateService::class)->apply($user, $data);
        });
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<\App\Models\Preferences\UserAssessment, User>
     */
    private function completedProfiles(User $user)
    {
        return $user->assessments()->whereNotNull('completed_at')
            ->whereNotNull('profile_scores')->whereNotNull('scoring_version')
            ->orderByDesc('completed_at')->orderByDesc('id');
    }
}
