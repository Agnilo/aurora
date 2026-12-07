@php
    $levelProgress = \App\Services\LevelsService::levelProgress($game);
    $xp = $levelProgress['earned'];
    $xpNext = $levelProgress['required'];
    $xpPercent = $levelProgress['percent'];
@endphp

<aside class="pr-sidebar" aria-labelledby="pp-mascot-title">
    <section class="dashboard-ui-companion dashboard-ui-card pp-companion" data-public-mascot>
        <div class="dashboard-ui-companion-top">
            <h2 id="pp-mascot-title">{{ t('public.companion') }}</h2>
        </div>

        <div class="dashboard-ui-companion-art" data-mascot-scene="pending">
            <x-mascot :subject="$user" :customizable="false" :static-room="true" />
            <div class="aurora-mascot-scene-placeholder" aria-hidden="true"><span class="aps-shape"></span></div>
            <div class="aurora-mascot-scene-error" role="status">{{ t('mascot.preview_error') }}</div>
        </div>

        <div class="dashboard-ui-companion-stats">
            <div class="dashboard-ui-companion-stat">
                <span class="dashboard-ui-stat-icon dashboard-ui-stat-icon--level">
                    <x-lucide-star class="aurora-icon" width="20" height="20" aria-hidden="true" />
                </span>
                <div class="dashboard-ui-companion-stat-copy">
                    <x-level-progress :level="$game->level ?? 1" :xp="$xp" :xp-next="$xpNext"
                        :percent="$xpPercent" meter-class="dashboard-ui-meter" />
                </div>
            </div>
            @if($showStreak)
                <div class="dashboard-ui-companion-stat pp-companion-streak">
                    <span class="dashboard-ui-stat-icon dashboard-ui-stat-icon--streak">
                        <x-lucide-flame class="aurora-icon" width="20" height="20" aria-hidden="true" />
                    </span>
                    <div class="dashboard-ui-companion-stat-copy">
                        <strong>{{ t('dashboard.ui.streak') }}: {{ $game->streak_current ?? 0 }}</strong>
                        <small class="pp-best-streak">{{ t('public.best_streak_days') }}: {{ $game->streak_best ?? 0 }}</small>
                    </div>
                </div>
            @endif
        </div>
    </section>
</aside>
