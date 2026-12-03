<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\UserDetails;
use App\Services\Preferences\StreakVisibilityService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    /**
     * @return array<string, mixed>
     */
    public function privatePage(User $user, string $activeTab): array
    {
        $game = $user->gameDetails ?? (object) [
            'level' => 1,
            'xp' => 0,
            'xp_next' => 100,
            'coins' => 0,
            'streak_current' => 0,
            'streak_best' => 0,
            'last_activity_date' => null,
        ];
        $details = $user->details;
        $data = compact('user', 'game', 'details', 'activeTab');

        if ($activeTab !== 'badges') {
            $types = $activeTab === 'details'
                ? ['task_completed']
                : ['task_completed', 'milestone_completed', 'goal_completed'];
            $data['totalPoints'] = $user->pointsLog()->whereIn('type', $types)->sum('amount');
        }

        return $data;
    }

    /**
     * @param array{name: string, email?: string|null, birthdate?: string|int|float|null, gender?: string|null, description?: string|null, handle?: string|null} $data
     */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->name = $data['name'];
            if (!empty($data['email'])) {
                $user->email = $data['email'];
            }
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();

            $details = $user->details;
            $details->user_id = $user->id;
            $details->fill([
                'birthdate' => ($data['birthdate'] ?? null) ?: null,
                'gender' => ($data['gender'] ?? null) ?: null,
                'description' => ($data['description'] ?? null) ?: null,
                'handle' => ($data['handle'] ?? null) ?: null,
            ]);
            $details->save();
        });
    }

    public function updateAvatar(User $user, ?UploadedFile $avatar, bool $remove): void
    {
        $details = $user->details;
        $oldAvatar = $details->avatar;

        if ($remove) {
            $details->avatar = null;
            $details->save();
            if ($oldAvatar) {
                Storage::disk('public')->delete($oldAvatar);
            }
            return;
        }

        if (!$avatar) {
            return;
        }

        $path = $avatar->store('avatars', 'public');
        abort_if($path === false, 500);
        try {
            $details->avatar = $path;
            $details->save();
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
        if ($oldAvatar && $oldAvatar !== $path) {
            Storage::disk('public')->delete($oldAvatar);
        }
    }

    public function updateCover(User $user, ?UploadedFile $cover): void
    {
        if (!$cover) {
            return;
        }
        $details = $user->details;
        $oldCover = $details->cover;
        $path = $cover->store('covers', 'public');
        abort_if($path === false, 500);
        try {
            $details->cover = $path;
            $details->save();
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
        if ($oldCover && $oldCover !== $path && Storage::disk('public')->exists($oldCover)) {
            Storage::disk('public')->delete($oldCover);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function privateBadges(User $user, StreakVisibilityService $streakVisibility): array
    {
        return $this->privatePage($user, 'badges') + [
            'badges' => $user->badges()->with('category')->when(
                !$streakVisibility->visible($user),
                fn($query) => $query->whereDoesntHave('category', fn($category) => $category->where('key', 'streak'))
            )->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function publicPage(User $user, StreakVisibilityService $streakVisibility): array
    {
        GamificationService::syncStreakState($user);
        $showStreak = $streakVisibility->visible($user);
        $user->load([
            'detailsRelation',
            'gameDetails',
            'badges' => fn($query) => $query->with('category')->when(
                !$showStreak,
                fn($query) => $query->whereDoesntHave('category', fn($category) => $category->where('key', 'streak'))
            ),
        ]);
        // Joining the community is voluntary; a permanent personal badge must not disclose it publicly.
        $user->setRelation('badges', $user->badges->reject(fn($badge) => $badge->category?->key === 'general'
            && BadgeRules::event($badge->condition) === 'community_joined')->values());
        $stats = [
            'total_xp' => $user->pointsLog()->sum('amount'),
            'goals_completed' => $user->goals()->where('is_completed', true)->count(),
            'goals_total' => $user->goals()->count(),
            'milestones_completed' => $user->milestones()->where('milestones.is_completed', true)->count(),
            'milestones_total' => $user->milestones()->count(),
            'tasks_completed' => Task::whereNotNull('completed_at')->ownedBy($user)->count(),
            'tasks_total' => Task::ownedBy($user)->count(),
        ];
        return compact('user', 'stats', 'showStreak');
    }

    public function participates(User $user): bool
    {
        return DB::table('community_participants')->where('user_id', $user->id)->exists();
    }

    public function setParticipation(User $user, bool $participate): void
    {
        DB::transaction(function () use ($user, $participate) {
            if ($participate) {
                DB::table('community_participants')->insertOrIgnore(['user_id' => $user->id, 'joined_at' => now()]);
                BadgeAwardingService::check($user, 'general');
            } else {
                DB::table('community_participants')->where('user_id', $user->id)->delete();
            }
        });
    }
}
