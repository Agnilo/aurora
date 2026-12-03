<?php

namespace App\Http\Controllers\Admin\Preferences;

use App\Http\Controllers\Controller;
use App\Models\Preferences\AssessmentQuestion;
use App\Services\Admin\AssessmentQuestionAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentQuestionAdminController extends Controller
{
    public function index(Request $request, string $locale): View
    {
        /** @var array{q?: string|null, type?: string|null, version?: string|null} $filters Validated by the rules below. */
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'max:32'],
            'version' => ['nullable', 'string', 'max:32'],
        ], $this->messages());
        return view('admin.preferences.questions.index', app(AssessmentQuestionAdminService::class)->indexData($filters));
    }

    public function edit(string $locale, AssessmentQuestion $question): View
    {
        return view('admin.preferences.questions.edit', app(AssessmentQuestionAdminService::class)->editData($question));
    }

    public function update(Request $request, string $locale, AssessmentQuestion $question): RedirectResponse
    {
        app(AssessmentQuestionAdminService::class)->update($question, function (AssessmentQuestion $record, array $languages, array $options) use ($request) {
            /** @var list<string> $languages Language codes supplied by AssessmentQuestionAdminService. */
            $languageRule = 'array:' . implode(',', $languages);
            $rules = [
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'question_translations' => ['required', $languageRule],
                'option_translations' => [count($options) ? 'required' : 'nullable', 'array', 'size:' . count($options)],
            ];
            foreach (['code', 'text', 'text_key', 'options', 'answer_type', 'profile_dimension', 'questionnaire_type', 'questionnaire_version', 'locale', 'is_required'] as $field) {
                $rules[$field] = ['prohibited'];
            }
            foreach ($languages as $language) {
                $rules['question_translations.' . $language] = [$language === $record->locale ? 'required' : 'nullable', 'string', 'max:5000'];
            }
            foreach ($options as $index => $option) {
                $rules['option_translations.' . $index] = ['required', $languageRule];
                foreach ($languages as $language) {
                    $rules['option_translations.' . $index . '.' . $language] = [$language === $record->locale ? 'required' : 'nullable', 'string', 'max:3000'];
                }
            }
            return $request->validate($rules, $this->messages());
        });
        return redirect()->route('admin.preferences.questions.edit', ['locale' => $locale, 'question' => $question])->with('success', t('preferences.admin.saved'));
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'required' => t('preferences.admin.errors.required'),
            'string' => t('preferences.admin.errors.invalid'),
            'integer' => t('preferences.admin.errors.invalid'),
            'min' => t('preferences.admin.errors.invalid'),
            'max' => t('preferences.admin.errors.too_long'),
            'array' => t('preferences.admin.errors.invalid'),
            'size' => t('preferences.admin.errors.invalid'),
            'prohibited' => t('preferences.admin.errors.protected'),
        ];
    }
}
