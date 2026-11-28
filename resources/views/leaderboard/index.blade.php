@extends('layouts.app')

@section('title', t('community.title') . ' | Aurora')

@section('content')
    <div class="container community-page">
        <header class="community-heading">
            <div>
                <h1>{{ t('community.title') }}</h1>
                <p>{{ t('community.intro') }}</p>
            </div>
            @if ($participates)
                <span class="community-week"><x-lucide-calendar-days class="aurora-icon" width="17" height="17" aria-hidden="true" />
                    {{ $weekStart->locale(app()->getLocale())->isoFormat('D MMM') }} – {{ $weekEnd->locale(app()->getLocale())->isoFormat('D MMM') }}
                </span>
            @endif
        </header>

        <div class="community-panel community-toolbar {{ $participates ? '' : 'community-toolbar-standalone' }}">
            <section class="community-participation">
                <div class="community-participation-copy">
                    <x-lucide-users class="aurora-icon" width="22" height="22" aria-hidden="true" />
                    <div>
                        <div class="community-participation-heading">
                            <h2>{{ t('community.participation') }}</h2>
                            <details class="community-participation-info">
                                <summary aria-label="{{ t('community.participation') }}" aria-describedby="community-participation-description">
                                    <x-lucide-info class="aurora-icon" width="17" height="17" aria-hidden="true" focusable="false" />
                                </summary>
                                <div class="community-participation-tooltip" id="community-participation-description">
                                    {{ t('community.participation_info') }}
                                </div>
                            </details>
                        </div>
                        <p class="community-participation-state">{{ t('community.' . ($participates ? 'participating' : 'not_participating')) }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('leaderboard.participation', ['locale' => app()->getLocale()]) }}" data-plan-submit>
                    @csrf
                    <input type="hidden" name="participate" value="{{ $participates ? '0' : '1' }}">
                    <button type="submit" class="{{ $participates ? 'community-secondary' : 'community-primary' }}">{{ t('community.' . ($participates ? 'leave' : 'join')) }}</button>
                </form>
            </section>

            @if ($participates)
                <nav class="community-tabs" aria-label="{{ t('community.title') }}">
                    @foreach (['overview' => 'overview', 'weekly' => 'weekly', 'members' => 'members'] as $value => $key)
                        <a href="{{ route('leaderboard.index', ['locale' => app()->getLocale(), 'tab' => $value]) }}"
                            @if ($tab === $value) aria-current="page" @endif>{{ t('community.' . $key) }}</a>
                    @endforeach
                </nav>
            @endif
        </div>

        @if ($participates)
            @if ($tab === 'overview')
                <div class="community-panel community-overview {{ $personalFirst ? 'community-personal-first' : '' }}">
                    <div class="community-overview-summary">
                        <section class="community-stats" aria-labelledby="community-shared-heading">
                            <h2 id="community-shared-heading">{{ t('community.shared_progress') }}</h2>
                            <div class="community-stats-list">
                                @foreach ([['users', $membersCount, 'participants_count'], ['list-checks', $communityActivities, 'weekly_activities'], ['target', $completedGoals, 'goals_total']] as [$icon, $number, $key])
                                    <div class="community-stat" data-stat="{{ $key }}">
                                        <span class="community-stat-icon">
                                            @if ($icon === 'users')<x-lucide-users class="aurora-icon" width="20" height="20" aria-hidden="true" />
                                        @elseif ($icon === 'list-checks')<x-lucide-list-checks class="aurora-icon" width="20" height="20" aria-hidden="true" />
                                        @else<x-lucide-target class="aurora-icon" width="20" height="20" aria-hidden="true" />@endif
                                        </span>
                                        <span>{{ t('community.' . $key) }}</span>
                                        <strong>{{ number_format($number) }}</strong>
                                    </div>
                                @endforeach
                            </div>
                            <p class="community-stats-note">{{ t('community.shared_note', ['count' => $activeMembers]) }}</p>
                        </section>
                        @include('leaderboard.partials.personal-week')
                    </div>
                    <section class="community-discover">
                        <div class="community-section-heading">
                            <div>
                                <h2>{{ t('community.weekly') }}</h2>
                                <p>{{ t('community.weekly_intro') }}</p>
                            </div>
                            <a class="community-text-link" href="{{ route('leaderboard.index', ['locale' => app()->getLocale(), 'tab' => 'weekly']) }}">{{ t('community.view_weekly') }} <x-lucide-arrow-right class="aurora-icon" width="16" height="16" aria-hidden="true" /></a>
                        </div>
                        @include('leaderboard.partials.ranking-list', ['metric' => 'active_days'])
                    </section>
                </div>
            @elseif ($tab === 'weekly')
                <section class="community-panel community-ranking">
                    <div class="community-section-heading">
                        <div>
                            <h2>{{ t('community.weekly') }}</h2>
                            <p>{{ t('community.weekly_intro') }}</p>
                        </div>
                        <nav class="community-metrics" aria-label="{{ t('community.metric') }}">
                            @foreach (['active_days', 'activities'] as $option)
                                <a href="{{ route('leaderboard.index', ['locale' => app()->getLocale(), 'tab' => 'weekly', 'metric' => $option]) }}" @if ($metric === $option) aria-current="page" @endif>{{ t('community.' . $option) }}</a>
                            @endforeach
                        </nav>
                    </div>
                    <p class="community-note">{{ t('community.' . ($metric === 'active_days' ? 'days_rule' : 'activities_rule')) }}</p>
                    @if ($participates && $ownRank !== null)
                        <p class="community-own-rank">{{ t('community.own_rank', ['rank' => $ownRank]) }}</p>
                    @endif
                    @include('leaderboard.partials.ranking-list')
                    <p class="community-note community-ranking-note">{{ t('community.ranking_note') }}</p>
                </section>
            @else
                <section class="community-panel community-members">
                    <div class="community-section-heading">
                        <div><h2>{{ t('community.members') }}</h2><p>{{ t('community.members_intro') }}</p></div>
                        <span class="community-count">{{ $membersCount }}</span>
                    </div>
                    <div class="community-member-grid">
                        @forelse ($members as $member)
                            <div class="community-member-card">
                                @include('leaderboard.partials.member-link', ['member' => $member])
                            </div>
                        @empty
                            <p class="community-empty">{{ t('community.no_members') }}</p>
                        @endforelse
                    </div>
                    @if ($members->hasPages())
                        <nav class="community-pagination" aria-label="{{ t('community.members') }}">
                            @if ($members->previousPageUrl())<a href="{{ $members->previousPageUrl() }}" aria-label="{{ t('community.previous') }}"><x-lucide-chevron-left class="aurora-icon" width="18" height="18" aria-hidden="true" /></a>@endif
                            <span>{{ $members->currentPage() }} / {{ $members->lastPage() }}</span>
                            @if ($members->nextPageUrl())<a href="{{ $members->nextPageUrl() }}" aria-label="{{ t('community.next') }}"><x-lucide-chevron-right class="aurora-icon" width="18" height="18" aria-hidden="true" /></a>@endif
                        </nav>
                    @endif
                </section>
            @endif
        @endif
    </div>
@endsection
