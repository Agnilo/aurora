<?php

namespace App\Services;

/** Shares DB-backed validation text between Laravel and the browser. */
final class ValidationLocalization
{
    public const GROUP = 'form_validation';

    public function __construct(private readonly TranslationService $translations)
    {
    }

    public function apply(): void
    {
        $catalog = $this->translations->group(self::GROUP);
        $lines = [];
        foreach ($catalog as $key => $value) {
            if (str_starts_with($key, 'rule.')) {
                $lines['validation.' . substr($key, 5)] = $value;
            }
        }
        foreach ($catalog as $key => $value) {
            if (str_starts_with($key, 'field.') && !str_contains(substr($key, 6), '.')) {
                $lines['validation.attributes.' . substr($key, 6)] = $value;
            }
        }
        if (!$lines) {
            return;
        }

        $translator = app('translator');
        $locale = app()->getLocale();
        $translator->get('validation.required', [], $locale, false);
        $translator->addLines($lines, $locale);
    }

    /**
     * @return array{messages: array<string, string|null>, fields: array<string, string|null>}
     */
    public function browser(): array
    {
        $messages = $fields = [];
        foreach ($this->translations->group(self::GROUP) as $key => $value) {
            if (str_starts_with($key, 'browser.')) {
                $messages[substr($key, 8)] = $value;
            } elseif (str_starts_with($key, 'field.')) {
                $fields[substr($key, 6)] = $value;
            }
        }
        return compact('messages', 'fields');
    }
}
