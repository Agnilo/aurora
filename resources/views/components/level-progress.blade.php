@props([
    'level' => null,
    'xp' => null,
    'xpNext' => null,
    'percent' => 0,
    'label' => null,
    'meterClass' => '',
])

<span {{ $attributes->class(['aurora-level-progress']) }}>
    <strong class="aurora-level-progress-title">{{ t('dashboard.ui.level') }} <span
            data-level-number>{{ $level ?? '—' }}</span></strong>
    @if($xp !== null && $xpNext !== null)
        <small class="aurora-level-progress-xp" data-unit="XP">{{ $xp }} / {{ $xpNext }} XP</small>
        <progress class="{{ $meterClass }} aurora-native-meter" data-max="{{ $xpNext }}"
            aria-label="{{ $label ? $label . ' | XP' : 'XP' }}" value="{{ max(0, min(100, (float) $percent)) }}"
            max="100"></progress>
    @endif
</span>