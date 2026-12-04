<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\MascotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MascotDefaultsController extends Controller
{
    public function edit(MascotService $mascot): \Illuminate\Contracts\View\View
    {
        $catalogs = [];
        $defaults = [];
        $missing = [];
        $slots = $mascot->activeSlots('separate');
        foreach (['female', 'male'] as $character) {
            $catalogs[$character] = $this->freeCatalog($mascot, $character);
            $defaults[$character] = $mascot->defaultsForCharacter($character);
            $missing[$character] = array_values(array_filter($slots, fn(string $slot): bool => empty($catalogs[$character][$slot])));
        }
        return view('admin.gamification.mascot-items.defaults', compact('catalogs', 'defaults', 'slots', 'missing'));
    }

    public function update(Request $request, MascotService $mascot): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'character' => ['required', 'string', Rule::in(['female', 'male'])],
        ]);

        $character = $request->string('character')->toString();
        $slots = $mascot->activeSlots('separate');

        DB::transaction(function () use ($request, $mascot, $character, $slots): void {
            // Serialize catalog edits with starter validation.
            \App\Models\MascotItem::query()->orderBy('id')->lockForUpdate()->get();

            $catalog = $this->freeCatalog($mascot, $character);
            $rules = [];

            foreach ($slots as $slot) {
                $rules[$slot] = [
                    'required',
                    'string',
                    Rule::in(array_keys($catalog[$slot] ?? [])),
                ];
            }

            $data = $request->validate($rules, [
                'required' => t('mascot.admin.required'),
                'in' => t('mascot.admin.invalid_value'),
                'string' => t('mascot.admin.invalid_value'),
            ]);

            if (!is_array($data)) {
                throw new \LogicException('Invalid validated mascot defaults.');
            }

            foreach ($slots as $slot) {
                $key = $data[$slot] ?? null;

                if (!is_string($key)) {
                    throw ValidationException::withMessages([
                        $slot => t('mascot.admin.invalid_value'),
                    ]);
                }

                DB::table('mascot_character_defaults')->updateOrInsert(
                    [
                        'character' => $character,
                        'slot' => $slot,
                    ],
                    [
                        'item_key' => $key,
                    ]
                );
            }
        }, 3);

        return redirect()
            ->route('admin.gamification.mascot-items.defaults', [
                'locale' => app()->getLocale(),
            ])
            ->with('success', t('mascot.admin.saved'));
    }

    /** @return array<string, array<string, array{id: int, label: string, color: string|null, layers: array<string, string>, price: int, owned: bool, colors?: array<string, array{label: string, color: string, layers: array<string, string>}>}>> */
    private function freeCatalog(MascotService $mascot, string $character): array
    {
        $catalog = $mascot->catalog(null, $character);
        foreach ($catalog as $slot => $options) {
            $catalog[$slot] = array_filter($options, static fn(array $option): bool => $option['price'] === 0);
        }
        return $catalog;
    }
}
