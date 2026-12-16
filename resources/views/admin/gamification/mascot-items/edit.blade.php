@extends('layouts.admin')

@section('content')
    <section class="admin-game admin-mascot" data-mascot-admin
        data-catalog="{{ json_encode($catalog, JSON_THROW_ON_ERROR) }}"
        data-current="{{ json_encode($current, JSON_THROW_ON_ERROR) }}"
        data-fixed="{{ json_encode($fixed, JSON_THROW_ON_ERROR) }}"
        data-defaults="{{ json_encode($defaults, JSON_THROW_ON_ERROR) }}"
        data-simulator-characters="{{ json_encode($simulatorCharacters, JSON_THROW_ON_ERROR) }}"
        data-original-slot="{{ $item->exists ? $item->slot : '' }}"
        data-current-hair-colors="{{ json_encode(array_map(fn($layers) => array_map(fn($path) => asset($path), $layers), $item->hair_colors ?? []), JSON_THROW_ON_ERROR) }}"
        data-hair-color-labels="{{ json_encode(array_combine(array_keys(\App\Services\MascotHairColors::PALETTE), array_map(fn($key) => t('mascot.hair_color.' . $key), array_keys(\App\Services\MascotHairColors::PALETTE))), JSON_THROW_ON_ERROR) }}"
        data-none-locked="{{ $item->exists && in_array($item->slot, ['accessory', 'blush'], true) && $item->key === 'none' ? 'true' : 'false' }}"
        data-error="{{ t('mascot.admin.invalid_png') }}">
        <a class="admin-mascot-back"
            href="{{ route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()]) }}">
            <x-lucide-arrow-left class="aurora-icon" width="16" height="16" aria-hidden="true" />
            {{ t('mascot.admin.title') }}
        </a>
        <header class="admin-game__header">
            <div>
                <h1 class="admin-title">{{ t($item->exists ? 'mascot.admin.edit' : 'mascot.admin.create') }}</h1>
                <p class="admin-subtitle mb-0">{{ t('mascot.admin.editor_description') }}</p>
            </div>
        </header>
        <div class="admin-mascot-editor">
            <section class="admin-game__panel admin-mascot-preview">
                <h2>{{ t('mascot.admin.simulator') }}</h2>
                <div class="mb-3">
                    <span class="form-label d-block" id="simulate-character-label">{{ t('mascot.character.title') }}</span>
                    <div class="btn-group d-flex" role="group" aria-labelledby="simulate-character-label">
                        @foreach(['female', 'male'] as $previewCharacter)
                            <input type="radio" class="btn-check" name="simulate-character" id="simulate-character-{{ $previewCharacter }}"
                                data-simulate-character value="{{ $previewCharacter }}"
                                @checked((old('compatibility', $item->compatibility) === 'male' ? 'male' : 'female') === $previewCharacter)>
                            <label class="btn btn-outline-secondary flex-fill" for="simulate-character-{{ $previewCharacter }}">{{ t('mascot.compatibility.' . $previewCharacter) }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="admin-mascot-stage" role="img" aria-label="{{ t('mascot.preview') }}">
                    @foreach(['background', 'hair-back', 'body', 'shoes', 'bottom', 'top', 'outfit', 'blush', 'eyes', 'expression', 'hair-front', 'accessory'] as $layer)
                        <img data-preview-layer="{{ $layer }}" @if(isset($fixed[$layer])) src="{{ $fixed[$layer] }}" @else
                        hidden @endif alt="" draggable="false">
                    @endforeach
                </div>
                <div class="admin-mascot-simulator-controls">
                    <div>
                        <label class="form-label" for="simulate-clothing-mode">{{ t('mascot.clothing_mode') }}</label>
                        <select id="simulate-clothing-mode" data-simulate-mode class="form-select">
                            <option value="separate">{{ t('mascot.mode.separate') }}</option>
                            <option value="full" @disabled(empty($catalog['outfit']))>{{ t('mascot.mode.full') }}</option>
                        </select>
                    </div>
                    @foreach($catalog as $slot => $options)
                        <div data-simulate-group="{{ $slot }}">
                            <label class="form-label" for="simulate-{{ $slot }}">{{ t('mascot.slot.' . $slot) }}</label>
                            <select id="simulate-{{ $slot }}" data-simulate="{{ $slot }}" class="form-select">
                                @foreach($options as $key => $option)
                                    <option value="{{ $key }}" @selected(($defaults[$slot] ?? null) === $key)>{{ $option['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <label class="form-check admin-mascot-overlay"><input type="checkbox" class="form-check-input"
                            data-use-upload checked> <span
                            class="form-check-label">{{ t('mascot.admin.try_item') }}</span></label>
                    <button type="button" class="btn btn-outline-secondary"
                        data-preview-reset>{{ t('mascot.reset') }}</button>
                    <p class="admin-mascot-hint mb-0">{{ t('mascot.admin.simulator_note') }}</p>
                </div>
            </section>
            <form class="admin-game__panel admin-mascot-form" method="POST" enctype="multipart/form-data"
                action="{{ $item->exists ? route('admin.gamification.mascot-items.update', ['locale' => app()->getLocale(), 'mascot_item' => $item->id]) : route('admin.gamification.mascot-items.store', ['locale' => app()->getLocale()]) }}">
                @csrf
                @if($item->exists) @method('PUT') @endif
                <div class="admin-mascot-fields">
                    @php
                        $uploadErrorFields = array_merge(...array_values(\App\Services\Admin\MascotItemAdminService::SLOTS));
                        $generalErrors = collect($errors->getMessages())->reject(
                            static fn($messages, $field) => in_array($field, $uploadErrorFields, true)
                                || str_starts_with($field, 'hair-color-')
                                || in_array($field, ['hair_colors', 'hair_base_color'], true)
                        );
                    @endphp
                    @foreach($generalErrors as $messages)
                        <p class="text-danger mb-0" role="alert">{{ $messages[0] }}</p>
                    @endforeach
                    <div>
                        <label class="form-label" for="mascot-slot">{{ t('mascot.admin.type') }}</label>
                        <select class="form-select" id="mascot-slot" name="slot" @disabled($item->exists)>
                            @foreach(\App\Services\Admin\MascotItemAdminService::slotOptions() as $slot => $label)
                                <option value="{{ $slot }}" @selected(old('slot', $item->slot) === $slot)>
                                    {{ $label }}</option>
                            @endforeach
                        </select>
                        @if($item->exists)<input type="hidden" name="slot" value="{{ $item->slot }}">@endif
                    </div>
                    <div>
                        <label class="form-label" for="mascot-compatibility">{{ t('mascot.admin.compatibility') }}</label>
                        <select class="form-select" id="mascot-compatibility" name="compatibility" required>
                            @foreach(\App\Models\MascotItem::COMPATIBILITIES as $compatibility)
                                <option value="{{ $compatibility }}" @selected(old('compatibility', $item->compatibility) === $compatibility)>{{ t('mascot.compatibility.' . $compatibility) }}</option>
                            @endforeach
                        </select>
                        <p class="admin-mascot-hint mt-2 mb-0">{{ t('mascot.admin.compatibility_hint') }}</p>
                    </div>
                    <div class="admin-mascot-fields-grid">
                        @foreach(\App\Services\Admin\MascotItemAdminService::languageCodes() as $lang)
                            <div>
                                <label class="form-label" for="name-{{ $lang }}">{{ t('mascot.admin.name') }}
                                    ({{ strtoupper($lang) }})</label>
                                <input class="form-control" id="name-{{ $lang }}" name="name_{{ $lang }}"
                                    value="{{ old('name_' . $lang, $names[$lang] ?? '') }}" @required(in_array($lang, \App\Models\Localization\Language::CORE_CODES, true)) maxlength="120">
                            </div>
                        @endforeach
                        <div>
                            <label class="form-label" for="mascot-price">{{ t('mascot.admin.price') }}</label>
                            <input type="number" class="form-control admin-mascot-number" id="mascot-price" name="price"
                                min="0" max="1000000" value="{{ old('price', $item->price) }}" required @readonly($isDefault || old('slot', $item->slot) === 'body')
                                data-price-default="{{ $isDefault ? 'true' : 'false' }}">
                        </div>
                        <div>
                            <label class="form-label" for="mascot-order">{{ t('mascot.admin.order') }}</label>
                            <input type="number" class="form-control admin-mascot-number" id="mascot-order"
                                name="sort_order" min="0" max="1000000" value="{{ old('sort_order', $item->sort_order) }}"
                                required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="mascot-active">{{ t('mascot.admin.status') }}</label>
                        <select class="form-select" id="mascot-active" name="active" @disabled($isDefault)>
                            <option value="0" @selected(!old('active', $item->active))>{{ t('mascot.admin.draft') }}
                            </option>
                            <option value="1" @selected(old('active', $item->active))>{{ t('mascot.admin.published') }}
                            </option>
                        </select>
                        @if($isDefault)<input type="hidden" name="active" value="1">@endif
                        <p class="admin-mascot-hint mt-2 mb-0">{{ t('mascot.admin.publish_note') }}</p>
                    </div>
                    <div class="admin-mascot-upload-heading">
                        <h2>{{ t('mascot.admin.layers') }}</h2>
                        <p class="admin-mascot-hint mb-0">{{ t('mascot.admin.png_note') }}</p>
                    </div>
                    @foreach(['hair-back' => 'hair', 'hair-front' => 'hair', 'outfit' => 'outfit', 'top' => 'top', 'bottom' => 'bottom', 'shoes' => 'shoes', 'body' => 'body', 'accessory' => 'accessory', 'background' => 'background', 'eyes' => 'eye_color', 'expression' => 'expression', 'blush' => 'blush'] as $layer => $slot)
                        <div data-upload-slot="{{ $slot }}" @if(old('slot', $item->slot) !== $slot) hidden @endif>
                            <label class="form-label" for="upload-{{ $layer }}">{{ t('mascot.admin.layer.' . $layer) }}</label>
                            <input type="file" @class(['form-control', 'is-invalid' => $errors->has($layer)]) id="upload-{{ $layer }}" name="{{ $layer }}"
                                data-upload-layer="{{ $layer }}" accept="image/png"
                                aria-describedby="upload-{{ $layer }}-error" aria-invalid="{{ $errors->has($layer) ? 'true' : 'false' }}"
                                @disabled(old('slot', $item->slot) !== $slot || ($item->exists && in_array($item->slot, ['accessory', 'blush'], true) && $item->key === 'none'))>
                            <p id="upload-{{ $layer }}-error" class="text-danger mt-1 mb-0" role="alert"
                                data-upload-error @if(!$errors->has($layer)) hidden @endif>{{ $errors->first($layer) }}</p>
                            @if(isset($current[$layer]))
                            <p class="admin-mascot-hint mt-1 mb-0">{{ t('mascot.admin.keep_file') }}</p>@endif
                        </div>
                    @endforeach
                    <div class="admin-mascot-hair-variants d-grid gap-2" data-hair-variants @if(old('slot', $item->slot) !== 'hair') hidden @endif>
                        <div class="admin-mascot-upload-heading">
                            <h2>{{ t('mascot.hair_color.title') }}</h2>
                            <p class="admin-mascot-hint mb-0">{{ t('mascot.hair_color.admin_note') }}</p>
                        </div>
                        <div class="admin-mascot-fields-grid">
                            <div class="min-w-0">
                                <label class="form-label" for="hair-base-color">{{ t('mascot.hair_color.base') }}</label>
                                <select class="form-select" id="hair-base-color" name="hair_base_color" @disabled(old('slot', $item->slot) !== 'hair')>
                                    @foreach(\App\Services\MascotHairColors::PALETTE as $color => $hex)
                                        <option value="{{ $color }}" @selected(old('hair_base_color', \App\Services\MascotHairColors::base($item)) === $color)>{{ t('mascot.hair_color.' . $color) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label class="form-label" for="hair-preview-color">{{ t('mascot.hair_color.preview') }}</label>
                                <select class="form-select" id="hair-preview-color" data-hair-preview-color></select>
                            </div>
                        </div>
                        @foreach(\App\Services\MascotHairColors::PALETTE as $color => $hex)
                            <div class="admin-mascot-hair-variant" data-hair-variant="{{ $color }}" role="group" aria-labelledby="hair-variant-title-{{ $color }}">
                                <div class="admin-mascot-hair-variant-title" id="hair-variant-title-{{ $color }}">
                                    <span class="admin-mascot-hair-swatch" style="background-color: {{ $hex }}" aria-hidden="true"></span>
                                    {{ t('mascot.hair_color.' . $color) }}
                                </div>
                                <div class="admin-mascot-hair-variant-fields">
                                    @foreach(['back', 'front'] as $side)
                                        @php($field = 'hair-color-' . $color . '-' . $side)
                                        <div>
                                            <label class="form-label" for="{{ $field }}">{{ t('mascot.admin.layer.hair-' . $side) }}</label>
                                            <input type="file" @class(['form-control', 'is-invalid' => $errors->has($field)]) id="{{ $field }}" name="{{ $field }}"
                                                data-upload-layer="{{ $field }}" accept="image/png"
                                                aria-describedby="{{ $field }}-error" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}">
                                            <p id="{{ $field }}-error" class="text-danger mt-1 mb-0" role="alert"
                                                data-upload-error @if(!$errors->has($field)) hidden @endif>{{ $errors->first($field) }}</p>
                                            @if(isset($item->hair_colors[$color]['hair-' . $side]))
                                                <p class="admin-mascot-hint mt-1 mb-0">{{ t('mascot.admin.keep_file') }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                        @error('hair_colors')<p class="text-danger mb-0">{{ $message }}</p>@enderror
                        @error('hair_base_color')<p class="text-danger mb-0">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="admin-game__panel-footer admin-mascot-footer">
                    <a class="btn btn-outline-secondary"
                        href="{{ route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()]) }}">{{ t('preferences.ui.back') }}</a>
                    <button type="submit" class="btn btn-primary" data-mascot-submit>{{ t('button.save') }}</button>
                </div>
            </form>
        </div>
    </section>
@endsection
