<?php

namespace App\Services\Admin;

use App\Models\Localization\Language;
use App\Models\Localization\Translation;
use App\Models\Preferences\AssessmentQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentQuestionAdminService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function indexData(array $filters): array
    {
        $query = AssessmentQuestion::query()->withCount('answers');
        if (!empty($filters['type']))
            $query->where('questionnaire_type', $filters['type']);
        if (!empty($filters['version']))
            $query->where('questionnaire_version', $filters['version']);
        if (!empty($filters['q'])) {
            $search = $filters['q'];
            if (!is_string($search)) {
                throw ValidationException::withMessages(['q' => t('preferences.admin.errors.invalid')]);
            }
            $needle = '%' . $search . '%';
            $translatedKeys = Translation::query()->where('value', 'like', $needle)->get(['group', 'key'])
                ->map(fn(Translation $row) => $row->group . '.' . $row->key)->all();
            $query->where(function ($query) use ($needle, $translatedKeys) {
                $query->where('code', 'like', $needle)->orWhere('text', 'like', $needle);
                if ($translatedKeys !== [])
                    $query->orWhereIn('text_key', $translatedKeys);
            });
        }
        return [
            'questions' => $query->orderBy('questionnaire_type')->orderBy('questionnaire_version')->orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString(),
            'types' => AssessmentQuestion::query()->distinct()->orderBy('questionnaire_type')->pluck('questionnaire_type'),
            'versions' => AssessmentQuestion::query()->distinct()->orderBy('questionnaire_version')->pluck('questionnaire_version'),
            'filters' => $filters,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function editData(AssessmentQuestion $question): array
    {
        $question->loadCount('answers');
        $languages = $this->languages($question);
        $options = $question->options ?? [];
        $keys = array_filter(array_merge([$question->text_key], array_column($options, 'label_key')));
        $translations = [];
        foreach (Translation::query()->whereIn('language_code', $languages->pluck('code'))->get() as $row) {
            $fullKey = $row->group . '.' . $row->key;
            if (in_array($fullKey, $keys, true))
                $translations[$fullKey][$row->language_code] = $row->value;
        }
        $questionTexts = [];
        foreach ($languages as $language) {
            $questionTexts[$language->code] = $translations[$question->text_key][$language->code]
                ?? ($language->code === $question->locale ? $question->text : '');
        }
        foreach ($options as &$option) {
            $labelKey = $option['label_key'] ?? '';
            if (!is_string($labelKey)) {
                throw new \LogicException('Expected an assessment option translation key.');
            }
            $option['texts'] = [];
            foreach ($languages as $language) {
                $option['texts'][$language->code] = $translations[$labelKey][$language->code]
                    ?? ($language->code === $question->locale ? ($option['label'] ?? '') : '');
            }
        }
        unset($option);
        return compact('question', 'languages', 'questionTexts', 'options');
    }

    public function update(AssessmentQuestion $question, callable $validate): void
    {
        DB::transaction(function () use ($question, $validate) {
            $record = AssessmentQuestion::query()->whereKey($question->getKey())->lockForUpdate()->firstOrFail();
            $languages = $this->languages($record)->map(static fn(Language $language): string => $language->code)->values()->all();
            $options = $record->options ?? [];
            if (!$record->text_key || count(array_filter(array_column($options, 'label_key'))) !== count($options)) {
                throw ValidationException::withMessages(['question_translations' => t('preferences.admin.errors.missing_keys')]);
            }
            /** @var array{sort_order: int|string|bool|float, question_translations: array<string, string|null>, option_translations?: array<int, array<string, string|null>>|null} $data Validated by the controller callback. */
            $data = $validate($record, $languages, $options);
            $this->saveTranslations($record->text_key, $data['question_translations']);
            foreach ($options as $index => $option) {
                $labelKey = $option['label_key'] ?? null;
                if (!is_string($labelKey) || $labelKey === '') {
                    throw ValidationException::withMessages(['question_translations' => t('preferences.admin.errors.missing_keys')]);
                }
                $values = $data['option_translations'][$index] ?? throw new \LogicException('Missing validated option translations.');
                $this->saveTranslations($labelKey, $values);
            }
            $record->update(['sort_order' => $data['sort_order']]);
        });
        DB::afterCommit(fn() => Cache::forget('translations.cache'));
    }

    /**
     * @return Collection<int, Language>
     */
    private function languages(AssessmentQuestion $question): Collection
    {
        return Language::query()->where(function ($query) use ($question) {
            $query->where('is_active', true)->orWhere('code', $question->locale);
        })->orderBy('code')->get();
    }

    /**
     * @param array<string, string|null> $values
     */
    private function saveTranslations(string $fullKey, array $values): void
    {
        [$group, $key] = explode('.', $fullKey, 2);
        foreach ($values as $locale => $value) {
            $identity = ['group' => $group, 'key' => $key, 'language_code' => $locale];
            if ($value === null || $value === '') {
                Translation::query()->where($identity)->delete();
            } else {
                Translation::updateOrCreate($identity, ['value' => $value]);
            }
        }
    }
}
