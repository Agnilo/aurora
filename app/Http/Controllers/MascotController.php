<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Models\User;
use App\Services\BadgeAwardingService;
use App\Services\MascotService;
use App\Services\Preferences\MotivationProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MascotController extends Controller
{
    private function freeOnly(User $user): bool
    {
        return app(MotivationProfileService::class)->gamificationLevel($user) === 'hidden';
    }

    /**
     * @return array<string, array<string, array{id: int, label: string, color: string|null, layers: array<string, string>, price: int, owned: bool, colors?: array<string, array{label: string, color: string, layers: array<string, string>}>}>>
     */
    private function editableCatalog(MascotService $mascot, User $user, bool $freeOnly, string $character): array
    {
        $catalog = $mascot->catalog($user, $character);
        if (!$freeOnly) {
            return $catalog;
        }

        foreach ($catalog as $slot => $options) {
            $catalog[$slot] = array_filter($options, static fn(array $option): bool => $option['owned']);
        }

        return $catalog;
    }

    public function edit(Request $request, MascotService $mascot): \Illuminate\Contracts\View\View
    {
        $user = AuthenticatedUser::get($request);
        $freeOnly = $this->freeOnly($user);
        $request->validate(['character' => ['nullable', Rule::in(['female', 'male'])]]);
        $requested = $request->query('character');
        $selection = $mascot->forUser($user, is_string($requested) ? $requested : null);
        $character = $selection['character'] === 'male' ? 'male' : 'female';
        $catalog = $this->editableCatalog($mascot, $user, $freeOnly, $character);
        $defaults = $mascot->defaultsForCharacter($character);
        $balance = $freeOnly ? 0 : (int) ($user->gameDetails()->first(['coins'])->coins ?? 0);
        $ready = $mascot->render($selection)['mode'] === 'layered';
        foreach ($mascot->activeSlots($selection['clothing_mode'] ?? 'separate') as $slot) {
            $options = $catalog[$slot];
            $ready = $ready && isset($options[$selection[$slot] ?? '']) && $options[$selection[$slot]]['owned'];
        }
        return view('mascot.edit', compact('selection', 'catalog', 'defaults', 'ready', 'balance', 'character'));
    }

    public function update(Request $request, MascotService $mascot): \Illuminate\Http\RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        $freeOnly = $this->freeOnly($user);
        abort_if($freeOnly && $request->input('intent') === 'buy', 403);
        $request->validate([
            'character' => ['sometimes', 'required', 'string', Rule::in(['female', 'male'])],
            'clothing_mode' => ['required', Rule::in(['separate', 'full'])],
        ]);
        $character = $request->input('character', $mascot->forUser($user)['character']) === 'male' ? 'male' : 'female';
        $catalog = $this->editableCatalog($mascot, $user, $freeOnly, $character);
        $mode = $request->string('clothing_mode')->toString();
        $rules = ['intent' => ['required', Rule::in($freeOnly ? ['save'] : ['save', 'buy'])], 'quoted_price' => ['nullable', 'integer', 'min:0']];
        foreach ($mascot->activeSlots($mode) as $slot) {
            $options = $catalog[$slot];
            $rules[$slot] = ['required', 'string', Rule::in(array_keys($options))];
        }
        $rules['hair_color'] = ['required', 'string', 'max:16'];
        $data = Validator::make($request->all(), $rules, [
            'required' => t('mascot.invalid'),
            'string' => t('mascot.invalid'),
            'in' => t('mascot.invalid'),
            'integer' => t('mascot.invalid'),
            'min' => t('mascot.invalid'),
        ])->validate();
        $selection = array_intersect_key($data, $catalog) + ['character' => $character, 'clothing_mode' => $mode, 'hair_color' => $data['hair_color']];
        $buy = !$freeOnly && $data['intent'] === 'buy';
        $quotedPrice = $data['quoted_price'] ?? null;
        if ($quotedPrice !== null && !is_scalar($quotedPrice)) {
            throw new \LogicException('Validated mascot price must be scalar.');
        }
        $mascot->saveSelection($user, $selection, $buy, $quotedPrice !== null ? (int) $quotedPrice : null);
        BadgeAwardingService::check($user, 'general');
        return redirect()->route('mascot.edit', ['locale' => app()->getLocale()])->with('mascot_saved', true);
    }
}
