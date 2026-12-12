@extends('layouts.app')

@section('title', t('calendar.google_title') . ' | Aurora')

@section('content')
    <div class="container goals-page pl-page apc-page agc-page">
        <header class="gp-heading agc-heading">
            <div>
                <h1>{{ t('calendar.google_title') }}</h1>
                <p class="gp-description">{{ t('calendar.google_description') }}</p>
            </div>
            <a class="agc-button agc-button--secondary" data-page-skeleton="calendar"
                href="{{ route('calendar.index', ['locale' => $locale]) }}">
                <x-lucide-arrow-left class="aurora-icon" width="17" height="17" aria-hidden="true" />
                {{ t('calendar.title') }}
            </a>
        </header>

        <section class="agc-card" aria-labelledby="agc-service-title">
            <div class="agc-service">
                <div class="agc-service-icon" aria-hidden="true">
                    <x-lucide-calendar-days class="aurora-icon" width="26" height="26" />
                </div>
                <div class="agc-copy">
                    <h2 id="agc-service-title">Google Calendar</h2>
                    <p class="agc-connection" data-connected="{{ $connected ? 'true' : 'false' }}">
                        <span class="agc-status-dot" aria-hidden="true"></span>
                        {{ t($connected ? 'calendar.google_ui_connected' : 'calendar.google_ui_disconnected') }}
                    </p>
                </div>
                @if($connected)
                    <form method="POST" action="{{ route('calendar.google.sync', ['locale' => $locale]) }}" class="agc-action">
                        @csrf
                        <button class="agc-button agc-button--primary" type="submit" @disabled(!$configured)>
                            <x-lucide-refresh-cw class="aurora-icon" width="17" height="17" aria-hidden="true" />
                            {{ t('calendar.google_sync_now') }}
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('calendar.google.connect', ['locale' => $locale]) }}"
                        class="agc-action">
                        @csrf
                        <button class="agc-button agc-button--primary" type="submit" @disabled(!$configured)>
                            {{ t('calendar.google_connect') }}
                        </button>
                    </form>
                @endif
            </div>
            <p class="agc-scope">{{ t($connected ? 'calendar.google_type_scope' : 'calendar.google_scope') }}</p>
            @if(!$connected && $autoStatus === 'reconnect')
                <p class="agc-notice agc-notice--warning" role="status">{{ t('calendar.google_reconnect_required') }}</p>
            @endif
            @unless($connected)
                <p class="agc-scope">{{ t('calendar.google_privacy_notice') }}</p>
            @endunless
            @unless($configured)
                <p class="agc-notice agc-notice--warning" role="status">{{ t('calendar.google_not_configured') }}</p>
            @endunless
            @if($connected && is_array(session('google_sync_result')))
                <div class="agc-result" role="status">
                    <h3>{{ t('calendar.google_ui_result') }}</h3>
                    <div class="agc-result-grid">
                        @foreach(['created', 'updated', 'deleted', 'unchanged'] as $metric)
                            <div class="agc-metric">
                                <strong>{{ (int) session('google_sync_result.' . $metric, 0) }}</strong>
                                <span>{{ t('calendar.google_ui_' . $metric) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        @if($connected)
            <section class="agc-card agc-settings" aria-labelledby="agc-settings-title">
                <h2 id="agc-settings-title">{{ t('calendar.google_ui_settings') }}</h2>
                <div class="agc-copy">
                    <p>{{ t('calendar.google_type_hint') }}</p>
                </div>
                <div class="agc-setting">
                    <div class="agc-setting-icon" aria-hidden="true">
                        <x-lucide-refresh-cw class="aurora-icon" width="21" height="21" />
                    </div>
                    <div class="agc-copy">
                        <h3 id="agc-auto-title">{{ t('calendar.google_auto_title') }}</h3>
                        <p>{{ t('calendar.google_ui_auto_description') }}</p>
                        <div class="agc-meta">

                            @if($autoAt)
                                <span>{{ t('calendar.google_auto_last_attempt', ['date' => \Carbon\CarbonImmutable::parse($autoAt, config('app.timezone'))->setTimezone('Europe/Vilnius')->format('Y-m-d H:i')]) }}</span>
                            @else
                                <span>{{ t('calendar.google_ui_no_attempt') }}</span>
                            @endif
                        </div>
                        @if(in_array($autoStatus, ['ok', 'partial', 'failed', 'reconnect'], true))
                            <p class="agc-auto-status" data-status="{{ $autoStatus }}" role="status">
                                {{ t('calendar.google_auto_status_' . $autoStatus) }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('calendar.google.automatic', ['locale' => $locale]) }}"
                        class="agc-toggle-form">
                        @csrf
                        <input type="hidden" name="enabled" value="{{ $automatic ? '0' : '1' }}">
                        <button class="agc-switch" type="submit" role="switch"
                            aria-checked="{{ $automatic ? 'true' : 'false' }}" aria-labelledby="agc-auto-title"
                            title="{{ t($automatic ? 'calendar.google_auto_turn_off' : 'calendar.google_auto_turn_on') }}"
                            @disabled(!$automatic && !$configured)>
                            <span aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
                <div class="agc-setting">
                    <div class="agc-setting-icon" aria-hidden="true">
                        <x-lucide-list-checks class="aurora-icon" width="21" height="21" />
                    </div>
                    <div class="agc-copy">
                        <h3 id="agc-tasks-title">{{ t('calendar.google_type_tasks_title') }}</h3>
                        <p>{{ t('calendar.google_type_tasks_description') }}</p>
                    </div>
                    <form method="POST" action="{{ route('calendar.google.activity-type', ['locale' => $locale]) }}"
                        class="agc-toggle-form">
                        @csrf
                        <input type="hidden" name="type" value="tasks">
                        <input type="hidden" name="enabled" value="{{ $syncTypes['tasks'] ? '0' : '1' }}">
                        <button class="agc-switch" type="submit" role="switch"
                            aria-checked="{{ $syncTypes['tasks'] ? 'true' : 'false' }}" aria-labelledby="agc-tasks-title">
                            <span aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
                <div class="agc-setting">
                    <div class="agc-setting-icon" aria-hidden="true">
                        <x-lucide-target class="aurora-icon" width="21" height="21" />
                    </div>
                    <div class="agc-copy">
                        <h3 id="agc-goals-title">{{ t('calendar.google_type_goals_title') }}</h3>
                        <p>{{ t('calendar.google_type_goals_description') }}</p>
                    </div>
                    <form method="POST" action="{{ route('calendar.google.activity-type', ['locale' => $locale]) }}"
                        class="agc-toggle-form">
                        @csrf
                        <input type="hidden" name="type" value="goals">
                        <input type="hidden" name="enabled" value="{{ $syncTypes['goals'] ? '0' : '1' }}">
                        <button class="agc-switch" type="submit" role="switch"
                            aria-checked="{{ $syncTypes['goals'] ? 'true' : 'false' }}" aria-labelledby="agc-goals-title">
                            <span aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
                <div class="agc-setting">
                    <div class="agc-setting-icon" aria-hidden="true">
                        <x-lucide-flag class="aurora-icon" width="21" height="21" />
                    </div>
                    <div class="agc-copy">
                        <h3 id="agc-milestones-title">{{ t('calendar.google_type_milestones_title') }}</h3>
                        <p>{{ t('calendar.google_type_milestones_description') }}</p>
                    </div>
                    <form method="POST" action="{{ route('calendar.google.activity-type', ['locale' => $locale]) }}"
                        class="agc-toggle-form">
                        @csrf
                        <input type="hidden" name="type" value="milestones">
                        <input type="hidden" name="enabled" value="{{ $syncTypes['milestones'] ? '0' : '1' }}">
                        <button class="agc-switch" type="submit" role="switch"
                            aria-checked="{{ $syncTypes['milestones'] ? 'true' : 'false' }}"
                            aria-labelledby="agc-milestones-title">
                            <span aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
                <div class="agc-setting">
                    <div class="agc-setting-icon" aria-hidden="true">
                        <x-lucide-repeat class="aurora-icon" width="21" height="21" />
                    </div>
                    <div class="agc-copy">
                        <h3 id="agc-habits-title">{{ t('calendar.google_habits_title') }}</h3>
                        <p>{{ t('calendar.google_habits_description') }}</p>
                    </div>
                    <form method="POST" action="{{ route('calendar.google.habits', ['locale' => $locale]) }}"
                        class="agc-toggle-form">
                        @csrf
                        <input type="hidden" name="enabled" value="{{ $syncHabits ? '0' : '1' }}">
                        <button class="agc-switch" type="submit" role="switch"
                            aria-checked="{{ $syncHabits ? 'true' : 'false' }}" aria-labelledby="agc-habits-title"
                            title="{{ t($syncHabits ? 'calendar.google_habits_turn_off' : 'calendar.google_habits_turn_on') }}">
                            <span aria-hidden="true"></span>
                        </button>
                    </form>
                </div>
            </section>
            <div class="agc-footer">
                <p>{{ t('calendar.google_ui_disconnect_hint') }}</p>
                <form method="POST" action="{{ route('calendar.google.disconnect', ['locale' => $locale]) }}">
                    @csrf
                    <button class="agc-button agc-button--disconnect" type="submit">
                        <x-lucide-log-out class="aurora-icon" width="17" height="17" aria-hidden="true" />
                        {{ t('calendar.google_disconnect') }}
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection