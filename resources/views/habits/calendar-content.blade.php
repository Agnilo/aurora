@php
    $onDashboard = ($calendarContext ?? null) === 'dashboard';
    $calendarRoute = $onDashboard ? 'dashboard' : 'plans.index';
    $weekParam = $onDashboard ? 'habit_week' : 'week';
    $base = $onDashboard
        ? ['locale' => app()->getLocale(), 'tasks' => request()->query('tasks', 'active'), 'week' => request()->query('week')]
        : ['locale' => app()->getLocale(), 'tab' => 'habits', 'status' => $status, 'page' => request()->integer('page', 1)];
    $weekUrl = fn($date, $page = 1) => route($calendarRoute, $base + [$weekParam => $date, 'calendar_page' => $page]);
    $states = ['done', 'missed', 'partial', 'pending', 'future', 'unscheduled'];
    $dailyRows = $calendar['rows']->where('weekly', false);
    $weeklyRows = $calendar['rows']->where('weekly', true);
@endphp
<div class="ahc-content" data-calendar-fragment data-week="{{ $calendar['selected'] }}"
    data-calendar-page="{{ $calendar['page'] }}">
    <div class="ahc-toolbar">
        <div class="ahc-nav" aria-label="{{ t('plans.calendar_navigation') }}" role="group">
            @if($calendar['previous'])
                <a class="ahc-button" data-calendar-nav="previous" href="{{ $weekUrl($calendar['previous']) }}"
                    aria-label="{{ t('plans.calendar_previous') }}"
                    title="{{ t('plans.calendar_previous') }}"><x-lucide-chevron-left width="18" height="18"
                        aria-hidden="true" /></a>
            @else
                <span class="ahc-button is-disabled" aria-hidden="true"><x-lucide-chevron-left width="18"
                        height="18" /></span>
            @endif
            <span class="ahc-range" aria-live="polite">{{ $calendar['start']->locale(app()->getLocale())->isoFormat('D MMM') }} –
                {{ $calendar['end']->locale(app()->getLocale())->isoFormat('D MMM YYYY') }}</span>
            @if($calendar['next'])
                <a class="ahc-button" data-calendar-nav="next" href="{{ $weekUrl($calendar['next']) }}"
                    aria-label="{{ t('plans.calendar_next') }}"
                    title="{{ t('plans.calendar_next') }}"><x-lucide-chevron-right width="18" height="18"
                        aria-hidden="true" /></a>
            @else
                <span class="ahc-button is-disabled" aria-hidden="true"><x-lucide-chevron-right width="18"
                        height="18" /></span>
            @endif
        </div>
        <form class="ahc-date-form" method="GET" action="{{ route($calendarRoute, ['locale' => app()->getLocale()] + ($onDashboard ? [] : ['tab' => 'habits'])) }}"
            data-calendar-date-form>
            @if($onDashboard)
                <input type="hidden" name="tasks" value="{{ $base['tasks'] }}">
                @if($base['week'])
                    <input type="hidden" name="week" value="{{ $base['week'] }}">
                @endif
            @else
                @if(app()->getLocale() !== 'lt')
                    <input type="hidden" name="tab" value="habits">
                @endif
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="hidden" name="page" value="{{ $base['page'] }}">
            @endif
            <input type="date" name="{{ $weekParam }}" value="{{ $calendar['selected'] }}"
                min="{{ \App\Services\HabitCalendarService::MIN_DATE }}"
                max="{{ \App\Services\HabitCalendarService::MAX_DATE }}" required data-week-picker
                aria-label="{{ t('plans.calendar_pick_date') }}" title="{{ t('plans.calendar_pick_date') }}">
            <button class="ahc-button ahc-date-submit" type="submit"
                aria-label="{{ t('plans.calendar_pick_date') }}"><x-lucide-arrow-right width="18" height="18"
                    aria-hidden="true" /></button>
            <a class="ahc-today" data-calendar-nav="today"
                href="{{ $weekUrl($calendar['today']) }}">{{ t('plans.calendar_today') }}</a>
        </form>
    </div>
    @if($calendar['rows']->isEmpty())
        <p class="pl-empty ahc-empty">{{ t('plans.calendar_empty') }}</p>
    @else
        @if($dailyRows->isNotEmpty())
            <section class="ahc-group" aria-label="{{ t('plans.calendar_daily_habits') }}">
                <h3 class="ahc-group-title">{{ t('plans.calendar_daily_habits') }}</h3>
                <div class="ahc-scroll" tabindex="0" role="region" aria-label="{{ t('plans.calendar_daily_habits') }}">
                    <table class="ahc-table" aria-label="{{ t('plans.calendar_daily_habits') }}">
                        <thead>
                            <tr>
                                <th scope="col">{{ t('plans.habit') }}</th>
                                @foreach($calendar['days'] as $day)
                                    @php($isToday = $day->toDateString() === $calendar['today'])
                                    <th scope="col" @class(['ahc-today-column' => $isToday]) @if($isToday) aria-current="date" @endif>
                                        <span>{{ t('plans.day_' . $day->dayOfWeekIso) }}</span>
                                        <small>{{ $day->format('d') }}</small>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailyRows as $row)
                                @php($habit = $row['habit'])
                                <tr>
                                    <th scope="row" class="ahc-name">
                                        @include('habits.calendar-name', ['habit' => $habit])
                                    </th>
                                    @foreach($row['cells'] as $index => $cell)
                                        <td @class(['ahc-today-column' => $calendar['days'][$index]->toDateString() === $calendar['today']])>
                                            @include('habits.calendar-cell', ['cell' => $cell, 'habit' => $habit, 'weekly' => false])
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
        @if($weeklyRows->isNotEmpty())
            <section class="ahc-group ahc-weekly-group" aria-label="{{ t('plans.calendar_weekly_habits') }}">
                <h3 class="ahc-group-title">{{ t('plans.calendar_weekly_habits') }}</h3>
                <div class="ahc-weekly-list">
                    @foreach($weeklyRows as $row)
                        @php($habit = $row['habit'])
                        <div class="ahc-weekly-row">
                            <div class="ahc-name">@include('habits.calendar-name', ['habit' => $habit])</div>
                            @include('habits.calendar-cell', ['cell' => $row['cells'][0], 'habit' => $habit, 'weekly' => true])
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
    @if($calendar['lastPage'] > 1)
        <nav class="ahc-pagination" aria-label="{{ t('plans.calendar_pages') }}">
            @if($calendar['page'] > 1)
                <a class="ahc-button" data-calendar-nav="page-previous"
                    href="{{ $weekUrl($calendar['selected'], $calendar['page'] - 1) }}"
                    aria-label="{{ t('plans.calendar_previous_page') }}"><x-lucide-chevron-left width="16" height="16"
                        aria-hidden="true" /></a>
            @endif
            <span>{{ $calendar['page'] }} / {{ $calendar['lastPage'] }}</span>
            @if($calendar['page'] < $calendar['lastPage'])
                <a class="ahc-button" data-calendar-nav="page-next"
                    href="{{ $weekUrl($calendar['selected'], $calendar['page'] + 1) }}"
                    aria-label="{{ t('plans.calendar_next_page') }}"><x-lucide-chevron-right width="16" height="16"
                        aria-hidden="true" /></a>
            @endif
        </nav>
    @endif
    <div class="ahc-legend">
        @foreach($states as $state)
            <span>@include('habits.calendar-mark', ['state' => $state]){{ t('plans.calendar_' . $state) }}</span>
        @endforeach
    </div>
</div>