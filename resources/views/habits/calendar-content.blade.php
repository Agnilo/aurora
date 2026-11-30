@php
    $base = ['locale' => app()->getLocale(), 'tab' => 'habits', 'status' => $status, 'page' => request()->integer('page', 1)];
    $weekUrl = fn($date, $page = 1) => route('plans.index', $base + ['week' => $date, 'calendar_page' => $page]);
    $states = ['done', 'missed', 'partial', 'pending', 'future', 'unscheduled'];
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
            <span class="ahc-range" aria-live="polite">{{ $calendar['start']->format('Y-m-d') }} –
                {{ $calendar['end']->format('Y-m-d') }}</span>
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
        <form class="ahc-date-form" method="GET" action="{{ route('plans.index', ['locale' => app()->getLocale()]) }}"
            data-calendar-date-form>
            <input type="hidden" name="tab" value="habits">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="page" value="{{ $base['page'] }}">
            <input type="date" name="week" value="{{ $calendar['selected'] }}"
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
    <div class="ahc-scroll" tabindex="0" role="region" aria-label="{{ t('plans.calendar_title') }}">
        <table class="ahc-table" aria-label="{{ t('plans.calendar_title') }}">
            <thead>
                <tr>
                    <th scope="col">{{ t('plans.habit') }}</th>
                    @foreach($calendar['days'] as $day)
                        <th scope="col" @class(['ahc-today-column' => $day->toDateString() === $calendar['today']])
                            @if($day->toDateString() === $calendar['today']) aria-current="date" @endif>
                            <span>{{ t('plans.day_' . $day->dayOfWeekIso) }}</span>
                            <small>{{ $day->format('m-d') }}</small>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($calendar['rows'] as $row)
                @php($habit = $row['habit'])
                <tr>
                    <th scope="row" class="ahc-name">
                        <a
                            href="{{ route('habits.edit', ['locale' => app()->getLocale(), 'habit' => $habit]) }}">{{ $habit->title }}</a>
                        <small>{{ $habit->category?->translated_name }}@if($habit->quantity_target) |
                        {{ $habit->quantity_target }} {{ $habit->quantity_unit }}@endif</small>
                    </th>
                    @foreach($row['cells'] as $cell)
                        <td @if($row['weekly']) colspan="7" class="ahc-weekly" @endif>
                            @include('habits.calendar-cell', ['cell' => $cell, 'weekly' => $row['weekly']])
                        </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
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
            <span><span class="ahc-legend-dot is-{{ $state }}"
                    aria-hidden="true"></span>{{ t('plans.calendar_' . $state) }}</span>
        @endforeach
    </div>
</div>