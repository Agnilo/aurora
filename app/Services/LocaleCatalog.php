<?php

namespace App\Services;

use App\Models\Localization\Language;
use App\Models\User;

/** The active language catalogue is owned by the database, not the URL dictionary. */
final class LocaleCatalog
{
    /** @return list<string> */
    public function activeCodes(): array
    {
        $codes = Language::query()->where('is_active', true)->orderBy('code')->get(['code'])
            ->map(static fn(Language $language): string => $language->code)->all();
        // Core locales are protected by the administrator service. Keep bootstrap/test
        // installations usable even before the initial catalogue has been seeded.
        return array_values(array_unique([...Language::CORE_CODES, ...$codes]));
    }

    public function isActive(mixed $code): bool
    {
        return is_string($code) && in_array($code, $this->activeCodes(), true);
    }

    public function defaultCode(): string
    {
        $default = Language::query()->where('is_default', true)->where('is_active', true)->orderBy('id')->first(['code']);
        return $default->code ?? 'lt';
    }

    public function resolve(mixed $code): string
    {
        return is_string($code) && $this->isActive($code) ? $code : $this->defaultCode();
    }

    public function preferredFor(User $user): ?string
    {
        $code = $user->getAttribute('preferred_locale');
        return is_string($code) && $code !== '' ? $this->resolve($code) : null;
    }

    public function remember(User $user, string $locale): void
    {
        $locale = $this->resolve($locale);
        if ($user->getAttribute('preferred_locale') !== $locale) {
            $user->forceFill(['preferred_locale' => $locale])->save();
        }
    }
}
