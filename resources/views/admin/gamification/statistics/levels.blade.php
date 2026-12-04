@php
    $number = fn($value) => number_format($value, 0, ',', ' ');
@endphp
<div class="admin-feature-stats admin-game--stats">
    @include('admin.gamification.statistics.metrics', ['metrics' => ['game_accounts' => $number($stats['gameUsers']), 'average_level' => $stats['gameUsers'] ? number_format($stats['averageLevel'], 1, ',', ' ') : '—', 'highest_level' => $stats['gameUsers'] ? $number($stats['maxLevel']) : '—']])
    <section class="admin-panel admin-stats-panel" aria-labelledby="admin-levels-title">
        <div class="admin-section-heading">
            <h2 id="admin-levels-title">{{ t('admin.gamification_stats.levels') }}</h2>
            @include('admin.gamification.statistics.info', ['message' => t('admin.gamification_stats.level_note', ['count' => $stats['gameUsers']])])
        </div>
        <div class="admin-stats-levels">
            @forelse($stats['levels'] as $row)
                <div class="admin-stats-level">
                    <span>{{ t('admin.gamification_stats.level', ['level' => $row->level]) }}</span>
                    <progress value="{{ $row->total }}" max="{{ max(1, $stats['gameUsers']) }}"
                        aria-label="{{ t('admin.gamification_stats.level', ['level' => $row->level]) }}"></progress>
                    <strong>{{ $number($row->total) }}</strong>
                </div>
            @empty
                <p class="admin-empty">{{ t('admin.consistency.no_records') }}</p>
            @endforelse
        </div>

    </section>
</div>