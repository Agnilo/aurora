@php
    $number = fn($value) => number_format($value, 0, ',', ' ');
@endphp
<div class="admin-feature-stats admin-game--stats">
    @include('admin.gamification.statistics.metrics', ['metrics' => ['streak_entries' => $number($stats['streakCount']), 'streak_xp' => $number($stats['streakXp']), 'streak_coins' => $number($stats['streakCoins'])], 'scopeExtra' => t('admin.gamification_stats.bonus_note')])
</div>