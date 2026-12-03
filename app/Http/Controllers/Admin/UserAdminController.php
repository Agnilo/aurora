<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Preferences\UserAssessment;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserAdminController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        $users = User::with('roles')->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function edit(string $locale, User $user): \Illuminate\Contracts\View\View
    {
        return view('admin.users.edit', app(UserAdminService::class)->editData($user, request()->has('assessment'), request()->integer('assessment')));
    }

    public function update(Request $request, string $locale, User $user): \Illuminate\Http\RedirectResponse
    {
        /** @var array{name: string, email: string, roles?: array<array-key, string>} $data Validated by the rules below. */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'roles' => ['sometimes', 'array', 'max:20'],
            'roles.*' => ['required', 'string', 'distinct', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);
        app(UserAdminService::class)->update($user, $data);
        return redirect()->route('admin.users.index', $locale)->with('success', t('dashboard.user_updated'));
    }

    public function updatePreferences(Request $request, string $locale, User $user): \Illuminate\Http\RedirectResponse
    {
        /** @var array{answers: array<array-key, mixed>, player_type_override?: string, gamification_level: string, xp_mode: string, show_streak: string, priority_mode: string, priority_category_ids?: array<array-key, int|string|bool|float>, active_assessment_id: int|string|bool|float} $data */
        $data = $request->validate([
            'answers' => ['required', 'array', 'max:100'],
            'player_type_override' => ['sometimes', 'required', 'string', Rule::in(array_merge(['survey'], UserAssessment::PLAYER_TYPES))],
            'gamification_level' => ['required', Rule::in(['survey', 'hidden', 'subtle', 'prominent'])],
            'xp_mode' => ['required', Rule::in(['survey', 'manual', 'system'])],
            'show_streak' => ['required', Rule::in(['survey', 'show', 'hide'])],
            'priority_mode' => ['required', Rule::in(['survey', 'none', 'custom'])],
            'priority_category_ids' => ['sometimes', 'array'],
            'priority_category_ids.*' => ['required', 'integer', 'distinct', Rule::exists('categories', 'id')],
            'active_assessment_id' => [
                'required',
                'integer',
                Rule::exists('user_assessments', 'id')->where(
                    fn(\Illuminate\Database\Query\Builder $query) => $query->where('user_id', $user->id)->whereNotNull('completed_at')->whereNotNull('scoring_version')->whereNotNull('profile_scores')
                )
            ],
        ]);
        if ($data['priority_mode'] === 'custom' && empty($data['priority_category_ids'])) {
            throw ValidationException::withMessages(['priority_category_ids' => t('admin_user_preferences.select_category')]);
        }
        app(UserAdminService::class)->updatePreferences($user, $data);
        return redirect()->route('admin.users.edit', ['locale' => $locale, 'user' => $user->id])->with('success', t('admin_user_preferences.saved'));
    }
}
