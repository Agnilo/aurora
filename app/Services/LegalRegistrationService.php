<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LegalRegistrationService
{
    public function enabled(): bool
    {
        return app()->environment('local')
            || (app()->environment('testing') && config('legal.registration_preview') === true);
    }

    /** @return array{locale: string, version: string, terms: string, privacy: string} */
    public function snapshot(string $locale): array
    {
        abort_unless(app(LocaleCatalog::class)->isActive($locale), 404);
        $locale = in_array($locale, ['lt', 'en'], true) ? $locale : 'lt';
        $terms = $this->read($locale, 'terms');
        $privacy = $this->read($locale, 'privacy');
        $version = hash('sha256', json_encode([$locale, $terms, $privacy], JSON_THROW_ON_ERROR));

        return compact('locale', 'version', 'terms', 'privacy');
    }

    /** @param array{locale: string, version: string, terms: string, privacy: string} $snapshot */
    public function validateVersion(array $snapshot, mixed $submitted): void
    {
        if (!is_string($submitted) || !hash_equals($snapshot['version'], $submitted)) {
            throw ValidationException::withMessages(['legal_version' => t('legal.version_changed')]);
        }
    }

    /** @param array{locale: string, version: string, terms: string, privacy: string} $snapshot */
    public function recordPreview(User $user, array $snapshot): void
    {
        // Called inside the account creation transaction. Preserve exact document bytes.
        DB::table('legal_document_versions')->insertOrIgnore([
            'version' => $snapshot['version'],
            'locale' => $snapshot['locale'],
            'terms_markdown' => $snapshot['terms'],
            'privacy_markdown' => $snapshot['privacy'],
            'created_at' => now(),
        ]);
        $id = DB::table('legal_document_versions')->where('version', $snapshot['version'])->value('id');
        if (!is_int($id) && !is_string($id)) {
            throw new \RuntimeException('Legal document snapshot was not stored.');
        }
        DB::table('user_legal_confirmations')->insert([
            'user_id' => $user->id,
            'legal_document_version_id' => $id,
            'is_preview' => true,
            'confirmed_at' => now(),
        ]);
    }

    private function read(string $locale, string $document): string
    {
        $path = base_path("docs/legal/$locale/$document.md");
        abort_unless(is_file($path) && is_readable($path), 503);
        $content = file_get_contents($path);
        abort_if($content === false || trim($content) === '', 503);
        return $content;
    }
}
