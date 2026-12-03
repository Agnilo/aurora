<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Localization\Translation;
use App\Models\Localization\Language;
use App\Models\Localization\TranslationGroup;
use App\Services\Admin\TranslationAdminService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TranslationAdminController extends Controller
{
    public function __construct(private readonly TranslationAdminService $service)
    {
    }

    public function index(Request $request): \Illuminate\Contracts\View\View
    {
        $languages = Language::where('is_active', true)->get(['code'])->map(static fn(Language $language): string => $language->code)->values();
        $allowedSorts = $languages->map(fn($code) => 'lang_' . $code)->prepend('key')->all();
        $request->validate([
            'group' => 'nullable|string|max:255',
            'search' => 'nullable|string|max:255',
            'page' => 'sometimes|integer|min:1|max:1000000',
            'sort' => ['sometimes', 'string', Rule::in($allowedSorts)],
            'direction' => 'sometimes|string|in:asc,desc',
            'per_page' => ['sometimes', 'integer', Rule::in(TranslationAdminService::PAGE_SIZES)],
        ]);
        return view('admin.translations.index', $this->service->indexData(
            $languages,
            $request->query('group'),
            $request->query('search'),
            $request->query('sort', 'key'),
            $request->query('direction', 'asc'),
            (int) $request->query('per_page', 25),
        ));
    }

    public function create(): \Illuminate\Contracts\View\View
    {
        $languages = Language::where('is_active', true)->get();
        $groups = TranslationGroup::orderBy('name')->get();
        return view('admin.translations.create', compact('languages', 'groups'));
    }

    /**
     * @return array{group: string, key: string, value: array<string, string|null>}
     */
    private function translationData(Request $request): array
    {
        /** @var array{group: string, key: string, value: array<array-key, string|null>} $data */
        $data = $request->validate([
            'group' => 'required|string|max:255|exists:translation_groups,key',
            'key' => 'required|string|max:255',
            'value' => 'required|array',
            'value.*' => 'nullable|string|max:10000',
        ]);
        $values = [];
        foreach ($data['value'] as $language => $value) {
            if (!is_string($language)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['value' => t('admin.unknown_language')]);
            }
            $values[$language] = $value;
        }
        return ['group' => $data['group'], 'key' => $data['key'], 'value' => $values];
    }

    public function store(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        if (!$this->service->create($this->translationData($request))) {
            return back()->withErrors(['group' => t('admin.unknown_group')]);
        }
        return redirect()->route('admin.translations.index', $locale)->with('success', t('admin.translation_created'));
    }

    public function edit(string $locale, string $translationGroup, string $translationKey): \Illuminate\Contracts\View\View
    {
        $items = Translation::where('group', $translationGroup)->where('key', $translationKey)->get();
        abort_if($items->isEmpty(), 404);
        $languages = Language::where('is_active', true)->get();
        $groups = TranslationGroup::orderBy('name')->get();
        $translations = $items->keyBy('language_code');
        $group = $translationGroup;
        return view('admin.translations.edit', compact('translationKey', 'translations', 'languages', 'groups', 'group'));
    }

    public function update(Request $request, string $locale, string $translationGroup, string $translationKey): \Illuminate\Http\RedirectResponse
    {
        $this->service->update($this->translationData($request), $translationGroup, $translationKey);
        return redirect()->route('admin.translations.index', ['locale' => $locale])->with('success', t('admin.translation_updated'));
    }

    public function destroy(string $locale, string $translationGroup, string $translationKey): \Illuminate\Http\RedirectResponse
    {
        $this->service->delete($translationGroup, $translationKey);
        return redirect()->route('admin.translations.index', $locale)->with('success', t('admin.translation_deleted'));
    }

    public function bulkDestroy(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        /** @var array{selected_json: string} $selection */
        $selection = $request->validate(['selected_json' => 'required|string|max:30000|json']);
        $request->merge(['selected' => json_decode($selection['selected_json'], true)]);
        /** @var array{selected: list<int|string|bool|float>, group?: string|null, search?: string|null, sort?: string|null, direction?: string|null, per_page?: int|string|bool|float|null} $data */
        $data = $request->validate([
            'selected' => 'required|array|list|min:1|max:1000',
            'selected.*' => 'required|integer|min:1|distinct',
            'group' => 'nullable|string|max:255',
            'search' => 'nullable|string|max:255',
            'sort' => ['nullable', 'string', Rule::in(Language::where('is_active', true)->get(['code'])->map(static fn(Language $language): string => 'lang_' . $language->code)->prepend('key')->all())],
            'direction' => 'nullable|in:asc,desc',
            'per_page' => ['nullable', 'integer', Rule::in(TranslationAdminService::PAGE_SIZES)],
        ]);
        $selected = array_map(static fn(int|string|bool|float $id): int|string => is_int($id) || is_string($id) ? $id : (int) $id, $data['selected']);
        $count = $this->service->bulkDelete($selected);
        $filters = array_intersect_key($data, array_flip(['group', 'search', 'sort', 'direction', 'per_page']));
        return redirect()->route('admin.translations.index', ['locale' => $locale] + $filters)
            ->with('success', t('admin.bulk_translations_deleted', ['count' => $count]));
    }

    public function export(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open CSV output stream.');
            }
            try {
                $this->service->export($handle);
            } finally {
                fclose($handle);
            }
        }, 'translations_' . date('Y_m_d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $summary = $this->service->import($request->file('file')->getRealPath());
        return back()->with('success', t('admin.import_summary', $summary));
    }
}
