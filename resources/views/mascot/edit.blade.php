@extends('layouts.app')
@section('title', t('mascot.title') . ' | Aurora')
@section('content')
<div class="container mascot-customizer" data-mascot-customizer data-mascot-ui="room-groups-v1"
    data-balance="{{ $balance }}" data-catalog="{{ json_encode($catalog, JSON_THROW_ON_ERROR) }}"
    data-defaults="{{ json_encode($defaults, JSON_THROW_ON_ERROR) }}">
    <a class="mascot-back" href="{{ route('dashboard', ['locale' => app()->getLocale()]) }}">
        <x-lucide-arrow-left class="aurora-icon" width="18" height="18" aria-hidden="true" /> {{ t('mascot.back') }}
    </a>
    <div class="mascot-shop-heading">
        <h1>{{ t('mascot.title') }}</h1>
    </div>
    <p class="mascot-description">{{ t('mascot.description') }}</p>
    <div class="mascot-character-switcher">
        <span>{{ t('mascot.character.title') }}</span>
        <div class="mascot-character-options" role="group" aria-label="{{ t('mascot.character.title') }}">
            @foreach(['female', 'male'] as $type)
                <a data-page-skeleton="mascot"
                    href="{{ route('mascot.edit', ['locale' => app()->getLocale(), 'character' => $type]) }}"
                    @if($character === $type) aria-current="true" @endif>{{ t('mascot.compatibility.' . $type) }}</a>
            @endforeach
        </div>
    </div>
    @unless($ready)
        <p class="mascot-error" role="alert">{{ t('mascot.unavailable') }}</p>
    @endunless
    <div class="mascot-customizer-grid">
        <section class="mascot-panel mascot-preview-panel" aria-label="{{ t('mascot.preview') }}">
            <div class="mascot-room-stage" data-mascot-scene="pending">

                <x-mascot :selection="$selection" :customizable="false" class="mascot-customizer-preview" />
                <div class="aurora-mascot-scene-placeholder" aria-hidden="true"><span class="aps-shape"></span></div>
                <div class="aurora-mascot-scene-error" role="status">{{ t('mascot.preview_error') }}</div>
                <div class="mascot-shop-balance" aria-label="{{ t('mascot.balance') }}: {{ $balance }}">
                    <x-lucide-badge-cent class="aurora-icon" width="19" height="19" aria-hidden="true" />
                    <strong>{{ $balance }}</strong>
                </div>
            </div>
            <div class="mascot-editor-groups" role="group" aria-label="{{ t('mascot.editor.choose_group') }}">
                <button type="button" class="mascot-editor-group" data-mascot-editor-group="appearance"
                    aria-pressed="true" aria-controls="mascot-editor-options">
                    <x-lucide-user-round class="aurora-icon" width="20" height="20" aria-hidden="true" />
                    <span>{{ t('mascot.editor.appearance') }}</span>
                </button>
                <button type="button" class="mascot-editor-group" data-mascot-editor-group="clothing"
                    aria-pressed="false" aria-controls="mascot-editor-options">
                    <x-lucide-shirt class="aurora-icon" width="20" height="20" aria-hidden="true" />
                    <span>{{ t('mascot.editor.clothing') }}</span>
                </button>
                <button type="button" class="mascot-editor-group" data-mascot-editor-group="accessories"
                    aria-pressed="false" aria-controls="mascot-editor-options">
                    <x-lucide-glasses class="aurora-icon" width="20" height="20" aria-hidden="true" />
                    <span>{{ t('mascot.editor.accessories') }}</span>
                </button>
                <button type="button" class="mascot-editor-group" data-mascot-editor-group="room" aria-pressed="false"
                    aria-controls="mascot-editor-options">
                    <x-lucide-house class="aurora-icon" width="20" height="20" aria-hidden="true" />
                    <span>{{ t('mascot.editor.room') }}</span>
                </button>
            </div>
            <div class="mascot-actions">
                <button class="mascot-reset" type="button" data-mascot-reset
                    @disabled(!$ready)>{{ t('mascot.reset') }}</button>
                <button class="mascot-save" type="submit" form="mascot-selection-form" name="intent" value="save"
                    @disabled(!$ready)>{{ t('button.save') }}</button>
                <button class="mascot-save mascot-buy" type="submit" form="mascot-selection-form" name="intent"
                    value="buy" hidden disabled>
                    {{ t('mascot.buy_equip') }}
                    <span class="mascot-buy-price"><span data-mascot-price>0</span><x-lucide-badge-cent
                            class="aurora-icon" width="16" height="16" aria-hidden="true" /></span>
                </button>
            </div>
            <div class="mascot-feedback">
                <p class="mascot-error" data-mascot-preview-error role="alert" hidden>{{ t('mascot.preview_error') }}
                </p>
                <p class="mascot-error" data-mascot-insufficient role="status" hidden>{{ t('mascot.insufficient') }}</p>
            </div>
        </section>
        <form id="mascot-selection-form" class="mascot-panel mascot-options" method="POST"
            action="{{ route('mascot.update', ['locale' => app()->getLocale()]) }}">
            @csrf
            @method('PATCH')
            @if($errors->any())
                <p class="mascot-error" role="alert">{{ $errors->first() }}</p>
            @endif
            <input type="hidden" name="character" value="{{ $character }}">
            <input type="hidden" name="quoted_price" value="0">
            <input type="hidden" name="clothing_mode" value="{{ $selection['clothing_mode'] }}">
            <div class="mascot-accordion" id="mascot-editor-options" data-mascot-accordion
                data-editor-group="appearance">
                @foreach(['hair', 'body', 'eye_color', 'expression', 'blush', 'outfit', 'top', 'bottom', 'shoes', 'accessory', 'background'] as $slot)
                @php($options = $catalog[$slot] ?? [])
                @php($inactive = ($slot === 'outfit' && $selection['clothing_mode'] !== 'full') || (in_array($slot, ['top', 'bottom'], true) && $selection['clothing_mode'] === 'full'))
                <fieldset class="mascot-category" data-mascot-category="{{ $slot }}" data-mascot-slot="{{ $slot }}"
                    @if(!in_array($slot, ['hair', 'body', 'eye_color', 'expression', 'blush'], true)) hidden @endif
                    data-mascot-inactive="{{ $inactive ? 'true' : 'false' }}" @disabled(!$ready)>
                    <legend>
                        <button type="button" class="mascot-category-toggle" data-mascot-toggle
                            aria-expanded="{{ $slot === 'hair' ? 'true' : 'false' }}"
                            aria-controls="mascot-category-{{ $slot }}">
                            <span class="mascot-category-title">{{ t('mascot.slot.' . $slot) }}</span>
                            <span class="mascot-category-selection"
                                data-category-selection>{{ $inactive ? '' : ($options[$selection[$slot] ?? array_key_first($options)]['label'] ?? '') }}</span>
                            <x-lucide-chevron-down class="aurora-icon mascot-category-chevron" width="17" height="17"
                                aria-hidden="true" />
                        </button>
                    </legend>
                    <div id="mascot-category-{{ $slot }}" class="mascot-category-body" @if($slot !== 'hair') hidden
                    @endif>
                        <div class="mascot-choices">
                            @forelse($options as $key => $option)
                                <label class="mascot-choice">
                                    <input type="radio" name="{{ $slot }}" value="{{ $key }}"
                                        data-choice-label="{{ $option['label'] }}" @checked(($selection[$slot] ?? array_key_first($options)) === $key) @if(!$inactive) required @endif>
                                    <span class="mascot-choice-content">
                                        <span data-mascot-thumb="pending"
                                            class="mascot-item-preview mascot-item-preview--{{ $slot }} {{ in_array($slot, ['eye_color', 'expression', 'blush'], true) ? 'mascot-item-preview--accessory' : '' }}"
                                            aria-hidden="true">
                                            @if(in_array($slot, ['accessory', 'blush'], true) && $key === 'none')
                                                <x-lucide-ban class="aurora-icon mascot-none-icon" width="28" height="28"
                                                    aria-hidden="true" />
                                            @else
                                                @foreach($option['layers'] as $url)
                                                    <img data-mascot-src="{{ $url }}" alt="" loading="lazy" fetchpriority="low"
                                                        draggable="false">
                                                    <noscript><img src="{{ $url }}" alt="" loading="lazy"
                                                            draggable="false"></noscript>
                                                @endforeach
                                            @endif
                                        </span>
                                        <span>{{ $option['label'] }}</span>
                                        @if($option['owned'])
                                            <span
                                                class="mascot-item-state">{{ t($option['price'] === 0 ? 'mascot.free' : 'mascot.owned') }}</span>
                                        @else
                                            <span class="mascot-item-state mascot-item-price">
                                                <x-lucide-lock class="aurora-icon" width="13" height="13" aria-hidden="true" />
                                                {{ $option['price'] }}
                                                <x-lucide-badge-cent class="aurora-icon" width="14" height="14"
                                                    aria-hidden="true" />
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            @empty
                                @if($slot === 'outfit')
                                    <p class="mascot-mode-hint">{{ t('mascot.no_full_outfits') }}</p>
                                @endif
                            @endforelse
                        </div>
                        @if($slot === 'hair')
                            <div class="mascot-hair-colors" data-hair-colors>
                                <label for="mascot-hair-color">{{ t('mascot.hair_color.title') }}</label>
                                <select id="mascot-hair-color" name="hair_color" required>
                                    @foreach(($options[$selection['hair'] ?? '']['colors'] ?? []) as $color => $variant)
                                        <option value="{{ $color }}" @selected($selection['hair_color'] === $color)>
                                            {{ $variant['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="mascot-hair-swatches" role="group"
                                    aria-label="{{ t('mascot.hair_color.title') }}" data-hair-swatches></div>
                            </div>
                        @endif
                    </div>
                </fieldset>
                @endforeach
            </div>
        </form>
    </div>
</div>
@endsection