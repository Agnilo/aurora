<?php

namespace App\Services;

use App\Models\Localization\Translation;
use Illuminate\Support\Facades\Cache;

class TranslationService
{
    protected string $fallback = 'en';
    /** @var array<string, array<string, array<string, string|null>>>|null */
    private ?array $translations = null;

    /** @param array<array-key, mixed> $replace Values are converted to strings by the existing replacement logic. */
    public function get(string $fullKey, array $replace = []): string
    {
        [$group, $key] = $this->splitKey($fullKey);
        $locale = app()->getLocale();
        $cached = $this->cachedTranslations();
        $value = $cached[$locale][$group][$key] ?? null;

        if (!$this->hasValue($value) && $locale !== $this->fallback) {
            $value = $cached[$this->fallback][$group][$key] ?? null;
        }
        if ($value === null || !$this->hasValue($value)) {
            return $fullKey;
        }

        $replacements = [];
        foreach ($replace as $name => $replacement) {
            if ($replacement !== null && !is_scalar($replacement) && !($replacement instanceof \Stringable)) {
                throw new \InvalidArgumentException('Translation replacements must be scalar, null or stringable.');
            }
            $replacements[':' . $name] = (string) $replacement;
        }

        return strtr($value, $replacements);
    }

    /**
     * Bulk access to a DB translation group, with the same fallback as get().
     * @return array<string, string|null>
     */
    public function group(string $group): array
    {
        $cached = $this->cachedTranslations();
        $locale = app()->getLocale();
        $fallback = array_filter($cached[$this->fallback][$group] ?? [], $this->hasValue(...));
        $local = array_filter($cached[$locale][$group] ?? [], $this->hasValue(...));

        return array_replace($fallback, $local);
    }

    private function hasValue(?string $value): bool
    {
        return $value !== null && trim($value) !== '';
    }

    /** @return array{string, string} */
    protected function splitKey(string $fullKey): array
    {
        $parts = explode('.', $fullKey, 2);

        return [$parts[0], $parts[1] ?? $fullKey];
    }

    /** @return array<string, array<string, array<string, string|null>>> */
    protected function cachedTranslations(): array
    {
        return $this->translations ??= Cache::remember('translations.cache', 3600, function () {
            $result = [];
            foreach (Translation::query()->get(['language_code', 'group', 'key', 'value']) as $item) {
                $result[$item->language_code][$item->group][$item->key] = $item->value;
            }
            return $result;
        });
    }

    public function flushCache(): void
    {
        Cache::forget('translations.cache');
        $this->translations = null;
    }
}
