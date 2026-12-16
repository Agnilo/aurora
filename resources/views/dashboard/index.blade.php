@extends('layouts.app')

@section('title', t('dashboard.ui.page_title') . ' | Aurora')
@section('content')
@include('preferences.partials.motivation-offer')
@php
    $colorFor = function ($category) {
        $color = $category?->color ?? '';
        return preg_match('/^#[0-9a-fA-F]{3}(?:[0-9a-fA-F]{3})?$/', $color) ? $color : '#ba7588';
    };
    $visibleCategoryLevels = $categoryLevels->filter(fn($level) => $level->category);
    $showGame = app(\App\Services\Preferences\MotivationProfileService::class)->gamificationLevel($user) !== 'hidden';
    $details = $user->gameDetails;
    $levelProgress = \App\Services\LevelsService::levelProgress($details);
    $xpPercent = $levelProgress['percent'];
    $profileDetails = $user->details;
    $avatar = $profileDetails?->avatar ? route('profile.media', ['locale' => app()->getLocale(), 'user' => $user->id, 'kind' => 'avatar']) : null;
@endphp
<div class="dashboard-ui-shell" data-task-save-error="{{ t('dashboard.ui.save_error') }}">
    <aside class="dashboard-ui-sidebar" aria-label="{{ t('dashboard.ui.navigation') }}">
        <a class="dashboard-ui-wordmark" href="{{ route('dashboard', ['locale' => app()->getLocale()]) }}">AURORA<span
                aria-hidden="true">✳</span></a>
        <nav class="dashboard-ui-side-links" aria-label="{{ t('dashboard.ui.navigation') }}">
            <a class="is-current" aria-current="page"
                href="{{ route('dashboard', ['locale' => app()->getLocale()]) }}"><x-lucide-house class="aurora-icon"
                    width="20" height="20" />{{ t('app_shell.today') }}</a>
            <a href="{{ route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'goals']) }}"><x-lucide-target
                    class="aurora-icon" width="20" height="20" />{{ t('plans.goals') }}</a>
            <a href="{{ route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'tasks']) }}"><x-lucide-list-checks
                    class="aurora-icon" width="20" height="20" />{{ t('plans.tasks') }}</a>
            <a href="{{ route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'habits']) }}"><x-lucide-repeat-2
                    class="aurora-icon" width="20" height="20" />{{ t('plans.habits') }}</a>
            <a href="{{ route('leaderboard.index', ['locale' => app()->getLocale()]) }}"><x-lucide-users
                    class="aurora-icon" width="20" height="20" />{{ t('app_shell.leaderboard') }}</a>
            @if($showGame)
                <a href="{{ route('profile.badges', ['locale' => app()->getLocale()]) }}"><x-lucide-award
                        class="aurora-icon" width="20" height="20" />{{ t('dashboard.ui.badges') }}</a>
            @endif
        </nav>
        <div class="dashboard-ui-sidebar-bottom">
            <a href="{{ route('profile.edit', ['locale' => app()->getLocale()]) }}"><x-lucide-settings-2
                    class="aurora-icon" width="20" height="20" />{{ t('app_shell.profile') }}</a>
            @role('admin')
            <a href="{{ route('admin.dashboard', ['locale' => app()->getLocale()]) }}"><x-lucide-sliders-horizontal
                    class="aurora-icon" width="20" height="20" />{{ t('app_shell.admin') }}</a>
            @endrole
        </div>
    </aside>

    <div class="dashboard-ui-main-column">
        <header class="dashboard-ui-topbar">
            <label class="dashboard-ui-search">
                <x-lucide-search class="aurora-icon" width="20" height="20" aria-hidden="true" />
                <span class="visually-hidden">{{ t('dashboard.ui.search_loaded') }}</span>
                <input type="search" data-dashboard-ui-search placeholder="{{ t('dashboard.ui.search_loaded') }}"
                    autocomplete="off">
            </label>
            <div class="dashboard-ui-topbar-end">
                <nav class="dashboard-ui-languages" aria-label="{{ t('app_shell.language') }}">
                    @php
                        $languageCodes = app(\App\Services\LocaleCatalog::class)->activeCodes();
                    @endphp
                    @if(count($languageCodes) > 2)
                        @include('layouts.partials.language-select')
                    @else
                    @foreach($languageCodes as $language)
                        <a href="{{ route('lang.switch', ['locale' => $language]) }}" lang="{{ $language }}"
                            hreflang="{{ $language }}" @if(app()->getLocale() === $language) aria-current="page"
                            @endif>{{ strtoupper($language) }}</a>
                        @if (!$loop->last)<span aria-hidden="true">/</span>@endif
                    @endforeach
                    @endif
                </nav>
                <div class="dropdown">
                    <button class="dashboard-ui-profile" type="button" id="dashboard-ui-user-menu"
                        data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="{{ $user->name }} | {{ t('app_shell.profile') }}">
                        @if($avatar)<img src="{{ $avatar }}" alt="" />
                        @else <span class="dashboard-ui-avatar-initial"
                        aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>@endif
                        <span>{{ $user->name }}</span><x-lucide-chevron-down class="aurora-icon" width="18" height="18"
                            aria-hidden="true" />
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dashboard-ui-user-menu">
                        @role('admin')
                        <li><a class="dropdown-item"
                                href="{{ route('admin.dashboard', ['locale' => app()->getLocale()]) }}">{{ t('app_shell.admin') }}</a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        @endrole
                        <li><a class="dropdown-item"
                                href="{{ route('profile.edit', ['locale' => app()->getLocale()]) }}">{{ t('app_shell.profile') }}</a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout', ['locale' => app()->getLocale()]) }}">
                                @csrf<button class="dropdown-item" type="submit">{{ t('app_shell.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <div class="dashboard-ui-content">
            <div
                class="dashboard-ui-primary-grid{{ !empty($adaptiveCards) ? ' dashboard-ui-primary-grid--adaptive' : '' }}">
                <div class="dashboard-ui-main-overview">
                    <section class="dashboard-ui-areas" aria-labelledby="dashboard-ui-areas-heading">
                        <h2 id="dashboard-ui-areas-heading" class="visually-hidden">{{ t('dashboard.ui.life_areas') }}
                        </h2>
                        <div class="dashboard-ui-area-grid">
                            @forelse($visibleCategoryLevels as $level)
                            @php($areaProgress = max(0, min(100, (float) $level->progress_percent)))
                            <a class="dashboard-ui-area" style="--area-accent: {{ $colorFor($level->category) }}"
                                href="{{ route('category.show', ['locale' => app()->getLocale(), 'category' => $level->category_id]) }}"><span
                                    class="dashboard-ui-area-icon"><x-category-lucide class="aurora-icon"
                                        :category="$level->category" width="20"
                                        height="20" /></span><span><strong>{{ $level->category->translated_name }}</strong>
                                    @if($showGame)
                                        <x-level-progress :level="$level->level" :xp="$level->xp" :xp-next="$level->xp_next"
                                            :percent="$areaProgress" :label="$level->category->translated_name"
                                            meter-class="dashboard-ui-meter" class="dashboard-ui-area-level" />
                                    @endif
                                    @if(!$showGame)<x-lucide-chevron-right class="dashboard-ui-area-arrow aurora-icon"
                                    width="16" height="16" aria-hidden="true" />@endif
                                </span></a>
                            @empty
                            <p class="dashboard-ui-empty">{{ t('dashboard.ui.no_areas') }}</p>
                            @endforelse
                        </div>
                    </section>
                    @include('dashboard.adaptive-focus')
                </div>
                <section class="dashboard-ui-companion dashboard-ui-card"
                    aria-label="{{ t('dashboard.ui.companion') }}">
                    <div class="dashboard-ui-companion-top">
                        <h2>{{ t('dashboard.ui.companion') }}</h2>
                        @if($showGame)
                            <div class="dashboard-ui-companion-counters">
                                @if(app(\App\Services\Preferences\MotivationProfileService::class)->gamificationLevel($user) === 'prominent')
                                    <a class="dashboard-ui-badge-count"
                                        href="{{ route('profile.badges', ['locale' => app()->getLocale()]) }}"
                                        title="{{ t('dashboard.ui.badges') }}"
                                        aria-label="{{ t('dashboard.ui.badges') }}: {{ $user->badges()->count() }}">
                                        <x-lucide-award class="aurora-icon" width="17" height="17" aria-hidden="true" />
                                        <strong>{{ $user->badges()->count() }}</strong>
                                    </a>
                                @endif
                                <div class="dashboard-ui-coins" title="{{ t('dashboard.ui.coins') }}">
                                    <x-lucide-badge-cent class="aurora-icon" width="18" height="18" aria-hidden="true" />
                                    <strong>{{ $details?->coins ?? 0 }}</strong>
                                    <span class="visually-hidden">{{ t('dashboard.ui.coins') }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="dashboard-ui-companion-art" data-mascot-scene="pending">
                        <x-mascot />
                        <div class="aurora-mascot-scene-placeholder" aria-hidden="true">
                            <span class="aps-shape"></span>
                        </div>
                        <div class="aurora-mascot-scene-error" role="status">{{ t('mascot.preview_error') }}</div>
                    </div>
                    @if($showGame)
                        <div class="dashboard-ui-companion-stats">
                            <div class="dashboard-ui-companion-stat">
                                <span class="dashboard-ui-stat-icon dashboard-ui-stat-icon--level"><x-lucide-star
                                        class="aurora-icon" width="20" height="20" aria-hidden="true" /></span>
                                <div class="dashboard-ui-companion-stat-copy">
                                    <x-level-progress :level="$details?->level" :xp="$details?->xp"
                                        :xp-next="$details?->xp_next"
                                            :percent="$xpPercent" meter-class="dashboard-ui-meter" />
                                </div>
                            </div>
                            @if ($showStreak)
                                <div class="dashboard-ui-companion-stat">
                                    <span class="dashboard-ui-stat-icon dashboard-ui-stat-icon--streak"><x-lucide-flame
                                            class="aurora-icon" width="20" height="20" aria-hidden="true" /></span>
                                    <div class="dashboard-ui-companion-stat-copy">
                                        <strong>{{ $details?->streak_current ?? 0 }}</strong>
                                        <small>{{ t('dashboard.ui.streak') }}</small>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>
            </div>

            <div class="dashboard-ui-content-grid">
                @foreach($adaptiveLayout['panels'] as $adaptivePanel)
                @if($adaptivePanel === 'habits')
                    <section class="dashboard-ui-card dashboard-ui-panel dashboard-ui-habits dashboard-focus-card"
                        aria-labelledby="dashboard-ui-habits-heading">
                        <div class="dashboard-ui-panel-header">
                            <h2 id="dashboard-ui-habits-heading">{{ t('plans.today_habits') }}</h2>
                            <a class="dashboard-ui-panel-link"
                                href="{{ route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'habits']) }}">{{ t('dashboard.ui.all_habits') }}</a>
                        </div>
                        <div class="dashboard-ui-habit-list">
                            @forelse($todayHabits as $habit)
                                @include('dashboard.focus-habit-row')
                            @empty
                                <p class="dashboard-ui-empty">{{ t('plans.no_habits_today') }}</p>
                            @endforelse
                        </div>
                    </section>
                @elseif($adaptivePanel === 'progress')
                    <section class="dashboard-ui-card dashboard-ui-panel dashboard-ui-wins dashboard-focus-card"
                        aria-labelledby="dashboard-ui-wins-heading">
                        <div class="dashboard-ui-panel-header">
                            <h2 id="dashboard-ui-wins-heading">{{ t('dashboard.ui.daily_progress') }}</h2>
                        </div>
                        <div class="dashboard-daily-summary">
                            <strong class="dashboard-daily-percent">
                                <x-progress-ring class="dashboard-daily-ring" :value="$dailyPercent" :thickness="9" />
                                <span>{{ $dailyPercent }}%</span>
                            </strong>
                            <div class="dashboard-daily-summary-copy">
                                <small>{{ $dailyTotal ? t('dashboard.ui.daily_activity_count', ['done' => $dailyDone, 'total' => $dailyTotal]) : t('dashboard.ui.no_daily_plan') }}</small>
                                <progress class="dashboard-daily-meter aurora-native-meter"
                                    aria-label="{{ t('dashboard.ui.daily_progress') }}" value="{{ $dailyPercent }}"
                                    max="100"></progress>
                            </div>
                        </div>
                        <div class="dashboard-daily-breakdown">
                            <div><span>{{ t('plans.tasks') }}</span><strong>{{ $dailyTaskDone }} /
                                    {{ $dailyTaskTotal }}</strong></div>
                            <div><span>{{ t('dashboard.ui.daily_habits') }}</span><strong>{{ $dailyHabitDone }} /
                                    {{ $dailyHabitTotal }}</strong></div>
                            <div class="aurora-reward dashboard-daily-xp">
                                <span>{{ t('dashboard.ui.daily_xp') }}</span><strong>{{ $dailyXp > 0 ? '+' : '' }}{{ $dailyXp }}
                                    XP</strong>
                            </div>
                        </div>
                        @if($weeklyHabitTotal > 0)
                            <div class="dashboard-weekly-habit-progress">
                                <div class="dashboard-weekly-habit-heading">
                                    <span><x-lucide-calendar-days width="16" height="16"
                                            aria-hidden="true" />{{ t('dashboard.ui.weekly_habits') }}</span>
                                    <strong>{{ $weeklyHabitDone }} / {{ $weeklyHabitTotal }}</strong>
                                </div>
                                <progress class="dashboard-daily-meter aurora-native-meter dashboard-weekly-habit-meter"
                                    aria-label="{{ t('dashboard.ui.weekly_habits') }}" value="{{ $weeklyHabitPercent }}"
                                    max="100"></progress>
                            </div>
                        @endif
                    </section>
                @elseif($adaptivePanel === 'tasks')
                    <section id="dashboard-ui-tasks"
                        class="dashboard-ui-card dashboard-ui-panel dashboard-ui-tasks dashboard-focus-card"
                        aria-labelledby="dashboard-ui-task-heading" data-dashboard-tasks>
                        <div class="dashboard-ui-panel-header">
                            <h2 id="dashboard-ui-task-heading">{{ t('plans.tasks') }}</h2>
                            <a class="dashboard-ui-panel-link"
                                href="{{ route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'tasks']) }}">
                                {{ t('dashboard.ui.all_tasks') }}
                            </a>
                        </div>
                        <nav class="dashboard-ui-task-tabs" aria-label="{{ t('dashboard.ui.task_filters') }}">
                            @foreach(['active' => $activeTaskCount, 'completed' => $completedToday] as $taskFilter => $total)
                                <a href="{{ route('dashboard', ['locale' => app()->getLocale(), 'tasks' => $taskFilter, 'habit_week' => $habitCalendar['selected'], 'calendar_page' => $habitCalendar['page'], 'week' => $weekStart->toDateString()]) }}#dashboard-ui-tasks"
                                    @if($filter === $taskFilter) aria-current="page" @endif>{{ t('dashboard.ui.' . $taskFilter) }}
                                    ({{ $total }})</a>
                            @endforeach
                        </nav>

                        <div class="dashboard-ui-task-list">
                            @forelse($tasks as $task)
                                @include('dashboard.focus-task-row')
                            @empty
                                <p class="dashboard-ui-empty">
                                    {{ t($filter === 'completed' ? 'dashboard.ui.no_completed' : 'dashboard.ui.no_tasks') }}
                                </p>
                            @endforelse
                        </div>
                    </section>
                @elseif($adaptivePanel === 'goals')
                <section class="dashboard-ui-card dashboard-ui-panel dashboard-ui-goals dashboard-focus-card"
                    aria-labelledby="dashboard-ui-goals-heading">
                    <div class="dashboard-ui-panel-header">
                        <h2 id="dashboard-ui-goals-heading">{{ t('dashboard.ui.my_goals') }}</h2>
                        <a class="dashboard-ui-panel-link"
                            href="{{ route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'goals']) }}">
                            {{ t('dashboard.ui.all_goals') }}
                        </a>
                    </div>
                    <div class="dashboard-ui-goals-list">
                        @forelse($activeGoals as $goal)
                        @php($progress = max(0, min(100, (float) $goal->progress)))
                        <a class="dashboard-ui-goal dashboard-focus-goal"
                            style="--area-accent: {{ $colorFor($goal->category) }}"
                            href="{{ route('goals.show', ['locale' => app()->getLocale(), 'goal' => $goal->id]) }}">
                            <span class="dashboard-ui-goal-details">
                                <span class="dashboard-focus-goal-heading">
                                    <strong>{{ $goal->title }}</strong>
                                    <span class="dashboard-focus-flags">
                                        @if($goal->is_important)
                                            <span title="{{ t('goals.important') }}"><x-lucide-circle-alert
                                                    class="aurora-icon dashboard-focus-alert" width="16" height="16"
                                                    aria-hidden="true" /><span
                                                    class="visually-hidden">{{ t('goals.important') }}</span></span>
                                        @endif
                                        @if($goal->is_favorite)
                                            <span title="{{ t('goals.favorite') }}"><x-lucide-star
                                                    class="aurora-icon dashboard-focus-star" width="16" height="16"
                                                    aria-hidden="true" /><span
                                                    class="visually-hidden">{{ t('goals.favorite') }}</span></span>
                                        @endif
                                    </span>
                                </span>
                                <small class="dashboard-focus-meta"><span class="dashboard-focus-dot"
                                        aria-hidden="true"></span>{{ $goal->category?->translated_name ?? t('plans.goals') }}</small>
                                <span class="dashboard-focus-progress"><progress
                                        class="dashboard-ui-meter aurora-native-meter" aria-hidden="true"
                                        value="{{ $progress }}" max="100"></progress><span
                                        class="dashboard-ui-percent">{{ round($progress) }}%</span></span>
                                @if($goal->visible_tasks_count > 0)<small>{{ t('dashboard.ui.remaining_tasks', ['count' => $goal->remaining_tasks_count]) }}</small>@endif
                            </span>
                        </a>
                        @empty
                        <p class="dashboard-ui-empty">{{ t('dashboard.ui.no_goals') }}</p>
                        @endforelse
                    </div>
                </section>
                @endif
                @endforeach
                <p class="dashboard-ui-empty dashboard-focus-search-empty" data-dashboard-ui-search-empty hidden>
                    {{ t('dashboard.ui.search_empty') }}
                </p>
                <section id="dashboard-ui-weekly" class="dashboard-ui-card dashboard-ui-panel dashboard-ui-weekly"
                    aria-labelledby="dashboard-ui-week-heading">
                    <div class="dashboard-ui-panel-header">
                        <div>
                            <h2 id="dashboard-ui-week-heading">{{ t('dashboard.ui.weekly_rhythm') }}</h2>
                        </div>
                        <nav class="dashboard-ui-calendar-navigation"
                            aria-label="{{ t('dashboard.ui.weekly_rhythm') }}">
                            <a href="{{ route('dashboard', ['locale' => app()->getLocale(), 'week' => $weekPrev, 'habit_week' => $habitCalendar['selected'], 'calendar_page' => $habitCalendar['page'], 'tasks' => $filter]) }}#dashboard-ui-weekly"
                                aria-label="{{ t('dashboard.ui.previous') }}">
                                <x-lucide-chevron-left class="aurora-icon" width="16" height="16" aria-hidden="true" />
                            </a>
                            <label class="dashboard-week-picker" title="{{ $weekRange }}">
                                <strong aria-hidden="true">{{ $weekRange }}</strong>
                                <x-lucide-calendar-days class="aurora-icon" width="15" height="15" aria-hidden="true" />
                                <input type="date" data-week-picker value="{{ $weekStart->toDateString() }}"
                                    min="2000-01-03" max="{{ today('Europe/Vilnius')->toDateString() }}"
                                    aria-label="{{ t('dashboard.ui.weekly_rhythm') }}: {{ $weekRange }}">
                            </label>
                            @if ($weekNext)
                                <a href="{{ route('dashboard', ['locale' => app()->getLocale(), 'week' => $weekNext, 'habit_week' => $habitCalendar['selected'], 'calendar_page' => $habitCalendar['page'], 'tasks' => $filter]) }}#dashboard-ui-weekly"
                                    aria-label="{{ t('dashboard.ui.next') }}">
                                    <x-lucide-chevron-right class="aurora-icon" width="16" height="16" aria-hidden="true" />
                                </a>
                            @else
                                <span class="dashboard-ui-calendar-disabled" aria-disabled="true">
                                    <x-lucide-chevron-right class="aurora-icon" width="16" height="16" aria-hidden="true" />
                                </span>
                            @endif
                        </nav>
                    </div>
                    <p class="dashboard-ui-week-summary"><strong>{{ $weeklyTotal }}</strong>
                        {{ t('dashboard.ui.completed_count') }}
                    </p>
                    <div class="dashboard-ui-chart" role="group" aria-labelledby="dashboard-ui-week-heading">
                        @foreach($weeklyActivity as $day)
                            @include('dashboard.activity-day', ['section' => 'week'])
                        @endforeach
                    </div>
                </section>
                @if(\Illuminate\Support\Facades\Route::has('focus.index'))
                    @include('dashboard.focus-timer')
                @endif
                <section class="dashboard-ui-card dashboard-ui-panel ahc-panel dashboard-ui-habit-calendar"
                    data-habit-calendar data-week-param="habit_week" data-error="{{ t('plans.calendar_load_error') }}"
                    aria-labelledby="dashboard-habit-calendar-title">
                    <div class="dashboard-ui-panel-header">
                        <h2 id="dashboard-habit-calendar-title">{{ t('plans.calendar_title') }}</h2>
                        @if(\Illuminate\Support\Facades\Route::has('calendar.index'))
                            <a class="dashboard-ui-panel-link"
                                href="{{ route('calendar.index', ['locale' => app()->getLocale()]) }}">{{ t('calendar.title') }}</a>
                        @endif
                    </div>
                    <div data-habit-calendar-content>
                        @include('habits.calendar-content', ['calendar' => $habitCalendar, 'status' => 'active', 'calendarContext' => 'dashboard'])
                    </div>
                    <p class="ahc-feedback" data-calendar-feedback role="alert" hidden></p>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection