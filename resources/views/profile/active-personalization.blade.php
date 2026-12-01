@php
    $active = app(\App\Services\Preferences\SurveyPreferencesService::class)->resolve($user);
    $activeCategories = app(\App\Services\Preferences\CategoryVisibilityService::class)->categories($user);
    $layout = app(\App\Services\Preferences\DashboardPersonalizationService::class)->forUser($user);
    $gameLevel = $layout['level'];
    $types = $layout['types'];
    $rows = [
        'gamification_level' => t('profile_settings.option_' . $gameLevel),
        'xp_mode' => t('profile_settings.option_' . $active['xp_mode']),
        'show_streak' => t('profile_settings.option_' . (app(\App\Services\Preferences\StreakVisibilityService::class)->visible($user) ? 'show' : 'hide')),
        'priority_mode' => empty($active['priority_category_ids']) ? t('personalization_active.all_categories') : $activeCategories->pluck('translated_name')->join(', '),
    ];
@endphp
<div class="pr-active-personalization">
    <h3>{{ t('personalization_active.title') }}</h3>
    <p>{{ t('personalization_active.description') }}</p>
    <dl class="pr-active-personalization-values">
        @foreach($rows as $field => $value)
            <div>
                <dt>{{ t('profile_settings.' . $field) }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
        <div>
            <dt>{{ t('personalization_active.types') }}</dt>
            <dd>
                @if($types)
                    {{ collect($types)->map(fn($type) => t('preferences.profile_summary.type.' . $type))->join(', ') }}
                @else
                    {{ t('personalization_active.inactive') }}
                @endif
            </dd>
        </div>
        <div>
            <dt>{{ t('personalization_active.feedback') }}</dt>
            <dd>{{ t('personalization_active.feedback_' . $gameLevel) }}</dd>
        </div>
        <div>
            <dt>{{ t('personalization_active.adaptive_feedback') }}</dt>
            <dd>{{ t('profile_settings.option_' . ($gameLevel === 'prominent' && $types && count($types) <= 2 ? 'show' : 'hide')) }}
            </dd>
        </div>
    </dl>
    @if($gameLevel === 'hidden')
        <p>{{ t('personalization_active.hidden_note') }}</p>
    @elseif($types)
        <h4>{{ t('adaptive_dashboard.profile_title') }}</h4>
        <ul class="pr-active-personalization-recommendations">
            @foreach($types as $type)
                <li><x-lucide-info width="15" height="15" aria-hidden="true" />
                    <span>{{ t('adaptive_dashboard.profile_' . $type) }}</span>
                </li>
            @endforeach
        </ul>
        @if($layout['priority'])
            <p>{{ t('adaptive_dashboard.priority_note') }}:
                {{ collect($layout['priority'])->map(fn($panel) => t('adaptive_dashboard.panel_' . $panel))->join(', ') }}.</p>
        @else
            <p>{{ t('adaptive_dashboard.subtle_note') }}</p>
        @endif
        <p>{{ t('adaptive_dashboard.conditional_note') }}</p>
    @elseif($assessment)
        <p>{{ t('personalization_active.tie_note') }}</p>
    @endif
</div>
<style>
    .pr-active-personalization {
        margin-top: 20px;
        padding: 18px;
        border-radius: 12px;
        background: var(--color-bg-soft, #f4f0ed);
    }

    .pr-active-personalization h3,
    .pr-active-personalization h4 {
        font: inherit;
        font-weight: 600;
        margin: 0 0 8px;
    }

    .pr-active-personalization p {
        margin: 0 0 12px;
        font-size: .85rem;
        color: var(--color-text-muted, #68616b);
    }

    .pr-active-personalization p:last-child {
        margin-bottom: 0;
    }

    .pr-active-personalization-values {
        margin: 0 0 14px;
        display: grid;
        gap: 0;
    }

    .pr-active-personalization-values>div {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px solid rgb(100 90 90 / 9%);
        font-size: .875rem;
    }

    .pr-active-personalization-values dt {
        font-weight: 400;
        color: var(--color-text-muted, #68616b);
    }

    .pr-active-personalization-values dd {
        margin: 0;
        font-weight: 500;
        text-align: right;
        overflow-wrap: anywhere;
    }

    .pr-active-personalization-recommendations {
        list-style: none;
        margin: 0 0 10px;
        padding: 0;
        display: grid;
        gap: 7px;
        font-size: .875rem;
    }

    .pr-active-personalization-recommendations li {
        display: flex;
        gap: 8px;
        align-items: flex-start;
    }

    .pr-active-personalization-recommendations svg {
        flex: none;
        margin-top: 3px;
        color: var(--color-palette-blue-text, #426482);
    }

    @media (max-width: 480px) {
        .pr-active-personalization-values>div {
            grid-template-columns: 1fr;
            gap: 4px;
        }

        .pr-active-personalization-values dd {
            text-align: left;
        }
    }
</style>