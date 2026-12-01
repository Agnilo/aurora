@extends('layouts.app')
@section('title', t('focus.title') . ' | Aurora')
@section('content')
@php
    $url = fn($params = []) => route('focus.index', ['locale' => app()->getLocale()] + $params);
    $format = fn($seconds) => $seconds > 0 && $seconds < 60 ? $seconds . ' ' . t('focus.seconds') : floor($seconds / 60) . ' ' . t('focus.minutes');
@endphp
<div class="container goals-page pl-page af-page" data-focus-page
    data-initial="{{ json_encode($state, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }}">
    <header class="gp-heading">
        <div>
            <h1>{{ t('focus.title') }}</h1>
            <p class="gp-description">{{ t('focus.guide_intro') }}</p>
        </div>
    </header>
    <details class="pl-panel af-guide">
        <summary>
            <x-lucide-info width="18" height="18" aria-hidden="true" />
            <span>{{ t('focus.guide_title') }}</span>
            <x-lucide-chevron-down class="af-guide-chevron" width="17" height="17" aria-hidden="true" />
        </summary>
        <div class="af-guide-content">
            <p>{{ t('focus.guide_method') }}</p>
            <div class="af-guide-modes">
                @foreach(['work' => ['timer', 25], 'short' => ['coffee', 5], 'long' => ['armchair', 15]] as $guideMode => [$guideIcon, $guideMinutes])
                    <div class="af-guide-mode">
                        <x-dynamic-component :component="'lucide-' . $guideIcon" class="af-guide-icon" width="24"
                            height="24" aria-hidden="true" />
                        <strong>{{ t('focus.' . $guideMode) }}</strong>
                        <span class="af-guide-duration">{{ $guideMinutes }} {{ t('focus.minutes') }}</span>
                        <p>{{ t('focus.guide_' . $guideMode) }}</p>
                    </div>
                @endforeach
            </div>
            <section class="af-guide-cycle" aria-labelledby="af-guide-cycle-title">
                <h3 id="af-guide-cycle-title">{{ t('focus.cycle') }}</h3>
                <div class="af-guide-cycle-grid">
                    @for($round = 1; $round <= 4; $round++)
                        <div class="af-guide-round">
                            <div class="af-guide-round-parts">
                                <span class="af-guide-work-block" title="{{ t('focus.work') }}">25
                                    {{ t('focus.minutes') }}</span>
                                <span class="af-guide-break-block @if($round === 4) is-long @endif"
                                    title="{{ t($round === 4 ? 'focus.long' : 'focus.short') }}">{{ $round === 4 ? 15 : 5 }}
                                    {{ t('focus.minutes') }}</span>
                            </div>
                            <span class="af-guide-round-caption">{{ t('focus.guide_round', ['number' => $round]) }}</span>
                        </div>
                    @endfor
                </div>
                <p>{{ t('focus.guide_cycle') }}</p>
            </section>
            <div class="af-guide-extra">
                <section>
                    <h3>{{ t('focus.guide_controls_title') }}</h3>
                    <p>{{ t('focus.guide_controls') }}</p>
                </section>
                <section>
                    <h3>{{ t('focus.guide_history_title') }}</h3>
                    <p>{{ t('focus.guide_history') }}</p>
                </section>
            </div>
        </div>
    </details>
    <div class="af-grid">
        <section class="pl-panel af-panel af-clock-panel" aria-labelledby="af-timer-heading">
            <h2 id="af-timer-heading">{{ t('focus.timer') }}</h2>
            <div class="af-clock">
                <svg viewBox="0 0 280 280" aria-hidden="true">
                    <circle class="af-track" cx="140" cy="140" r="122" />
                    <circle class="af-ring" data-focus-ring cx="140" cy="140" r="122" pathLength="100"
                        stroke-dasharray="100 100" transform="rotate(-90 140 140)" />
                </svg>
                <div class="af-clock-copy"><strong data-focus-time>25:00</strong><span
                        data-focus-mode-label>{{ t('focus.work') }}</span><small data-focus-paused
                        hidden>{{ t('focus.paused') }}</small></div>
            </div>
            <div class="af-actions">
                <button class="af-icon-button" type="button" data-focus-action="stop" disabled
                    title="{{ t('focus.stop') }}" aria-label="{{ t('focus.stop') }}"><x-lucide-square width="17"
                        height="17" aria-hidden="true" /></button>
                <button class="pl-primary af-main-button" data-focus-action="toggle" type="button" disabled><span
                        data-focus-play><x-lucide-play width="17" height="17" aria-hidden="true" /></span><span
                        data-focus-pause hidden><x-lucide-pause width="17" height="17" aria-hidden="true" /></span><span
                        data-focus-action-label>{{ t('focus.start') }}</span></button>
            </div>
            <div class="af-modes" role="group" aria-label="{{ t('focus.timer') }}">
                @foreach(['work', 'short', 'long'] as $mode)<button type="button" data-focus-mode="{{ $mode }}"
                aria-pressed="{{ $mode === 'work' ? 'true' : 'false' }}">{{ t('focus.' . $mode) }}</button>@endforeach
            </div>
            <div class="af-assignment" data-focus-assignment>
                <label for="af-task">{{ t('focus.task') }}</label>
                <select id="af-task" data-focus-task>
                    <option value="">{{ t('focus.free') }}</option>@foreach($tasks as $task)
                    <option value="{{ $task->id }}">{{ $task->title }}</option>@endforeach
                </select>
                <label for="af-category" data-focus-category-label>{{ t('focus.category') }}</label>
                <select id="af-category" data-focus-category>
                    <option value="">{{ t('focus.no_category') }}</option>@foreach($categories as $item)
                    <option value="{{ $item->id }}">{{ $item->translated_name }}</option>@endforeach
                </select>
            </div>
            <p class="af-active-task" data-focus-active-task hidden></p>
            <div class="af-last" data-focus-last hidden><span>{{ t('focus.last_task') }}</span><a data-focus-last-link
                    href="#">{{ t('focus.open_task') }}</a>
                <form method="POST" data-focus-complete-task data-plan-submit hidden>@csrf<input type="hidden"
                        name="completed" value="1"><button type="submit"
                        class="pl-secondary">{{ t('plans.complete') }}</button></form>
            </div>
        </section>
        <div class="af-side">
            <div class="af-stat-grid">
                <section class="pl-panel af-panel af-stat"><span>{{ t('focus.today') }}</span><strong
                        data-focus-today>{{ $format($state['stats']['today_seconds']) }}</strong><small><span
                            data-focus-rounds>{{ $state['stats']['today_rounds'] }}</span>
                        {{ t('focus.completed_rounds') }}</small></section>
                <section class="pl-panel af-panel af-stat"><span>{{ t('focus.week') }}</span><strong
                        data-focus-week>{{ $format($state['stats']['week_seconds']) }}</strong><small>{{ t('focus.last_7') }}</small>
                </section>
            </div>
            <section class="pl-panel af-panel">
                <div class="af-cycle-heading">
                    <h2>{{ t('focus.cycle') }}</h2>
                    <span class="af-cycle-help">
                        <button type="button" class="af-cycle-info" aria-label="{{ t('focus.cycle_info_label') }}"
                            aria-describedby="af-cycle-tooltip" data-focus-cycle-info>
                            <x-lucide-info width="16" height="16" aria-hidden="true" />
                        </button>
                        <span class="af-cycle-tooltip" id="af-cycle-tooltip"
                            role="tooltip">{{ t('focus.cycle_info') }}</span>
                    </span>
                </div>
                <p data-focus-round-label></p>
                <div class="af-rounds" aria-hidden="true">@for($i = 1; $i <= 4; $i++)<span
                data-focus-round="{{ $i }}"></span>@endfor</div>
                <small>{{ t('focus.cycle_hint') }}</small>
            </section>
            <section class="pl-panel af-panel">
                <h2>{{ t('focus.lengths') }}</h2>
                <form data-focus-settings>
                    @foreach(['work' => 180, 'short' => 60, 'long' => 120] as $mode => $max)
                        <label class="af-setting"><span>{{ t('focus.' . $mode) }}</span><span class="af-stepper"><button
                                    type="button" data-focus-step="-1"
                                    aria-label="{{ t('quantity.decrease') }}"><x-lucide-minus width="14" height="14"
                                        aria-hidden="true" /></button><input type="number" name="{{ $mode }}_minutes"
                                    min="1" max="{{ $max }}" value="{{ $state['settings'][$mode . '_minutes'] }}" required
                                    aria-label="{{ t('focus.' . $mode) }}"><small>{{ t('focus.minutes') }}</small><button
                                    type="button" data-focus-step="1"
                                    aria-label="{{ t('quantity.increase') }}"><x-lucide-plus width="14" height="14"
                                        aria-hidden="true" /></button></span></label>
                    @endforeach
                    <button type="submit" class="pl-secondary af-save">{{ t('plans.save') }}</button>
                </form>
            </section>
        </div>
    </div>
    <div id="focus-sessions" class="af-sessions" data-focus-history-block>
        <section class="pl-panel af-panel af-chart-panel">
            <div class="af-heading">
                <h2>{{ t('focus.history_chart') }}</h2>
                <div class="af-modes">@foreach([7, 14, 28] as $range)<a
                    href="{{ $url(['days' => $range, 'category' => $category]) }}#focus-sessions" @if($days == $range)
                aria-current="page" @endif>{{ $range }} {{ t('focus.days') }}</a>@endforeach</div>
            </div>
            <p>{{ $format(array_sum(array_column($chart, 'seconds'))) }} | {{ t('focus.finished_date_hint') }}</p>
            @php($max = max(60, max(array_column($chart, 'seconds'))))
            <div class="af-chart-scroll">
                <div class="af-chart aurora-auto-chart">
                    @foreach($chart as $day)
                        <div class="af-bar-day" title="{{ $day['label'] }} | {{ $format($day['seconds']) }}"><span
                                class="af-bar-value">{{ round($day['seconds'] / 60) }}</span>
                            <div class="af-bar-track"><svg class="af-bar-meter" viewBox="0 0 38 100"
                                    preserveAspectRatio="none" aria-hidden="true"
                                    height="{{ $day['seconds'] / $max * 100 }}%">
                                    <rect width="38" height="100" />
                                </svg></div>
                            <small>{{ $day['label'] }}</small>
                    </div>@endforeach
                </div>
            </div>
        </section>
        <section class="pl-panel af-panel af-history">
            <div class="af-heading">
                <h2>{{ t('focus.sessions') }}</h2><a class="pl-secondary"
                    href="{{ route('focus.export', ['locale' => app()->getLocale(), 'days' => $days, 'category' => $category]) }}"><x-lucide-download
                        width="16" height="16" aria-hidden="true" /> {{ t('focus.export') }}</a>
            </div>
            <form class="af-filter" method="GET" action="{{ $url() }}#focus-sessions"><input type="hidden" name="days"
                    value="{{ $days }}"><label>{{ t('focus.category') }} <select name="category">
                        <option value="">{{ t('focus.all_categories') }}</option>@foreach($categories as $item)
                            <option value="{{ $item->id }}" @selected($category === (int) $item->id)>
                                {{ $item->translated_name }}
                        </option>@endforeach
                    </select></label><button class="pl-secondary" type="submit">{{ t('plans.filter') }}</button></form>
            @forelse($history as $session)
                <div class="af-history-row">
                    <span><strong>{{ $session->task_title ?? t('focus.free') }}</strong><small>{{ \Carbon\CarbonImmutable::createFromTimestamp($session->finished_epoch, \App\Services\FocusTimerService::ZONE)->format('Y-m-d H:i') }}
                            | {{ $session->category?->translated_name ?? t('focus.no_category') }}</small></span><span
                        class="af-history-status">{{ t('focus.' . $session->status) }}</span><strong
                        class="af-duration">{{ $format($session->elapsed_seconds) }}</strong>
                </div>
            @empty <p>{{ t('focus.empty') }}</p> @endforelse
            {{ $history->links('plans.pagination') }}
        </section>
    </div>
    <p data-focus-feedback role="status" class="af-feedback" hidden></p>
</div>
@endsection