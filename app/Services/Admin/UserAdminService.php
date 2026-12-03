<?php

namespace App\Services\Admin;

use App\Models\Category;
use App\Models\Preferences\UserPreference;
use App\Models\User;
use App\Services\TaskXpService;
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
            $taskXp = app(TaskXpService::class);
            $previousMode = $taskXp->mode($user);
            $preferences = $user->preferences()->lockForUpdate()->firstOrCreate([]);
            $nextChoice = $data['xp_mode'] === 'survey' ? null : $data['xp_mode'];
            if ($previousMode === UserPreference::XP_MANUAL && $nextChoice === UserPreference::XP_SYSTEM) {
                $taskXp->rememberManualPoints($user);
            }
            if (array_key_exists('player_type_override', $data)) {
                $preferences->player_type_override = $data['player_type_override'] === 'survey' ? null : $data['player_type_override'];
            }
            $preferences->gamification_level = $data['gamification_level'] === 'survey' ? null : $data['gamification_level'];
            $preferences->xp_mode = $nextChoice;
            $preferences->show_streak = match ($data['show_streak']) {
                'show' => true, 'hide' => false, default => null,
            };
            $preferences->priority_category_ids = match ($data['priority_mode']) {
                'survey' => null, 'none' => [],
                'custom' => array_values(array_map(static fn(int|string|bool|float $id): int => (int) $id, $data['priority_category_ids'] ?? throw new \LogicException('Missing validated priority categories.'))),
                default => throw new \InvalidArgumentException('Invalid priority mode.'),
            };
            $preferences->active_assessment_id = (int) $data['active_assessment_id'];
            $preferences->confirmed_at = $preferences->gamification_level !== null
                || $preferences->xp_mode !== null || $preferences->show_streak !== null
                || $preferences->priority_category_ids !== null || $preferences->player_type_override !== null ? now() : null;
            $preferences->save();
            app(OnboardingAssessmentService::class)->reviseActive($user, (int) $latest->id, $data['answers']);
            $user->unsetRelation('preferences');
            $currentMode = $taskXp->mode($user);
            if ($previousMode === UserPreference::XP_MANUAL && $currentMode === UserPreference::XP_SYSTEM && $nextChoice !== UserPreference::XP_SYSTEM) {
                $taskXp->rememberManualPoints($user);
            }
            if ($currentMode === UserPreference::XP_SYSTEM) {
                $taskXp->syncOpenTasks($user);
            } elseif ($previousMode === UserPreference::XP_SYSTEM) {
                $taskXp->restoreManualPoints($user);
            }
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
