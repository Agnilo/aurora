<?php

namespace App\Services;

use App\Models\MascotItem;
use App\Models\User;
use App\Models\UserMascot;
use App\Models\UserMascotItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MascotService
{
    // These caches are enabled only on a short-lived display reader.
    private bool $memoizeDisplayReads = false;

    /** @var \Illuminate\Database\Eloquent\Collection<int, MascotItem>|null */
    private ?\Illuminate\Database\Eloquent\Collection $displayItems = null;

    /** @var array<string, array<string, string|null>> */
    private array $displayDefaults = [];

    /** @var array<string, array{int, int}|null> */
    private array $displayDimensions = [];

    /**
     * Resolve and render a display-only scene using a single catalog snapshot.
     * Purchase and admin validation continue to use fresh reads.
     *
     * @param array<array-key, mixed>|null $selection
     * @return array{mode: string, image: string|null, layers: array<string, string>}
     */
    public function renderForDisplay(?User $user, ?array $selection = null, ?string $pose = null): array
    {
        $reader = new self();
        $reader->memoizeDisplayReads = true;
        $resolved = $selection ?? ($user !== null ? $reader->forUser($user) : []);

        return $reader->render($resolved, $pose);
    }

    /**
     * @return array<string, string|null>
     */
    public function forUser(User $user, ?string $character = null): array
    {
        $mascot = UserMascot::where('user_id', $user->getKey())->first();
        $selection = $mascot?->getAttribute('selection');
        $selection = is_array($selection) ? $selection : [];
        $previous = $this->characterType($selection['character'] ?? null);
        $character = $this->characterType($character ?? $previous);
        if ($character !== $previous) {
            // Preview the target starter; purchases remain in the shared inventory.
            $selection = [];
        }
        $selection['character'] = $character;
        $selection = $this->normalize($selection);
        $catalog = $this->catalog($user, $character);
        $defaults = $this->defaultsForCharacter($character);
        foreach ($catalog as $slot => $options) {
            if (!($options[$selection[$slot] ?? '']['owned'] ?? false)) {
                $selection[$slot] = $defaults[$slot] ?? null;
            }
        }
        $colors = $catalog['hair'][$selection['hair'] ?? '']['colors'] ?? [];
        if (!isset($colors[$selection['hair_color'] ?? ''])) {
            $selection['hair_color'] = array_key_first($colors);
        }
        if ($selection['clothing_mode'] === 'full' && $selection['outfit'] === null)
            $selection['clothing_mode'] = 'separate';
        return $selection;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, MascotItem>
     */
    private function items()
    {
        if (!$this->memoizeDisplayReads) {
            return $this->loadItems();
        }

        return $this->displayItems ??= $this->loadItems();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, MascotItem> */
    private function loadItems(): \Illuminate\Database\Eloquent\Collection
    {
        return MascotItem::query()->whereIn('slot', ['hair', 'top', 'bottom', 'outfit', 'shoes', 'body', 'accessory', 'background', 'eye_color', 'expression', 'blush'])->orderBy('sort_order')->orderBy('id')->get();
    }

    private function validItem(MascotItem $item): bool
    {
        $expected = match ($item->slot) {
            'hair' => ['hair-back', 'hair-front'],
            'outfit' => ['outfit'],
            'top' => ['top'],
            'bottom' => ['bottom'],
            'shoes' => ['shoes'],
            'body' => ['body'],
            'accessory' => ['accessory'],
            'background' => ['background'],
            'eye_color' => ['eyes'],
            'expression' => ['expression'],
            'blush' => ['blush'],
            default => [],
        };
        if (!$expected)
            return false;
        $layers = $item->getAttribute('layers');
        if (!is_array($layers) || count($layers) !== count($expected))
            return false;
        foreach ($expected as $layer) {
            if (!$this->validPng($layers[$layer] ?? null))
                return false;
        }
        return true;
    }

    /**
     * @param array<array-key, mixed> $selection
     * @return array<string, string|null>
     */
    public function normalize(array $selection): array
    {
        $character = $this->characterType($selection['character'] ?? null);
        $chosen = ['character' => $character];
        $items = $this->items()->filter(fn(MascotItem $item) => $this->compatible($item, $character) && $this->validItem($item));
        foreach ($this->defaultsForCharacter($character) as $slot => $default) {
            $key = $selection[$slot] ?? $default;
            if (!is_string($key)) {
                $chosen[$slot] = $default;
                continue;
            }
            if (in_array($slot, ['hair', 'top', 'bottom', 'outfit', 'shoes', 'body', 'accessory', 'background', 'eye_color', 'expression', 'blush'], true)) {
                $valid = $items->contains(fn(MascotItem $item) => $item->slot === $slot && $item->key === $key);
            } else {
                $options = config('mascot.variants.' . $slot, []);
                $valid = is_array($options) && array_key_exists($key, $options) && $this->validVariant($slot, $options[$key]);
            }
            $chosen[$slot] = $valid ? $key : $default;
        }
        $hair = $items->first(fn(MascotItem $item) => $item->slot === 'hair' && $item->key === $chosen['hair']);
        $colors = $hair ? MascotHairColors::variants($hair, fn($path) => $this->validPng($path)) : [];
        $color = $selection['hair_color'] ?? null;
        $chosen['hair_color'] = is_string($color) && isset($colors[$color]) ? $color : array_key_first($colors);
        $chosen['clothing_mode'] = ($selection['clothing_mode'] ?? 'separate') === 'full' && $chosen['outfit'] !== null ? 'full' : 'separate';
        return $chosen;
    }

    /**
     * @return array<string, array<string, array{id: int, label: string, color: string|null, layers: array<string, string>, price: int, owned: bool, colors?: array<string, array{label: string, color: string, layers: array<string, string>}>}>>
     */
    public function catalog(?User $user = null, ?string $character = null): array
    {
        if ($character !== null && !in_array($character, ['female', 'male'], true)) {
            throw new \InvalidArgumentException('Invalid mascot character type.');
        }
        $catalog = ['hair' => [], 'top' => [], 'bottom' => [], 'outfit' => [], 'shoes' => [], 'body' => [], 'accessory' => [], 'background' => [], 'eye_color' => [], 'expression' => [], 'blush' => []];
        $owned = $user ? UserMascotItem::where('user_id', $user->id)->pluck('mascot_item_id')->map(fn($id): int => is_numeric($id) ? (int) $id : throw new \LogicException('Invalid owned mascot item ID.'))->all() : [];
        foreach ($this->items() as $item) {
            if ($character !== null && !in_array($item->compatibility, ['mixed', $character], true)) {
                continue;
            }
            $isOwned = in_array((int) $item->id, $owned, true);
            if ((!$item->active && !$isOwned) || !$this->validItem($item))
                continue;
            $price = (int) $item->price;
            $catalog[$item->slot][$item->key] = [
                'id' => $item->id,
                'label' => t($item->translation_key),
                'color' => preg_match('/^#[0-9a-f]{6}$/i', $item->color ?? '') ? $item->color : null,
                'layers' => array_map(fn(string $path): string => asset($path), $this->stringPaths($item->layers)),
                'price' => $price,
                'owned' => $price === 0 || $isOwned,
            ];
            if ($item->slot === 'hair') {
                $colors = [];
                foreach (MascotHairColors::variants($item, fn($path) => $this->validPng($path)) as $key => $layers) {
                    $colors[$key] = [
                        'label' => t('mascot.hair_color.' . $key),
                        'color' => MascotHairColors::PALETTE[$key],
                        'layers' => array_map(fn(string $path): string => asset($path), $this->stringPaths($layers)),
                    ];
                }
                $catalog[$item->slot][$item->key]['colors'] = $colors;
            }
        }
        if ($user !== null) {
            foreach ($catalog as $slot => $options) {
                uasort($options, static function (array $first, array $second): int {
                    $firstPrice = $first['owned'] ? 0 : $first['price'];
                    $secondPrice = $second['owned'] ? 0 : $second['price'];

                    return $firstPrice <=> $secondPrice;
                });
                $catalog[$slot] = $options;
            }
        }
        return $catalog;
    }

    /**
     * @return list<string>
     */
    public function activeSlots(string $mode): array
    {
        return $mode === 'full' ? ['hair', 'outfit', 'shoes', 'body', 'accessory', 'background', 'eye_color', 'expression', 'blush'] : ['hair', 'top', 'bottom', 'shoes', 'body', 'accessory', 'background', 'eye_color', 'expression', 'blush'];
    }

    /**
     * @param array<array-key, mixed> $selection
     */
    public function saveSelection(User $user, array $selection, bool $buy, ?int $quotedPrice): void
    {
        DB::transaction(function () use ($user, $selection, $buy, $quotedPrice) {
            $game = $user->gameDetails()->lockForUpdate()->firstOrFail();
            $character = $selection['character'] ?? $this->forUser($user)['character'];
            if (!is_string($character) || !in_array($character, ['female', 'male'], true)) {
                throw ValidationException::withMessages(['character' => t('mascot.invalid')]);
            }
            MascotItem::query()->where(function ($query) use ($selection) {
                foreach ($selection as $slot => $key) {
                    if (in_array($slot, ['clothing_mode', 'hair_color', 'character'], true) || !is_string($key))
                        continue;
                    $query->orWhere(fn($pair) => $pair->where('slot', $slot)->where('key', $key));
                }
            })->orderBy('id')->lockForUpdate()->get();
            $catalog = $this->catalog($user, $character);
            $purchase = [];
            $cost = 0;
            $mode = $selection['clothing_mode'] ?? null;
            if (!in_array($mode, ['full', 'separate'], true))
                throw ValidationException::withMessages(['mascot' => t('mascot.invalid')]);
            $active = $this->activeSlots($mode);
            foreach ($active as $slot) {
                $options = $catalog[$slot];
                $key = $selection[$slot] ?? null;
                $item = is_string($key) ? ($options[$key] ?? null) : null;
                if (!$item)
                    throw ValidationException::withMessages(['mascot' => t('mascot.invalid')]);
                if (!$item['owned']) {
                    $purchase[] = $item;
                    $cost += $item['price'];
                }
            }
            $hairColor = $selection['hair_color'] ?? null;
            $hairKey = $selection['hair'] ?? null;
            if (!is_string($hairColor) || !is_string($hairKey) || !isset($catalog['hair'][$hairKey]['colors'][$hairColor])) {
                throw ValidationException::withMessages(['hair_color' => t('mascot.invalid')]);
            }
            $full = array_replace($this->forUser($user, $character), array_intersect_key($selection, array_flip($active)), ['character' => $character, 'clothing_mode' => $mode, 'hair_color' => $hairColor]);
            if ($this->render($full)['mode'] !== 'layered') {
                throw ValidationException::withMessages(['mascot' => t('mascot.unavailable')]);
            }
            if ($cost > 0) {
                if (!$buy)
                    throw ValidationException::withMessages(['mascot' => t('mascot.locked')]);
                if ($quotedPrice !== $cost)
                    throw ValidationException::withMessages(['mascot' => t('mascot.price_changed')]);
                $changed = $user->gameDetails()->where('coins', '>=', $cost)->decrement('coins', $cost);
                if ($changed !== 1)
                    throw ValidationException::withMessages(['mascot' => t('mascot.insufficient')]);
                foreach ($purchase as $item) {
                    UserMascotItem::create(['user_id' => $user->id, 'mascot_item_id' => $item['id'], 'price_paid' => $item['price']]);
                }
            }
            UserMascot::upsert([
                ['user_id' => $user->id, 'selection' => json_encode($full, JSON_THROW_ON_ERROR)],
            ], ['user_id'], ['selection']);
        }, 3);
        $user->unsetRelation('gameDetails');
    }

    /**
     * @param array<array-key, mixed> $selection
     * @return array{mode: string, image: string|null, layers: array<string, string>}
     */
    public function render(array $selection = [], ?string $pose = null): array
    {
        $character = $this->characterType($selection['character'] ?? null);
        $fallback = $character === 'male' ? config('mascot.male_fallback') : config('mascot.fallback');
        $fallback = is_string($fallback) ? $fallback : null;
        $poses = $this->stringPaths(config('mascot.poses', []));
        if ($character === 'female' && $pose !== null && isset($poses[$pose]) && $this->dimensions($poses[$pose])) {
            return ['mode' => 'pose', 'image' => $poses[$pose], 'layers' => []];
        }
        $chosen = $this->normalize($selection);
        $items = $this->items();
        $hair = $items->first(fn($item) => $item->slot === 'hair' && $item->key === $chosen['hair']);
        $shoes = $items->first(fn($item) => $item->slot === 'shoes' && $item->key === $chosen['shoes']);
        $body = $items->first(fn($item) => $item->slot === 'body' && $item->key === $chosen['body']);
        $accessory = $items->first(fn($item) => $item->slot === 'accessory' && $item->key === $chosen['accessory']);
        $fallbackResult = ['mode' => 'fallback', 'image' => $this->dimensions($fallback) ? $fallback : null, 'layers' => []];
        if (!$hair || !$shoes || !$body || !$accessory || !$this->validItem($hair) || !$this->validItem($shoes) || !$this->validItem($body) || !$this->validItem($accessory))
            return $fallbackResult;
        $background = $items->first(fn($item) => $item->slot === 'background' && $item->key === $chosen['background']);
        $hairLayers = $this->stringPaths(MascotHairColors::variants($hair, fn($path) => $this->validPng($path))[$chosen['hair_color'] ?? ''] ?? $hair->layers);
        $layers = [];
        if ($background && $this->validItem($background)) {
            $layers['background'] = $this->stringPaths($background->layers)['background'];
        }
        $layers += [
            'hair-back' => $hairLayers['hair-back'],
            'body' => $this->stringPaths($body->layers)['body'],
            'shoes' => $this->stringPaths($shoes->layers)['shoes'],
        ];
        $slots = $chosen['clothing_mode'] === 'full' ? ['outfit'] : ['bottom', 'top'];
        foreach ($slots as $slot) {
            $item = $items->first(fn($item) => $item->slot === $slot && $item->key === $chosen[$slot]);
            if (!$item || !$this->validItem($item))
                return $fallbackResult;
            $layers[$slot] = $this->stringPaths($item->layers)[$slot];
        }
        foreach (['blush' => 'blush', 'eye_color' => 'eyes', 'expression' => 'expression'] as $slot => $layer) {
            $item = $items->first(fn($item) => $item->slot === $slot && $item->key === $chosen[$slot]);
            if (!$item || !$this->validItem($item))
                return $fallbackResult;
            $layers[$layer] = $this->stringPaths($item->layers)[$layer];
        }
        $layers['hair-front'] = $hairLayers['hair-front'];
        $layers['accessory'] = $this->stringPaths($accessory->layers)['accessory'];
        foreach ($layers as $path) {
            if (!$this->validPng($path))
                return ['mode' => 'fallback', 'image' => $this->dimensions($fallback) ? $fallback : null, 'layers' => []];
        }
        return ['mode' => 'layered', 'image' => null, 'layers' => $layers];
    }

    private function characterType(mixed $value): string
    {
        return $value === 'male' ? 'male' : 'female';
    }

    private function compatible(MascotItem $item, string $character): bool
    {
        return in_array($item->compatibility, ['mixed', $character], true);
    }

    /** @return array<string, string|null> */
    public function defaultsForCharacter(string $character): array
    {
        $character = $this->characterType($character);
        if ($this->memoizeDisplayReads && isset($this->displayDefaults[$character])) {
            return $this->displayDefaults[$character];
        }
        $items = $this->items()->filter(fn(MascotItem $item): bool =>
            $item->active && (int) $item->price === 0 && $this->compatible($item, $character) && $this->validItem($item));
        $defaults = $this->defaultSelections();
        $configuredDefaults = config('mascot.character_defaults.' . $character, []);
        $overrides = is_array($configuredDefaults) ? $configuredDefaults : [];
        foreach (DB::table('mascot_character_defaults')->where('character', $character)->pluck('item_key', 'slot') as $slot => $key) {
            if (is_string($slot) && is_string($key)) {
                $overrides[$slot] = $key;
            }
        }
        foreach ($defaults as $slot => $default) {
            // Full outfits are optional; the starter uses separate clothing.
            if ($slot === 'outfit' && $default === null) {
                continue;
            }
            $options = $items->filter(fn(MascotItem $item): bool => $item->slot === $slot);
            $preferred = $overrides[$slot] ?? null;
            $configured = is_string($preferred) ? $options->first(fn(MascotItem $item): bool => $item->key === $preferred) : null;
            $specific = $options->first(fn(MascotItem $item): bool => $item->compatibility === $character);
            $original = $options->first(fn(MascotItem $item): bool => $item->key === $default);
            // Prefer a character-specific hairstyle; mixed hair is a valid fallback.
            if ($character === 'male' && $slot === 'hair') {
                $item = $configured ?? $specific ?? $options->first();
            } else {
                $item = $configured ?? $original ?? $specific ?? $options->first();
            }
            $defaults[$slot] = $item?->key;
        }
        if ($this->memoizeDisplayReads) {
            $this->displayDefaults[$character] = $defaults;
        }
        return $defaults;
    }

    /** @return array<string, string|null> */
    private function defaultSelections(): array
    {
        $defaults = config('mascot.defaults', []);
        if (!is_array($defaults)) {
            throw new \LogicException('Invalid mascot defaults configuration.');
        }
        $result = [];
        foreach ($defaults as $slot => $key) {
            if (!is_string($slot) || ($key !== null && !is_string($key))) {
                throw new \LogicException('Invalid mascot default selection.');
            }
            $result[$slot] = $key;
        }
        return $result;
    }

    /** @return array<string, string> */
    private function stringPaths(mixed $paths): array
    {
        if (!is_array($paths)) {
            return [];
        }
        $result = [];
        foreach ($paths as $layer => $path) {
            if (is_string($layer) && is_string($path)) {
                $result[$layer] = $path;
            }
        }
        return $result;
    }

    private function validVariant(string $slot, mixed $variant): bool
    {
        return ($slot === 'accessory' && $variant === null) || $this->validPng($variant);
    }

    private function validPng(mixed $path): bool
    {
        return is_string($path) && preg_match('~^images/mascot/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.png$~D', $path)
            && $this->dimensions($path) === config('mascot.canvas', [1254, 1254]);
    }

    /**
     * @return array{int, int}|null
     */
    private function dimensions(?string $path): ?array
    {
        if (!$this->memoizeDisplayReads || $path === null || $path === '') {
            return $this->readDimensions($path);
        }
        // Missing and invalid files are memoized too, only for this scene.
        if (!array_key_exists($path, $this->displayDimensions)) {
            $this->displayDimensions[$path] = $this->readDimensions($path);
        }
        return $this->displayDimensions[$path];
    }

    /** @return array{int, int}|null */
    private function readDimensions(?string $path): ?array
    {
        if (!$path || !is_file(public_path($path)))
            return null;
        $size = @getimagesize(public_path($path));
        return $size && $size[2] === IMAGETYPE_PNG ? [$size[0], $size[1]] : null;
    }
}
