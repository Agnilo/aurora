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
                {{ collect($layout['priority'])->map(fn($panel) => t('adaptive_dashboard.panel_' . $panel))->join(', ') }}.
            </p>
        @else
            <p>{{ t('adaptive_dashboard.subtle_note') }}</p>
        @endif
        <p>{{ t('adaptive_dashboard.conditional_note') }}</p>
    @elseif($assessment)
        <p>{{ t('personalization_active.tie_note') }}</p>
    @endif
</div>