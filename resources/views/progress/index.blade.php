@extends('layouts.app')

@section('title', t('progress.title') . ' | Aurora')

@section('content')
@php
    $locale = app()->getLocale();
    $periodUrl = fn($p, $d) => route('progress.index', ['locale' => $locale, 'period' => $p, 'date' => $d->toDateString()]);
    $lastDay = $end->subDay();
    $dateFormat = $start->year === $today->year && $lastDay->year === $today->year ? 'm.d' : 'Y.m.d';
    $periodLabel = $period === 'year' ? $start->format('Y') : $start->locale($locale)->translatedFormat($dateFormat) . ' – ' . $lastDay->locale($locale)->translatedFormat($dateFormat);
    $levelProgress = \App\Services\LevelsService::levelProgress($game);
    $xpTotal = $levelProgress['earned'];
    $xpNext = $levelProgress['required'];
    $xpPercent = $levelProgress['percent'];
@endphp
<div class="container ap-progress" data-progress-page data-progress-error="{{ t('dashboard.ui.calendar_load_error') }}">
    <header class="ap-progress-heading">
        <div>
            <h1>{{ t('progress.title') }}</h1>
            <p>{{ t('progress.subtitle') }}</p>
        </div>
        @if($showGame)<a class="ap-progress-link"
            href="{{ route('profile.badges', ['locale' => $locale]) }}"><x-lucide-award width="18" height="18"
                aria-hidden="true" />{{ t('dashboard.ui.badges') }}<x-lucide-arrow-up-right width="15" height="15"
        aria-hidden="true" /></a>@endif
    </header>
    <section class="ap-progress-panel" aria-labelledby="ap-activity-title">
        <div class="ap-progress-toolbar" data-progress-fragment="toolbar">
            <h2 id="ap-activity-title">{{ t('progress.activity') }}</h2>
            <div class="ap-progress-period-controls">
                <nav class="ap-progress-dates" aria-label="{{ t('progress.period') }}">
                    <a data-progress-control="previous" href="{{ $periodUrl($period, $previous) }}"
                        aria-label="{{ t('progress.previous') }}"
                        title="{{ t('progress.previous') }}"><x-lucide-chevron-left width="18" height="18"
                            aria-hidden="true" /></a>
                    <div class="ap-progress-date">
                        <x-lucide-calendar-days width="16" height="16" aria-hidden="true" />
                        <span>{{ $periodLabel }}</span>
                    </div>
                    @if($next)
                        <a data-progress-control="next" href="{{ $periodUrl($period, $next) }}"
                            aria-label="{{ t('progress.next') }}" title="{{ t('progress.next') }}"><x-lucide-chevron-right
                                width="18" height="18" aria-hidden="true" /></a>
                    @else
                        <span aria-disabled="true"><x-lucide-chevron-right width="18" height="18"
                                aria-hidden="true" /></span>
                    @endif
                </nav>
                <nav class="ap-progress-tabs" aria-label="{{ t('progress.period') }}">
                    @foreach(['week', 'month', 'year'] as $option)
                        <a data-progress-control="{{ $option }}" href="{{ $periodUrl($option, $anchor) }}"
                            @if($period === $option) aria-current="page" @endif>{{ t($option === 'year' ? 'progress.chart_year' : 'progress.' . $option) }}</a>
                    @endforeach
                </nav>
            </div>
        </div>
        <div class="ap-progress-overview ap-progress-split">
            <div class="ap-progress-region ap-progress-activity" data-progress-fragment="activity">
                <div class="ap-progress-metrics">
                    <div><x-lucide-list-checks class="ap-icon-task" width="21" height="21"
                            aria-hidden="true" /><span>{{ t('progress.tasks') }}</span><strong>{{ $taskCount }}</strong>
                    </div>
                    <div><x-lucide-repeat-2 class="ap-icon-habit" width="21" height="21"
                            aria-hidden="true" /><span>{{ t('progress.habits') }}</span><strong>{{ $habitCount }}</strong>
                    </div>
                    <div><x-lucide-calendar class="ap-icon-accent" width="21" height="21"
                            aria-hidden="true" /><span>{{ t('progress.active_days') }}</span><strong>{{ $activeDays }} /
                            {{ count($days) }}</strong></div>
                </div>
                @if($showGame)
                    <div class="ap-progress-period-rewards">
                        <div class="ap-progress-row"><x-lucide-star class="ap-icon-level" width="21" height="21"
                                aria-hidden="true" /><span>{{ t('progress.earned_xp') }}</span><strong>{{ $xp }}
                                <small>XP</small></strong></div>
                        <div class="ap-progress-row"><x-lucide-badge-cent class="ap-icon-coin" width="21" height="21"
                                aria-hidden="true" /><span>{{ t('progress.earned_coins') }}</span><strong>{{ $coins }}</strong>
                        </div>
                    </div>
                @endif
                <div class="ap-progress-chart-heading">
                    <h3>{{ t($period === 'year' ? 'progress.chart_monthly_activity' : 'progress.daily_activity') }}</h3>
                    <div class="ap-progress-legend"><span><i
                                class="ap-task-key"></i>{{ t('plans.tasks') }}</span><span><i
                                class="ap-habit-key"></i>{{ t('plans.habits') }}</span></div>
                </div>
                <div class="ap-progress-chart-scroll">
                    <div class="ap-progress-chart {{ $period !== 'week' ? 'is-month' : '' }} aurora-auto-chart">
                        @foreach($activityBars as $day)
                        @php
                            $dayLabel = $day['fullLabel'] . ' | ' . ($day['future'] ? t('progress.chart_future') : t('progress.tasks') . ': ' . $day['tasks'] . ' | ' . t('progress.habits') . ': ' . $day['habits']);
                        @endphp
                        <div class="ap-progress-day {{ $day['future'] ? 'is-future' : '' }}" role="img"
                            title="{{ $dayLabel }}" aria-label="{{ $dayLabel }}">
                            <span
                                class="ap-progress-day-total">{{ $day['future'] ? '' : $day['tasks'] + $day['habits'] }}</span>
                            @php
                                $taskHeight = max(0, $day['tasks'] / max(1, $chartMax) * 100);
                                $habitHeight = max(0, $day['habits'] / max(1, $chartMax) * 100);
                            @endphp
                            <svg class="ap-progress-bar-track" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                                <rect class="ap-progress-bar-task" x="0" y="{{ 100 - $taskHeight }}" width="100" height="{{ $taskHeight }}" />
                                <rect class="ap-progress-bar-habit" x="0" y="{{ 100 - $taskHeight - $habitHeight }}" width="100" height="{{ $habitHeight }}" />
                            </svg>
                            <span
                                class="ap-progress-day-label">{{ $day['label'] }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <section class="ap-progress-region ap-progress-lifetime">
                <h2>{{ t('progress.lifetime') }}</h2>
                <p>{{ t('progress.lifetime_hint') }}</p>
                <div class="ap-progress-rows">
                    @foreach(['tasks' => 'list-checks', 'habits' => 'repeat-2', 'goals' => 'target', 'milestones' => 'flag'] as $key => $icon)
                        <div class="ap-progress-row"><x-dynamic-component :component="'lucide-' . $icon"
                                class="{{ ['tasks' => 'ap-icon-task', 'habits' => 'ap-icon-habit', 'goals' => 'ap-icon-goal', 'milestones' => 'ap-icon-milestone'][$key] }}"
                                width="21" height="21"
                                aria-hidden="true" /><span>{{ t('progress.' . $key) }}</span><strong>{{ $totals[$key] }}</strong>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </section>
    @include('progress.charts')
    <div class="ap-progress-panel ap-progress-split ap-progress-detail-panel {{ !$showGame ? 'is-single' : '' }}">
        <section class="ap-progress-region ap-progress-categories" data-progress-fragment="categories">
            <h2>{{ t('progress.categories') }}</h2>
            <p>{{ t('progress.categories_hint') }}</p>
            <div class="ap-progress-rows">
                @forelse($categories as $row)
                    <div class="ap-progress-category" @if($row['color']) style="--ap-category-color: {{ $row['color'] }}"
                    @endif>
                        <div class="ap-progress-row"><x-category-lucide :category="$row['category']"
                                class="ap-category-icon" width="21" height="21"
                                aria-hidden="true" /><span>{{ $row['category']->translated_name }}</span><strong>{{ $row['activities'] }}</strong>
                        </div>
                        @if($showGame)
                            <div class="ap-progress-category-meter">
                                <progress class="ap-progress-meter aurora-native-meter" aria-hidden="true"
                                    value="{{ min(100, max(0, $row['progress'])) }}" max="100"></progress>
                                <small>{{ round($row['progress']) }}%</small>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="ap-progress-empty">{{ t('progress.no_categories') }}</p>
                @endforelse
            </div>
            @if($showGame)
            <p class="ap-progress-footnote">{{ t('progress.category_meter_hint') }}</p>@endif
        </section>
        @if($showGame)
            <section class="ap-progress-region ap-progress-game">
                <h2>{{ t('progress.game') }}</h2>
                <p>{{ t('progress.game_hint') }}</p>
                @include('progress.reward-rules')
                <div class="ap-progress-game-grid">
                    <div class="ap-progress-level">
                        <div class="ap-progress-row"><x-lucide-star class="ap-icon-level" width="25" height="25"
                                aria-hidden="true" /><span>{{ t('profile.ui.current_level') }}</span><strong>{{ $game?->level ?? 1 }}</strong>
                        </div>
                        <progress class="ap-progress-meter aurora-native-meter" aria-label="XP"
                            value="{{ $xpPercent }}" max="100"></progress>
                        <div class="ap-progress-xp-label"><span>{{ $xpTotal }} / {{ $xpNext }}
                                XP</span><span>{{ t('profile.ui.xp_remaining', ['xp' => $levelProgress['remaining']]) }}</span>
                        </div>
                    </div>
                    <div class="ap-progress-game-stats">
                        <div class="ap-progress-row"><x-lucide-badge-cent class="ap-icon-coin" width="21" height="21"
                                aria-hidden="true" /><span>{{ t('profile.coins') }}</span><strong>{{ $game?->coins ?? 0 }}</strong>
                        </div>
                        @if($showStreak)
                            <div class="ap-progress-row"><x-lucide-flame class="ap-icon-streak" width="21" height="21"
                                    aria-hidden="true" /><span>{{ t('profile.ui.streak_current') }}</span><strong>{{ $game?->streak_current ?? 0 }}</strong>
                            </div>
                            <div class="ap-progress-row"><x-lucide-trophy class="ap-icon-best" width="21" height="21"
                                    aria-hidden="true" /><span>{{ t('profile.ui.streak_best') }}</span><strong>{{ $game?->streak_best ?? 0 }}</strong>
                            </div>
                        @endif
                    </div>
                </div>
                @if($showStreak)
                    <p class="ap-progress-footnote">{{ t('progress.streak_recovery_hint') }}</p>
                @endif
            </section>
        @endif
    </div>
    <div class="ap-progress-panel ap-progress-split ap-progress-history-panel {{ !$showGame ? 'is-single' : '' }}">
        <section class="ap-progress-region" data-progress-fragment="history">
            <h2>{{ t('progress.history') }}</h2>
            <p>{{ t('progress.history_hint') }}</p>
            <div class="ap-progress-rows">
                @forelse($history as $item)
                    <a class="ap-progress-row ap-progress-history"
                        href="{{ route($item->kind === 'task' ? 'tasks.edit' : 'habits.edit', ['locale' => $locale, $item->kind => $item->item_id]) }}">
                        @if($item->kind === 'task')<x-lucide-list-checks class="ap-icon-task" width="19" height="19"
                        aria-hidden="true" />@else<x-lucide-repeat-2 class="ap-icon-habit" width="19" height="19"
                            aria-hidden="true" />@endif
                        <span>{{ $item->title }}</span><time
                            datetime="{{ \Carbon\CarbonImmutable::parse($item->completed_at)->toIso8601String() }}">{{ \Carbon\CarbonImmutable::parse($item->completed_at)->format('m.d H:i') }}</time>
                    </a>
                @empty
                    <p class="ap-progress-empty">{{ t('progress.empty') }}</p>
                @endforelse
            </div>
        </section>
        @if($showGame)
            <section class="ap-progress-region" data-progress-fragment="coin-history">
                <h2>{{ t('progress.coin_history') }}</h2>
                <p>{{ t('progress.coin_history_hint') }}</p>
                <div class="ap-progress-rows">
                    @forelse($coinHistory as $award)
                        <div class="ap-progress-row"><x-lucide-badge-cent class="ap-icon-coin" width="19" height="19"
                                aria-hidden="true" /><span>{{ t('progress.coin_' . $award->award_type, [], t('progress.coin_other')) }}<small>{{ \Carbon\CarbonImmutable::parse($award->awarded_at)->format('m.d H:i') }}</small></span><strong>+{{ $award->coins }}</strong>
                        </div>
                    @empty
                        <p class="ap-progress-empty">{{ t('progress.no_coins') }}</p>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
