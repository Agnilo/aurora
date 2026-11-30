@php($label = t('plans.calendar_' . $cell['state']) . ($cell['quantity'] !== null ? ' | ' . $cell['quantity'] : ''))
<div class="ahc-cell @if($weekly) ahc-cell-weekly @endif" title="{{ $label }}">
    <span class="ahc-mark is-{{ $cell['state'] }}" aria-hidden="true">
        @switch($cell['state'])
            @case('done') <x-lucide-check width="15" height="15" /> @break
            @case('missed') <x-lucide-x width="14" height="14" /> @break
            @case('partial') <x-lucide-circle-dashed width="15" height="15" /> @break
            @case('pending') <x-lucide-circle width="13" height="13" /> @break
            @case('future') <x-lucide-clock width="13" height="13" /> @break
            @default <x-lucide-minus width="14" height="14" />
        @endswitch
    </span>
    <span class="visually-hidden">{{ $label }}</span>
    @if($weekly)<span class="ahc-weekly-label" aria-hidden="true">{{ t('plans.calendar_weekly') }}</span>@endif
    @if($cell['quantity'] !== null)<small class="ahc-quantity" aria-hidden="true">{{ $cell['quantity'] }}</small>@endif
</div>
