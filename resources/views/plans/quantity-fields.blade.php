@php
    $quantityMode = $quantityLocked ? ($record->quantity_target ? 'quantity' : 'checkbox') : old('completion_mode', $record->quantity_target ? 'quantity' : 'checkbox');
@endphp
<section class="pl-editor-section aq-fields" data-quantity-fields>
    <div class="pl-info-heading">
        <h2>{{ t('quantity.mode') }}</h2>
        <x-plan-info id="quantity-mode-info" :label="t('quantity.mode')" :message="t($quantityLocked ? 'quantity.locked' : 'quantity.reward_hint')" />
    </div>
    <label>
        <select name="completion_mode" data-quantity-mode aria-label="{{ t('quantity.mode') }}"
            @disabled($quantityLocked)>
            <option value="checkbox" @selected($quantityMode === 'checkbox')>{{ t('quantity.checkbox') }}</option>
            <option value="quantity" @selected($quantityMode === 'quantity')>{{ t('quantity.quantity') }}</option>
        </select>
    </label>
    <div class="pl-fields aq-settings" data-quantity-settings @if($quantityMode !== 'quantity') hidden @endif>
        <label>{{ t('quantity.target') }}
            <input type="number" name="quantity_target" min="1" max="1000000" step="1"
                value="{{ $quantityLocked ? $record->quantity_target : old('quantity_target', $record->quantity_target ?? 10) }}"
                @disabled($quantityLocked || $quantityMode !== 'quantity')>
        </label>
        <label>{{ t('quantity.unit') }}
            <input name="quantity_unit" maxlength="32" placeholder="{{ t('quantity.unit_example') }}"
                value="{{ $quantityLocked ? $record->quantity_unit : old('quantity_unit', $record->quantity_unit) }}"
                @disabled($quantityLocked || $quantityMode !== 'quantity')>
        </label>
        <label>{{ t('quantity.step') }}
            <input type="number" name="quantity_step" min="1" step="1" max="1000000"
                value="{{ $quantityLocked ? $record->quantity_step : old('quantity_step', $record->quantity_step ?? 1) }}"
                @disabled($quantityLocked || $quantityMode !== 'quantity')>
        </label>
    </div>
    @foreach(['completion_mode', 'quantity_target', 'quantity_unit', 'quantity_step'] as $field)
        @error($field)<small class="text-danger">{{ $message }}</small>@enderror
    @endforeach
</section>