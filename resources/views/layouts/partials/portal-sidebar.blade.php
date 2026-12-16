@php
    $railLocale = app()->getLocale();
    $railTab = request()->query('tab', 'goals');
    $railToday = request()->routeIs('dashboard');
    $railGoals = request()->routeIs('goals.*', 'category.show') || (request()->routeIs('plans.index') && !in_array($railTab, ['tasks', 'habits'], true));
    $railTasks = request()->routeIs('tasks.*') || (request()->routeIs('plans.index') && $railTab === 'tasks');
    $railHabits = request()->routeIs('habits.*') || (request()->routeIs('plans.index') && $railTab === 'habits');
    $railCalendar = request()->routeIs('calendar.index');
    $railFocus = request()->routeIs('focus.*');
    $railProgress = request()->routeIs('progress.index');
    $railLeaderboard = request()->routeIs('leaderboard.*');
    $railBadges = request()->routeIs('profile.badges');
    $railUser = auth()->user();
    $railShowGame = !$railUser || app(\App\Services\Preferences\MotivationProfileService::class)->gamificationLevel($railUser) !== 'hidden';
    $railDetails = $railUser?->details;
    $railAvatar = $railDetails?->avatar ? route('profile.media', ['locale' => app()->getLocale(), 'user' => $railUser->id, 'kind' => 'avatar']) : null;
@endphp
<aside class="aurora-rail" id="aurora-sidebar" aria-label="{{ t('app_shell.navigation') }}">
    <div class="aurora-rail-body">
        <a class="aurora-rail-brand" data-page-skeleton="dashboard"
            href="{{ route('dashboard', ['locale' => $railLocale]) }}" aria-label="Aurora" title="Aurora">
            <img class="aurora-rail-logo" src="{{ asset('images/welcome/wordmark-1024-cropped.png') }}" alt="Aurora">
        </a>
        <nav class="aurora-rail-links" aria-label="{{ t('app_shell.navigation') }}">
            <a class="aurora-rail-link {{ $railToday ? 'is-active' : '' }}" data-page-skeleton="dashboard"
                href="{{ route('dashboard', ['locale' => $railLocale]) }}" aria-label="{{ t('app_shell.today') }}"
                title="{{ t('app_shell.today') }}" @if($railToday) aria-current="page" @endif>
                <x-lucide-house class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                <span class="aurora-rail-label">{{ t('app_shell.today') }}</span>
            </a>
            <a class="aurora-rail-link {{ $railGoals ? 'is-active' : '' }}" data-page-skeleton="goals"
                href="{{ route('plans.index', ['locale' => $railLocale, 'tab' => 'goals']) }}"
                aria-label="{{ t('plans.goals') }}" title="{{ t('plans.goals') }}" @if($railGoals) aria-current="page"
                @endif>
                <x-lucide-target class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                <span class="aurora-rail-label">{{ t('plans.goals') }}</span>
            </a>
            <a class="aurora-rail-link {{ $railTasks ? 'is-active' : '' }}" data-page-skeleton="tasks"
                href="{{ route('plans.index', ['locale' => $railLocale, 'tab' => 'tasks']) }}"
                aria-label="{{ t('plans.tasks') }}" title="{{ t('plans.tasks') }}" @if($railTasks) aria-current="page"
                @endif>
                <x-lucide-list-checks class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                <span class="aurora-rail-label">{{ t('plans.tasks') }}</span>
            </a>
            <a class="aurora-rail-link {{ $railHabits ? 'is-active' : '' }}" data-page-skeleton="habits"
                href="{{ route('plans.index', ['locale' => $railLocale, 'tab' => 'habits']) }}"
                aria-label="{{ t('plans.habits') }}" title="{{ t('plans.habits') }}" @if($railHabits)
                aria-current="page" @endif>
                <x-lucide-repeat-2 class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                <span class="aurora-rail-label">{{ t('plans.habits') }}</span>
            </a>
            <a class="aurora-rail-link {{ $railCalendar ? 'is-active' : '' }}" data-page-skeleton="calendar"
                href="{{ route('calendar.index', ['locale' => $railLocale]) }}" aria-label="{{ t('calendar.title') }}"
                title="{{ t('calendar.title') }}" @if($railCalendar) aria-current="page" @endif>
                <x-lucide-calendar-days class="aurora-icon" width="21" height="21" aria-hidden="true"
                    focusable="false" />
                <span class="aurora-rail-label">{{ t('calendar.title') }}</span>
            </a>
            <a class="aurora-rail-link {{ $railFocus ? 'is-active' : '' }}" data-page-skeleton="focus"
                href="{{ route('focus.index', ['locale' => $railLocale]) }}" aria-label="{{ t('focus.title') }}"
                title="{{ t('focus.title') }}" @if($railFocus) aria-current="page" @endif>
                <x-lucide-timer class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                <span class="aurora-rail-label">{{ t('focus.title') }}</span>
            </a>
            @if(\Illuminate\Support\Facades\Route::has('progress.index'))
                <a class="aurora-rail-link {{ $railProgress ? 'is-active' : '' }}" data-page-skeleton="progress"
                    href="{{ route('progress.index', ['locale' => $railLocale]) }}" aria-label="{{ t('progress.title') }}"
                    title="{{ t('progress.title') }}" @if($railProgress) aria-current="page" @endif>
                    <x-lucide-trending-up class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                    <span class="aurora-rail-label">{{ t('progress.title') }}</span>
                </a>
            @endif
            @if(\Illuminate\Support\Facades\Route::has('progress.motivation'))
                <a class="aurora-rail-link {{ request()->routeIs('progress.motivation') ? 'is-active' : '' }}"
                    data-page-skeleton="motivation" href="{{ route('progress.motivation', ['locale' => $railLocale]) }}"
                    aria-label="{{ t('progress.motivation_title') }}" title="{{ t('progress.motivation_title') }}"
                    @if(request()->routeIs('progress.motivation')) aria-current="page" @endif>
                    <x-lucide-brain class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                    <span class="aurora-rail-label">{{ t('progress.motivation_title') }}</span>
                </a>
            @endif
            <a class="aurora-rail-link {{ $railLeaderboard ? 'is-active' : '' }}" data-page-skeleton="community"
                href="{{ route('leaderboard.index', ['locale' => $railLocale]) }}"
                aria-label="{{ t('community.title') }}" title="{{ t('community.title') }}" @if($railLeaderboard)
                aria-current="page" @endif>
                <x-lucide-users class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                <span class="aurora-rail-label">{{ t('community.title') }}</span>
            </a>
            @if($railShowGame)
                <a class="aurora-rail-link {{ $railBadges ? 'is-active' : '' }}" data-page-skeleton="badges"
                    href="{{ route('profile.badges', ['locale' => $railLocale]) }}"
                    aria-label="{{ t('dashboard.ui.badges') }}" title="{{ t('dashboard.ui.badges') }}" @if($railBadges)
                    aria-current="page" @endif>
                    <x-lucide-award class="aurora-icon" width="21" height="21" aria-hidden="true" focusable="false" />
                    <span class="aurora-rail-label">{{ t('dashboard.ui.badges') }}</span>
                </a>
            @endif
        </nav>
    </div>
    @auth
        @include('focus.mini')
        <div class="aurora-rail-account">
            <div class="dropup aurora-rail-account-dropdown aurora-rail-profile">
                <button class="aurora-rail-link aurora-rail-account-button aurora-rail-profile-button" type="button"
                    id="aurora-rail-profile-menu" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="{{ $railUser->name }} | {{ t('app_shell.profile') }}" title="{{ t('app_shell.profile') }}">
                    @if($railAvatar)
                        <img class="aurora-rail-avatar" src="{{ $railAvatar }}" alt="">
                    @else
                        <span class="aurora-rail-avatar aurora-rail-avatar-initial"
                            aria-hidden="true">{{ mb_substr($railUser->name, 0, 1) }}</span>
                    @endif
                    <span class="aurora-rail-label aurora-rail-profile-name">{{ $railUser->name }}</span>
                    <x-lucide-chevron-up class="aurora-rail-profile-chevron" width="15" height="15" aria-hidden="true" />
                </button>
                <ul class="dropdown-menu aurora-rail-account-menu" aria-labelledby="aurora-rail-profile-menu">
                    <li><a class="dropdown-item" data-page-skeleton="profile-details"
                            href="{{ route('profile.edit', ['locale' => $railLocale]) }}"><x-lucide-user-round width="17"
                                height="17" aria-hidden="true" />{{ t('app_shell.profile') }}</a></li>
                    @if(\Illuminate\Support\Facades\Route::has('notifications.settings'))
                        <li><a class="dropdown-item" data-page-skeleton="profile-notifications"
                                href="{{ route('notifications.settings', ['locale' => $railLocale]) }}"><x-lucide-bell
                                    width="17" height="17" aria-hidden="true" />{{ t('notifications.settings') }}</a></li>
                    @endif
                    <li class="aurora-rail-profile-language">
                        <span class="aurora-rail-profile-language-label">
                            <x-lucide-globe width="17" height="17" aria-hidden="true" focusable="false" />
                            <span>{{ t('app_shell.language') }}</span>
                        </span>
                        <span class="aurora-rail-profile-language-options">
                            @php
                                $languageCodes = app(\App\Services\LocaleCatalog::class)->activeCodes();
                            @endphp
                            @if(count($languageCodes) > 2)
                                @include('layouts.partials.language-select')
                            @else
                                @foreach($languageCodes as $language)
                                    <a class="dropdown-item aurora-rail-menu-language"
                                        href="{{ route('lang.switch', ['locale' => $language]) }}" lang="{{ $language }}"
                                        hreflang="{{ $language }}" @if($railLocale === $language) aria-current="true"
                                        @endif>{{ strtoupper($language) }}</a>
                                @endforeach
                            @endif
                        </span>
                    </li>
                    @role('admin')
                    <li><a class="dropdown-item"
                            href="{{ route('admin.dashboard', ['locale' => $railLocale]) }}"><x-lucide-shield-check
                                width="17" height="17" aria-hidden="true" />{{ t('app_shell.admin') }}</a></li>
                    @endrole
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout', ['locale' => $railLocale]) }}">
                            @csrf
                            <button class="dropdown-item" type="submit"><x-lucide-log-out width="17" height="17"
                                    aria-hidden="true" />{{ t('app_shell.logout') }}</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    @endauth
    <button class="aurora-rail-toggle" type="button" data-rail-toggle hidden aria-controls="aurora-sidebar"
        aria-expanded="false" aria-label="{{ t('app_shell.sidebar_expand') }}"
        data-expand-label="{{ t('app_shell.sidebar_expand') }}"
        data-collapse-label="{{ t('app_shell.sidebar_collapse') }}">
        <span class="aurora-rail-expand-icon"><x-lucide-chevron-right class="aurora-icon" width="17" height="17"
                aria-hidden="true" focusable="false" /></span>
        <span class="aurora-rail-collapse-icon"><x-lucide-chevron-left class="aurora-icon" width="17" height="17"
                aria-hidden="true" focusable="false" /></span>
    </button>
</aside>