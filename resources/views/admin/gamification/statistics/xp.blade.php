@php
    $number = fn($value) => number_format($value, 0, ',', ' ');
@endphp
<div class="admin-feature-stats admin-game--stats admin-feature-stats--xp">
    @include('admin.gamification.statistics.metrics', ['metrics' => ['xp_recorded' => $number($stats['xpTotal'])]])
    @include('admin.gamification.statistics.sources', ['headingId' => 'admin-xp-sources', 'headingKey' => 'admin.gamification_stats.xp_sources', 'valueLabel' => 'admin.gamification_stats.xp_value', 'rows' => $stats['xpSources'], 'noteKey' => 'admin.gamification_stats.xp_note'])
</div>