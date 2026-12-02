<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Localization\Language;
use App\Services\Admin\LookupAdminService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LookupAdminController extends Controller
{
    public function __construct(private readonly LookupAdminService $service)
    {
    }

    public function index(Request $request): \Illuminate\Contracts\View\View
    {
        $request->validate(['section' => ['sometimes', 'string', Rule::in(array_keys(LookupAdminService::SECTIONS))]]);
        return view('admin.lookups.index', $this->service->listing($request->get('section', 'goals')));
    }

    public function create(string $locale, string $section, string $type): \Illuminate\Contracts\View\View
    {
        $def = $this->service->resolveBlock($section, $type);
        return view('admin.lookups.create', [
            'section' => $section,
            'type' => $type,
            'title' => t($def['title']),
            'languages' => Language::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request, string $locale, string $section, string $type): \Illuminate\Http\RedirectResponse
    {
        $this->service->resolveBlock($section, $type);
        $data = $this->validated($request);
        $mainValue = $data['value'][app()->getLocale()] ?? null;
        if (!$mainValue)
            return back()->withErrors(['value' => t('lookup.main_value_required')]);
        $this->service->create($section, $type, $data, $mainValue);
        return redirect()->route('admin.lookups.index', ['locale' => $locale, 'section' => $section])->with('success', t('lookup.created'));
    }

    public function edit(string $locale, string $section, string $type, int $id): \Illuminate\Contracts\View\View
    {
        return view('admin.lookups.edit', $this->service->editData($section, $type, $id));
    }

    public function update(Request $request, string $locale, string $section, string $type, int $id): \Illuminate\Http\RedirectResponse
    {
        $this->service->resolveBlock($section, $type);
        $this->service->update($section, $type, $id, $this->validated($request));
        return redirect()->route('admin.lookups.index', ['locale' => $locale, 'section' => $section])->with('success', t('lookup.updated'));
    }

    public function destroy(string $locale, string $section, string $type, int $id): \Illuminate\Http\RedirectResponse
    {
        $this->service->delete($section, $type, $id);
        return redirect()->route('admin.lookups.index', ['locale' => $locale, 'section' => $section])->with('success', t('lookup.deleted'));
    }

    public function reorder(Request $request, string $locale, string $section, string $type): \Illuminate\Http\JsonResponse
    {
        $def = $this->service->resolveBlock($section, $type);
        $data = $request->validate([
            'order' => ['required', 'array', 'max:1000'],
            'order.*' => ['required', 'array:id,order'],
            'order.*.id' => ['required', 'integer', 'distinct', Rule::exists($def['table'], 'id')],
            'order.*.order' => ['required', 'integer', 'min:0', 'max:65535', 'distinct'],
        ]);
        $this->service->reorder($section, $type, $data['order']);
        return response()->json(['success' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $languages = Language::where('is_active', true)->pluck('code')->all();
        return $request->validate([
            'value' => ['required', 'array:' . implode(',', $languages)],
            'value.*' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'color_hex' => ['nullable', 'string', 'regex:/^#?[0-9a-fA-F]{6}$/D'],
            'icon' => ['nullable', 'string', 'max:80', 'regex:/^(?:_custom|[a-z][a-z0-9-]*)$/D'],
            'icon_custom' => ['required_if:icon,_custom', 'nullable', 'string', 'max:80', 'regex:/^[a-z][a-z0-9-]*$/D'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);
    }
}
