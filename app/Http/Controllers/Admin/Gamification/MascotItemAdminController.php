<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\Admin\GamificationStatisticsService;
use App\Models\MascotItem;
use App\Models\Localization\Language;
use App\Services\Admin\MascotItemAdminService;
use App\Services\MascotHairColors;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MascotItemAdminController extends Controller
{
    public function __construct(private readonly MascotItemAdminService $service)
    {
    }

    public function index(Request $request): \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
    {
        /** @var array<string, mixed> $data Validated by the rules below. */
        $data = $request->validate([
            'slot' => ['nullable', Rule::in(array_keys(MascotItemAdminService::SLOTS))],
            'status' => ['nullable', Rule::in(['published', 'draft'])],
            'compatibility' => ['nullable', Rule::in(MascotItem::COMPATIBILITIES)],
            'per_page' => ['nullable', 'integer', Rule::in([24, 48, 100])],
        ]);
        $items = $this->service->listing($data);
        if ($items->currentPage() > $items->lastPage()) {
            return redirect()->route('admin.gamification.mascot-items.index', array_merge(
                $request->only('slot', 'status', 'compatibility', 'per_page'),
                ['locale' => app()->getLocale(), 'page' => $items->lastPage()]
            ));
        }
        $usedIds = $this->service->usedItemIds(collect($items->items()));
        return view('admin.gamification.mascot-items.index', compact('items', 'usedIds') + ['stats' => app(GamificationStatisticsService::class)->mascot()]);
    }

    public function create(): \Illuminate\Contracts\View\View
    {
        $item = new MascotItem(['slot' => 'hair', 'price' => 0, 'active' => false, 'sort_order' => 100]);
        return view('admin.gamification.mascot-items.edit', $this->service->formData($item));
    }

    public function edit(string $locale, MascotItem $mascot_item): \Illuminate\Contracts\View\View
    {
        abort_unless(isset(MascotItemAdminService::SLOTS[$mascot_item->slot]), 404);
        return view('admin.gamification.mascot-items.edit', $this->service->formData($mascot_item));
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        return $this->save($request, new MascotItem());
    }

    public function update(Request $request, string $locale, MascotItem $mascot_item): \Illuminate\Http\RedirectResponse
    {
        abort_unless(isset(MascotItemAdminService::SLOTS[$mascot_item->slot]), 404);
        return $this->save($request, $mascot_item);
    }

    public function bulk(Request $request): \Illuminate\Http\RedirectResponse
    {
        /** @var array{ids: array<array-key, int|string|bool|float>, action: string, price?: int|string|bool|float, compatibility?: string} $data Validated by the rules below. */
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:mascot_items,id'],
            'action' => ['required', Rule::in(['publish', 'draft', 'price', 'delete', 'compatibility'])],
            'price' => ['exclude_unless:action,price', 'required', 'integer', 'between:0,1000000'],
            'compatibility' => ['exclude_unless:action,compatibility', 'required', 'string', Rule::in(MascotItem::COMPATIBILITIES)],
        ], ['required' => t('mascot.admin.required'), 'array' => t('mascot.admin.invalid_value'), 'min' => t('mascot.admin.invalid_value'), 'max' => t('mascot.admin.invalid_value'), 'integer' => t('mascot.admin.invalid_value'), 'distinct' => t('mascot.admin.invalid_value'), 'exists' => t('mascot.admin.invalid_value'), 'in' => t('mascot.admin.invalid_value'), 'between' => t('mascot.admin.invalid_value')]);
        $ids = array_map(static fn(int|string|bool|float $id): int|string => is_int($id) || is_string($id) ? $id : (int) $id, $data['ids']);
        $this->service->applyAction($ids, $data['action'], isset($data['price']) ? (int) $data['price'] : null, $data['compatibility'] ?? null);
        return back()->with('success', t('mascot.admin.bulk_done') . ' (' . count($data['ids']) . ')');
    }

    public function destroy(string $locale, MascotItem $mascot_item): \Illuminate\Http\RedirectResponse
    {
        $this->service->applyAction([$mascot_item->id], 'delete', null);
        return redirect()->route('admin.gamification.mascot-items.index', ['locale' => $locale])->with('success', t('mascot.admin.bulk_done'));
    }

    private function save(Request $request, MascotItem $item): \Illuminate\Http\RedirectResponse
    {
        $pngRules = ['nullable', 'file', 'mimetypes:image/png', 'max:5120', 'dimensions:width=1254,height=1254'];
        $rules = [
            'slot' => ['required', Rule::in($item->exists ? [$item->slot] : array_keys(MascotItemAdminService::SLOTS))],
            'compatibility' => ['sometimes', 'required', 'string', Rule::in(MascotItem::COMPATIBILITIES)],
            'price' => ['required', 'integer', 'between:0,1000000'],
            'sort_order' => ['required', 'integer', 'between:0,1000000'],
            'active' => ['required', 'boolean'],
            'hair_base_color' => ['exclude_unless:slot,hair', 'required', 'string', Rule::in(array_keys(MascotHairColors::PALETTE))],
        ];
        foreach (MascotItemAdminService::languageCodes() as $code) {
            $rules['name_' . $code] = [in_array($code, Language::CORE_CODES, true) ? 'required' : 'nullable', 'string', 'max:120'];
        }
        foreach (MascotItemAdminService::SLOTS as $layers) {
            foreach ($layers as $layer)
                $rules[$layer] = $pngRules;
        }
        foreach (array_keys(MascotHairColors::PALETTE) as $color) {
            foreach (['back', 'front'] as $side) {
                $rules['hair-color-' . $color . '-' . $side] = ['exclude_unless:slot,hair', ...$pngRules];
            }
        }
        /** @var array<string, mixed> $data Validated by the rules below. */
        $data = $request->validate($rules, [
            'required' => t('mascot.admin.required'),
            'max' => t('mascot.admin.invalid_value'),
            'file' => t('mascot.admin.invalid_png'),
            'mimetypes' => t('mascot.admin.invalid_png'),
            'dimensions' => t('mascot.admin.invalid_png'),
            'integer' => t('mascot.admin.invalid_value'),
            'between' => t('mascot.admin.invalid_value'),
            'in' => t('mascot.admin.invalid_value'),
            'boolean' => t('mascot.admin.invalid_value'),
            'string' => t('mascot.admin.invalid_value'),
        ]);
        $this->service->save($item, $data);
        return redirect()->route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()])->with('success', t('mascot.admin.saved'));
    }
}
