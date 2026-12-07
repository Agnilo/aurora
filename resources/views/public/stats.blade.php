@php
    $levelProgress = \App\Services\LevelsService::levelProgress($game);
    $xp = $levelProgress['earned'];
    $xpNext = $levelProgress['required'];
    $xpPercent = $levelProgress['percent'];
@endphp

<aside class="pr-sidebar" aria-labelledby="pp-stats-title">
    <section class="pr-panel pp-mascot-panel" aria-labelledby="pp-mascot-title" data-public-mascot>
        <h2 id="pp-mascot-title" class="pr-section-title">{{ t('mascot.title') }}</h2>
        <div class="pp-mascot-stage" data-mascot-scene="pending">
            <x-mascot :subject="$user" :customizable="false" />
            <div class="aurora-mascot-scene-placeholder" aria-hidden="true"><span class="aps-shape"></span></div>
            <div class="aurora-mascot-scene-error" role="status">{{ t('mascot.preview_error') }}</div>
        </div>
    </section>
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