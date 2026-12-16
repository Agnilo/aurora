<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Localization\Language;
use App\Services\Admin\LanguageAdminService;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        $languages = Language::withExists('translations')->orderByDesc('is_default')->orderBy('code')->get();
        return view('admin.languages.index', compact('languages'));
    }

    public function create(): \Illuminate\Contracts\View\View
    {
        return view('admin.languages.create');
    }

    public function store(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        app(LanguageAdminService::class)->save(new Language(), $this->validated($request));
        return redirect()->route('admin.languages.index', $locale)->with('success', t('admin.language_created'));
    }

    public function edit(string $locale, Language $language): \Illuminate\Contracts\View\View
    {
        return view('admin.languages.edit', compact('language'));
    }

    public function update(Request $request, string $locale, Language $language): \Illuminate\Http\RedirectResponse
    {
        app(LanguageAdminService::class)->save($language, $this->validated($request, $language));
        return redirect()->route('admin.languages.index', $locale)->with('success', t('admin.language_updated'));
    }

    public function destroy(string $locale, Language $language): \Illuminate\Http\RedirectResponse
    {
        if (!app(LanguageAdminService::class)->delete($language)) {
            return back()->with('error', t($language->deletionBlockedReason() ?? 'errors.cannot_delete'));
        }
        return back()->with('success', t('admin.language_deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Language $language = null): array
    {
        $code = $request->input('code');
        if (is_string($code)) {
            $code = trim($code);
            // Preserve a previously stored regional code's spelling on edit.
            $request->merge([
                'code' => $language !== null && strcasecmp($code, $language->code) === 0
                    ? $language->code : strtolower($code)
            ]);
        }
        /** @var array<string, mixed> $data Laravel validation returns validated input. */
        $data = $request->validate([
            'code' => 'required|string|max:8|regex:/^[a-z]{2,3}(?:-[A-Za-z]{2})?$/D|unique:languages,code' . ($language ? ',' . $language->id : ''),
            'name' => 'required|string|max:255',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);
        return $data;
    }
}
