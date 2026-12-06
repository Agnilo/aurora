@extends('layouts.app')

@section('title', t('progress.motivation_title') . ' | Aurora')

@section('content')
@php($locale = app()->getLocale())
<div class="container ap-progress am-page">
    <header class="ap-progress-heading">
        <div>
            <h1>{{ t('progress.motivation_title') }}</h1>
            <p>{{ t('progress.motivation_subtitle') }}</p>
        </div>
        <a class="ap-progress-link" href="{{ route('preferences.motivation.create', ['locale' => $locale]) }}">
            <x-lucide-clipboard-list width="18" height="18" aria-hidden="true" />
            {{ t($active ? 'profile_settings.retake' : 'profile_settings.take') }}
        </a>
    </header>
    @if($scores !== [])
        <section class="ap-progress-panel" aria-labelledby="am-profile-title">
            <div class="am-panel-heading">
                <div>
                    <h2 id="am-profile-title">{{ t('preferences.ui.motivation') }}</h2>
                    <p>{{ t('progress.motivation_scale') }}</p>
                    <p>{{ t('progress.motivation_active_date', ['date' => $active->completed_at->format('Y-m-d')]) }}</p>
                </div>
                @if($comparisons !== [])
                    <form class="am-compare" method="GET" action="{{ route('progress.motivation', ['locale' => $locale]) }}">
                            <input type="hidden" name="week" value="{{ $weekly['start'] }}">
                        <label for="am-compare">{{ t('progress.motivation_compare') }}</label>
                        <div>
                            <select id="am-compare" name="compare">
                                <option value="none" @selected(!$comparison)>{{ t('progress.motivation_no_compare') }}</option>
                                @foreach($comparisons as $record)
                                    <option value="{{ $record->id }}" @selected($comparison?->id === $record->id)>
                                        {{ $record->completed_at->format('Y-m-d H:i') }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="ap-progress-link">{{ t('progress.motivation_apply') }}</button>
                        </div>
                    </form>
                @endif
            </div>
            <div class="am-chart-layout">
                <div class="am-chart-column">
                    <svg class="am-radar" viewBox="0 0 240 240" aria-hidden="true" focusable="false">
                        @foreach($chart['rings'] as $points)
                            <polygon class="am-radar-grid" points="{{ $points }}" />
                        @endforeach
                        @foreach($chart['axes'] as $axis)
                            <line class="am-radar-grid" x1="120" y1="120" x2="{{ $axis['x'] }}" y2="{{ $axis['y'] }}" />
                            <g class="am-axis-label" data-adaptive-focus="{{ $rows[$loop->index]['type'] }}">
                                <circle cx="{{ $axis['lx'] }}" cy="{{ $axis['ly'] }}" r="10" />
                                <text x="{{ $axis['lx'] }}" y="{{ $axis['ly'] }}" text-anchor="middle"
                                    dominant-baseline="central">{{ $axis['number'] }}</text>
                            </g>
                        @endforeach
                        @if($comparison)
                            <polygon class="am-radar-previous" points="{{ $chart['previous'] }}" />
                        @endif
                        <polygon class="am-radar-current" points="{{ $chart['current'] }}" />
                    </svg>
                    <div class="am-legend">
                        <span><i class="am-current-key" aria-hidden="true"></i>{{ t('progress.motivation_current') }}</span>
                        @if($comparison)<span><i class="am-previous-key"
                        aria-hidden="true"></i>{{ t('progress.motivation_comparison') }}</span>@endif
                    </div>
                </div>
                <div class="am-scores">
                    @foreach($rows as $row)
                        <div class="am-score" data-adaptive-focus="{{ $row['type'] }}">
                            <div class="am-score-top">
                                <span><small>{{ $row['number'] }}</small>
                                    {{ t('preferences.profile_summary.type.' . $row['type']) }}
                                    @if($row['dominant'])<span
                                    class="am-dominant">{{ t('progress.motivation_dominant') }}</span>@endif
                                </span>
                                <strong>{{ $row['score'] }} / 14</strong>
                            </div>
                            <progress class="aurora-native-meter am-meter" value="{{ $row['score'] }}" max="14"
                                aria-label="{{ t('preferences.profile_summary.type.' . $row['type']) }}"></progress>
                            @if($comparison)
                                <p class="am-comparison-value">{{ t('progress.motivation_comparison') }}: {{ $row['previous'] }} /
                                    14 | {{ t('progress.motivation_change') }}:
                                    {{ $row['delta'] > 0 ? '+' : '' }}{{ $row['delta'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <p>{{ t('progress.motivation_interpretation') }}</p>
        </section>
    @else
        <section class="ap-progress-panel">
            <h2>{{ t('progress.motivation_empty_title') }}</h2>
            <p>{{ t('progress.motivation_empty_hint') }}</p>
        </section>
    @endif
    <section class="ap-progress-panel" aria-labelledby="am-adaptation-title">
        <div class="am-panel-heading">
            <div>
                <h2 id="am-adaptation-title">{{ t('progress.motivation_adaptation') }}</h2>
                <p>{{ t('progress.motivation_adaptation_hint') }}</p>
            </div>
            <a class="ap-progress-link"
                data-page-skeleton="profile-personalization" href="{{ route('profile.personalization', ['locale' => $locale]) }}">{{ t('profile_settings.personalization') }}<x-lucide-arrow-up-right
                    width="16" height="16" aria-hidden="true" /></a>
        </div>
        @if($layout['level'] === 'hidden')
            <p class="am-empty">{{ t('progress.motivation_hidden') }}</p>
        @elseif($layout['types'] === [])
            <p class="am-empty">{{ t('progress.motivation_neutral') }}</p>
        @else
            <div class="am-mechanisms">
                @foreach($layout['types'] as $type)
                    <article class="am-mechanism" data-adaptive-focus="{{ $type }}">
                        <h3>{{ t('preferences.profile_summary.type.' . $type) }}</h3>
                        <p>{{ t('preferences.profile_summary.description.' . $type) }}</p>
                        <p class="am-mechanism-text">{{ t('progress.motivation_mechanism_' . $type) }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
    @include('progress.weekly-reflection')
    <section class="ap-progress-panel" aria-labelledby="am-history-title">
        <h2 id="am-history-title">{{ t('progress.motivation_history') }}</h2>
        <p>{{ t('progress.motivation_history_hint') }}</p>
        <div class="am-history">
            @forelse($history as $record)
                <div class="am-history-row">
                    <x-lucide-calendar-days width="19" height="19" aria-hidden="true" />
                    <time
                        datetime="{{ $record->completed_at->toIso8601String() }}">{{ $record->completed_at->format('Y-m-d H:i') }}</time>
                    <span
                        class="am-history-status">@if($active?->id === $record->id){{ t('progress.motivation_current') }}@elseif(in_array($record, $comparisons, true))<a
                        href="{{ route('progress.motivation', ['locale' => $locale, 'compare' => $record->id, 'week' => $weekly['start']]) }}">{{ t('progress.motivation_compare') }}</a>@else{{ t('progress.motivation_not_comparable') }}@endif</span>
                </div>
            @empty
                <p>{{ t('progress.motivation_no_history') }}</p>
            @endforelse
        </div>
    </section>
</div>
@endsection