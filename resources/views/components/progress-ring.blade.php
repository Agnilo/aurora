@props(['value' => 0, 'thickness' => 9])
@php
    $percent = max(0, min(100, (float) $value));
    $radius = 50 - $thickness / 2;
@endphp
<svg {{ $attributes->class(['aurora-progress-ring']) }} viewBox="0 0 100 100" aria-hidden="true" focusable="false">
    <circle class="aurora-progress-ring-track" cx="50" cy="50" r="{{ $radius }}" stroke-width="{{ $thickness }}" />
    <circle class="aurora-progress-ring-fill" cx="50" cy="50" r="{{ $radius }}" stroke-width="{{ $thickness }}"
        pathLength="100" stroke-dasharray="{{ $percent }} 100" transform="rotate(-90 50 50)" />
</svg>