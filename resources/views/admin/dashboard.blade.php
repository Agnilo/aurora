@extends('layouts.admin')

@section('content')
    <section class="admin-dashboard-stats" aria-labelledby="admin-dashboard-title">
        <header class="admin-page-heading">
            <h1 class="admin-title" id="admin-dashboard-title">{{ t('dashboard.dashboard') }}</h1>
        </header>
        <p class="admin-dashboard-empty">{{ t('admin.dashboard_stats.privacy_note') }}</p>
        <div class="admin-feature-stats admin-dashboard-overview">
            <div class="admin-feature-metrics admin-dashboard-metrics">
                @foreach([
                        'users' => ['users', 'admin.gamification_stats.scope'],
                        'activeUsers' => ['active_7', 'admin.dashboard_stats.active_note'],
                        'assessedUsers' => ['assessed', 'admin.dashboard_stats.hexad_note'],
                        'optedInUsers' => ['opted_in', 'admin.dashboard_stats.opted_in_note'],
                    ] as $key => [$label, $note])
                    <div class="admin-panel admin-feature-metric">
                        <div class="admin-feature-metric-heading">
                            <span>{{ t('admin.dashboard_stats.' . $label) }}</span>
                            @include('admin.gamification.statistics.info', ['message' => t($note)])
                        </div>
                        <strong>{{ $stats[$key] === null ? '—' : number_format($stats[$key], 0, ',', ' ') }}</strong>
                    </div>
                @endforeach
            </div>
            <section class="admin-panel admin-dashboard-panel" aria-labelledby="admin-hexad-title">
                <header class="admin-section-heading">
                    <h2 id="admin-hexad-title">{{ t('admin.dashboard_stats.hexad_title') }}</h2>
                    @include('admin.gamification.statistics.info', ['message' => t('admin.dashboard_stats.hexad_note')])
                </header>
                @if($stats['assessedUsers'] !== null && $stats['profiles'] !== [])
                    <div class="admin-dashboard-chart">
                        @foreach($stats['profiles'] as $type => $count)
                            <div class="admin-dashboard-chart-row" data-hexad-type="{{ $type }}">
                                <span>{{ t('preferences.profile_summary.type.' . $type) }}</span>
                                <progress value="{{ $count }}" max="{{ $stats['assessedUsers'] }}"
                                    aria-label="{{ t('preferences.profile_summary.type.' . $type) }}"></progress>
                                <strong>{{ number_format($count, 0, ',', ' ') }}</strong>
                                <small>{{ number_format($count / $stats['assessedUsers'] * 100, 1, ',', ' ') }}%</small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="admin-dashboard-empty">{{ t('admin.dashboard_stats.privacy_hidden') }}</p>
                @endif
            </section>
            <div class="admin-dashboard-detail-grid">
                @foreach(['gamification' => 'gamification_title', 'xp' => 'xp_title'] as $group => $heading)
                    <section class="admin-panel admin-dashboard-panel" aria-labelledby="admin-dashboard-{{ $group }}-title">
                        <header class="admin-section-heading">
                            <h2 id="admin-dashboard-{{ $group }}-title">{{ t('admin.dashboard_stats.' . $heading) }}</h2>
                            @include('admin.gamification.statistics.info', ['message' => t('admin.dashboard_stats.preferences_note')])
                        </header>
                        @if($personalization['users'] !== null && $personalization[$group] !== [])
                            <div class="admin-dashboard-chart admin-dashboard-small-chart">
                                @foreach($personalization[$group] as $mode => $count)
                                    <div class="admin-dashboard-chart-row" data-preference-mode="{{ $mode }}">
                                        <span>{{ t('profile_settings.option_' . $mode) }}</span>
                                        <progress value="{{ $count }}" max="{{ $personalization['users'] }}"
                                            aria-label="{{ t('profile_settings.option_' . $mode) }}"></progress>
                                        <strong>{{ number_format($count, 0, ',', ' ') }}</strong>
                                        <small>{{ number_format($count / $personalization['users'] * 100, 1, ',', ' ') }}%</small>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="admin-dashboard-empty">{{ t('admin.dashboard_stats.privacy_hidden') }}</p>
                        @endif
                    </section>
                @endforeach
                <section class="admin-panel admin-dashboard-panel" aria-labelledby="admin-dashboard-categories-title">
                    <header class="admin-section-heading">
                        <h2 id="admin-dashboard-categories-title">{{ t('admin.dashboard_stats.categories_title') }}</h2>
                        @include('admin.gamification.statistics.info', ['message' => t('admin.dashboard_stats.categories_note')])
                    </header>
                    @if($personalization['users'] !== null && $personalization['categories'] !== [])
                        <div class="admin-dashboard-paired-metrics">
                            <div>
                                <span>{{ t('profile_settings.option_none') }}</span><strong>{{ number_format($personalization['allCategories'], 0, ',', ' ') }}</strong>
                            </div>
                            <div>
                                <span>{{ t('admin.dashboard_stats.custom_categories') }}</span><strong>{{ number_format($personalization['customCategories'], 0, ',', ' ') }}</strong>
                            </div>
                        </div>
                        <div class="admin-dashboard-chart admin-dashboard-small-chart">
                            @foreach($personalization['categories'] as $category)
                                <div class="admin-dashboard-chart-row">
                                    <span>{{ $category['name'] }}</span>
                                    <progress value="{{ $category['count'] }}" max="{{ $personalization['users'] }}"
                                        aria-label="{{ $category['name'] }}"></progress>
                                    <strong>{{ number_format($category['count'], 0, ',', ' ') }}</strong>
                                    <small>{{ number_format($category['count'] / $personalization['users'] * 100, 1, ',', ' ') }}%</small>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="admin-dashboard-empty">{{ t('admin.dashboard_stats.privacy_hidden') }}</p>
                    @endif
                </section>
                <section class="admin-panel admin-dashboard-panel" aria-labelledby="admin-dashboard-assessments-title">
                    <header class="admin-section-heading">
                        <h2 id="admin-dashboard-assessments-title">{{ t('admin.dashboard_stats.assessments_title') }}</h2>
                        @include('admin.gamification.statistics.info', ['message' => t('admin.dashboard_stats.assessments_note')])
                    </header>
                    <div class="admin-dashboard-assessment-list">
                        @foreach(['assessmentTotal' => 'assessment_total', 'assessedUsers' => 'assessed', 'repeatUsers' => 'repeat_users'] as $key => $label)
                            <div>
                                <span>{{ t('admin.dashboard_stats.' . $label) }}</span><strong>{{ $stats[$key] === null ? '—' : number_format($stats[$key], 0, ',', ' ') }}</strong>
                            </div>
                        @endforeach
                        <div>
                            <span>{{ t('admin.dashboard_stats.repeat_rate') }}</span><strong>{{ $stats['assessedUsers'] !== null && $stats['repeatUsers'] !== null ? number_format($stats['repeatUsers'] / $stats['assessedUsers'] * 100, 1, ',', ' ') . '%' : '—' }}</strong>
                        </div>
                    </div>
                </section>
            </div>
            <div class="admin-dashboard-detail-grid">
                @foreach(['reflections' => 'weekly_factor_', 'interactions' => 'weekly_section_'] as $kind => $prefix)
                    <section class="admin-panel admin-dashboard-panel" aria-labelledby="admin-aggregate-{{ $kind }}-title">
                        <header class="admin-section-heading">
                            <h2 id="admin-aggregate-{{ $kind }}-title">{{ t('admin.dashboard_stats.' . $kind . '_title') }}</h2>
                            @include('admin.gamification.statistics.info', ['message' => t('admin.dashboard_stats.' . $kind . '_note')])
                        </header>
                        @if($aggregate[$kind] !== [])
                            <div class="admin-dashboard-aggregate-chart">
                                @foreach($aggregate[$kind] as $key => $count)
                                    <div class="admin-dashboard-aggregate-row">
                                        <span>{{ t('progress.' . $prefix . $key) }}</span>
                                        <strong>{{ number_format($count, 0, ',', ' ') }}</strong>
                                        <progress value="{{ $count }}" max="{{ max($aggregate[$kind]) }}"
                                            aria-label="{{ t('progress.' . $prefix . $key) }}"></progress>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="admin-dashboard-empty">{{ t('admin.dashboard_stats.aggregate_empty') }}</p>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>
    </section>
@endsection