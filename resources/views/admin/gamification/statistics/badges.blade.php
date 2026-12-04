@php
    $number = fn($value) => number_format($value, 0, ',', ' ');
    $share = fn($value) => $stats['users'] > 0 ? number_format($value / $stats['users'] * 100, 1, ',', ' ') . '%' : '—';
@endphp
<div class="admin-feature-stats admin-game--stats">
    @include('admin.gamification.statistics.metrics', ['metrics' => ['badge_awards' => $number($stats['badgeAwards']), 'badge_users' => $number($stats['badgeUsers']), 'user_share' => $share($stats['badgeUsers']), 'last_30' => $number($stats['badgeAwardsRecent'])]])
    <section class="admin-panel admin-stats-panel" aria-labelledby="admin-badges-title">
        <div class="admin-section-heading">
            <h2 id="admin-badges-title">{{ t('admin.gamification_stats.top_badges') }}</h2>
            <span class="admin-feature-note">{{ t('admin.gamification_stats.users') }}</span>
        </div>
        @if($stats['topBadges']->isNotEmpty())
            <ol class="admin-feature-ranking">
                @foreach($stats['topBadges'] as $badge)
                    <li class="admin-feature-rank">
                        <span class="admin-feature-rank-icon" aria-hidden="true">
                            @if($badge->icon_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($badge->icon_path))
                                <img src="{{ asset('storage/' . $badge->icon_path) }}" alt="" loading="lazy">
                            @else
                                <x-lucide-award width="24" height="24" aria-hidden="true" />
                            @endif
                        </span>
                        <div class="admin-feature-rank-label">
                            <span>{{ $badge->translated_name }}</span>
                            <progress value="{{ $badge->users_count }}" max="{{ max(1, $stats['users']) }}"
                                aria-label="{{ $badge->translated_name }} | {{ t('admin.gamification_stats.users') }}"></progress>
                        </div>
                        <strong>{{ $number($badge->users_count) }}</strong>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="admin-empty">{{ t('admin.consistency.no_records') }}</p>
        @endif
    </section>
</div>