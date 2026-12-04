@php
    $levelProgress = \App\Services\LevelsService::levelProgress($game);
    $xp = $levelProgress['earned'];
    $xpNext = $levelProgress['required'];
    $xpPercent = $levelProgress['percent'];
@endphp

<aside class="pr-sidebar" aria-labelledby="pp-stats-title">
    <div class="pr-panel pr-stats">
        <h2 id="pp-stats-title" class="pr-section-title">{{ t('public.progress') }}</h2>

        <div class="pr-level">
            <span>{{ t('profile.level') }}</span>
            <strong>{{ $game->level ?? 1 }}</strong>
        </div>
        <progress class="pr-xp-track aurora-native-meter" aria-label="XP" value="{{ $xpPercent }}" max="100"></progress>
        <p class="pr-xp-label">{{ $xp }} / {{ $xpNext }} XP</p>

        <dl class="pr-stat-list">
            <div>
                <dt>{{ t('profile.coins') }}</dt>
                <dd>{{ $game->coins ?? 0 }}</dd>
            </div>
            @if($showStreak)
                <div>
                    <dt>{{ t('profile.streak_current') }}</dt>
                    <dd>{{ $game->streak_current ?? 0 }}</dd>
                </div>
                <div>
                    <dt>{{ t('profile.streak_best') }}</dt>
                    <dd>{{ $game->streak_best ?? 0 }}</dd>
                </div>
            @endif
        </dl>
    </div>
</aside>