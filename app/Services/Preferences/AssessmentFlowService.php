<?php

namespace App\Services\Preferences;

use App\Models\Preferences\AssessmentQuestion;
use App\Models\Preferences\UserAssessment;
use App\Models\Preferences\UserPreference;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AssessmentFlowService
{
    public function __construct(private readonly OnboardingAssessmentService $assessmentService)
    {
    }

    /**
     * @return Collection<int, AssessmentQuestion>
     */
    public function questions(bool $motivationOnly = false): Collection
    {
        return AssessmentQuestion::query()
            ->where('questionnaire_type', UserAssessment::TYPE_ONBOARDING)
            ->where('questionnaire_version', OnboardingAssessmentService::QUESTIONNAIRE_VERSION)
            ->where('locale', OnboardingAssessmentService::SOURCE_LOCALE)
            ->when($motivationOnly, fn($query) => $query->whereNotNull('profile_dimension'))
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @param array<array-key, mixed> $answers
     */
    public function completeOnboarding(User $user, array $answers): UserAssessment
    {
        // Repeated final submissions reuse the existing completed onboarding.
        return DB::transaction(function () use ($user, $answers) {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $completed = $user->assessments()
                ->where('type', UserAssessment::TYPE_ONBOARDING)
                ->where('questionnaire_version', OnboardingAssessmentService::QUESTIONNAIRE_VERSION)
                ->whereNotNull('completed_at')
                ->whereNotNull('recommended_preferences')
                ->latest('id')->first();

            if ($completed) {
                return $completed;
            }

            return $this->assessmentService->complete(
                $user,
                $this->assessmentService->start($user),
                $answers,
                false
            );
        });
    }

    /**
     * @return Collection<int, AssessmentQuestion>
     */
    public function openMotivation(User $user): Collection
    {
        $preference = UserPreference::firstOrCreate(['user_id' => $user->getKey()]);
        $preference->forceFill([
            'motivation_offer_seen_at' => $preference->motivation_offer_seen_at ?? now(),
            'motivation_remind_at' => $preference->motivation_remind_at ?? now()->addDays(2),
        ])->save();

        return $this->questions(true);
    }

    /**
     * @param array<array-key, mixed> $answers
     */
    public function completeMotivation(User $user, array $answers): UserAssessment
    {
        return DB::transaction(function () use ($user, $answers) {
            $assessment = $this->assessmentService->completeMotivation($user, $answers);
            $user->preferences()->update(['motivation_remind_at' => null]);
            return $assessment;
        });
    }

    public function postponeMotivation(User $user): void
    {
        $preference = UserPreference::firstOrCreate(['user_id' => $user->getKey()]);
        if (!app(MotivationProfileService::class)->active($user)) {
            $preference->forceFill([
                'motivation_offer_seen_at' => now(),
                'motivation_remind_at' => now()->addDays(2),
            ])->save();
        }
    }
}
