<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PersonalDataExportService
{
    /** @return array<string, mixed> */
    public function export(User $user): array
    {
        $id = $user->id;
        return DB::transaction(function () use ($user, $id): array {
            $data = [
                'format_version' => 1,
                'exported_at' => now()->toIso8601String(),
                'account' => DB::table('users')->where('id', $id)->first(['id', 'name', 'email', 'email_verified_at', 'preferred_locale', 'created_at', 'updated_at']),
            ];
            // Fixed list of application-owned tables; never export credentials, caches or sessions.
            foreach ([
                'user_details',
                'user_preferences',
                'goals',
                'tasks',
                'habits',
                'user_assessments',
                'user_game_details',
                'category_levels',
                'points_log',
                'user_coin_awards',
                'user_streaks',
                'badge_user',
                'user_mascots',
                'user_mascot_items',
                'community_participants',
                'focus_preferences',
                'focus_sessions',
                'notification_preferences',
                'interaction_preferences',
                'interaction_buckets',
                'weekly_reflections',
                'aggregate_statistics_consents',
                'user_legal_confirmations',
            ] as $table) {
                $data[$table] = DB::table($table)->where('user_id', $id)->get()->all();
            }
            // Explicit allowlist: never include refresh_token, even encrypted.
            $data['google_calendar_connections'] = DB::table('google_calendar_connections')
                ->where('user_id', $id)
                ->get([
                    'user_id',
                    'calendar_id',
                    'auto_sync',
                    'auto_sync_status',
                    'auto_sync_at',
                    'sync_habits',
                    'sync_tasks',
                    'sync_goals',
                    'sync_milestones',
                    'created_at',
                    'updated_at'
                ])
                ->all();
            $data['milestones'] = DB::table('milestones')->whereIn('goal_id', DB::table('goals')->where('user_id', $id)->select('id'))->get()->all();
            $data['habit_completions'] = DB::table('habit_completions')->whereIn('habit_id', DB::table('habits')->where('user_id', $id)->select('id'))->get()->all();
            $data['user_assessment_answers'] = DB::table('user_assessment_answers')->whereIn('user_assessment_id', DB::table('user_assessments')->where('user_id', $id)->select('id'))->get()->all();
            $data['notifications'] = DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $id)->get()->all();
            $data['legal_document_versions'] = DB::table('legal_document_versions')->whereIn('id', DB::table('user_legal_confirmations')->where('user_id', $id)->select('legal_document_version_id'))->get()->all();
            $data['roles'] = $user->getRoleNames()->all();
            $data['profile_media'] = $this->media($user);
            return $data;
        });
    }

    /** @return array<string, array{path: string, encoding: string, content: string|null, available: bool}> */
    private function media(User $user): array
    {
        $result = [];
        $details = $user->detailsRelation()->first();
        $disk = Storage::disk('profile-media');
        foreach (['avatar' => 'avatars', 'cover' => 'covers'] as $field => $directory) {
            $path = $details?->getAttribute($field);
            if (!is_string($path) || preg_match('~^' . $directory . '/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$~D', $path) !== 1) {
                continue;
            }
            $bytes = $disk->exists($path) ? $disk->get($path) : null;
            $result[$field] = [
                'path' => $path,
                'encoding' => 'base64',
                'content' => is_string($bytes) ? base64_encode($bytes) : null,
                'available' => is_string($bytes),
            ];
        }
        return $result;
    }
}
