<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Localization\TranslationGroup;
use App\Services\Admin\TranslationGroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TranslationGroupController extends Controller
{
    public function __construct(private readonly TranslationGroupService $service)
    {
    }

    public function index()
    {
        $groups = TranslationGroup::orderBy('name')->get();
        return view('admin.translation-groups.index', compact('groups'));
    }

    public function create()
    {
        return view('admin.translation-groups.create');
    }

    public function store(Request $request, $locale)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:translation_groups,name',
        ], [
            'name.unique' => t('admin.group_exists_not_created'),
        ]);
        $key = Str::slug($validated['name'], '_');
        Validator::make(['name' => $key], [
            'name' => 'required|string|max:255|unique:translation_groups,key',
        ], [
            'name.unique' => t('admin.group_exists_not_created'),
            'name.required' => t('admin.group_invalid_key'),
        ])->validate();

        $this->service->create($validated['name'], $key);
        return redirect()->route('admin.translation-groups.index', $locale)
            ->with('success', t('admin.group_created'));
    }

    public function edit($locale, TranslationGroup $translation_group)
    {
        return view('admin.translation-groups.edit', ['group' => $translation_group]);
    }

    public function update(Request $request, $locale, TranslationGroup $translation_group)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('translation_groups', 'name')->ignore($translation_group->id)],
        ], [
            'name.unique' => t('admin.group_exists_not_updated'),
        ]);
        $this->service->update($translation_group, $validated['name']);
        return redirect()->route('admin.translation-groups.index', $locale)
            ->with('success', t('admin.group_updated'));
    }

    public function destroy($locale, TranslationGroup $translation_group)
    {
        $this->service->delete($translation_group);
        return redirect()->route('admin.translation-groups.index', $locale)
            ->with('success', t('admin.group_deleted'));
    }
}
