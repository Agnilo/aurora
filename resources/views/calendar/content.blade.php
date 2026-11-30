@php
    $locale = app()->getLocale();
    $base = ['locale' => $locale, 'date' => $calendar['selected'], 'view' => $calendar['view'], 'type' => $calendar['type'], 'status' => $calendar['status']];
    if ($calendar['category'] !== null)
        $base['category'] = $calendar['category'];
    $url = fn(array $changes = []) => route('calendar.index', array_replace($base, $changes));
    $create = fn(string $type, string $date) => route($type === 'task' ? 'tasks.create' : 'habits.create', ['locale' => $locale, 'calendar_date' => $date, 'calendar_view' => $calendar['view']]);
    $valid = fn(string $date) => $date >= \App\Services\PlanningCalendarService::MIN_DATE && $date <= \App\Services\PlanningCalendarService::MAX_DATE;
@endphp
<div data-apc-fragment>
    <section class="apc-panel" aria-label="{{ t('calendar.title') }}">
        <div class="apc-top">
            <div class="apc-navigation">
                @if($calendar['previous'])
                    <a class="apc-icon-button" data-apc-nav href="{{ $url(['date' => $calendar['previous']]) }}"
                        aria-label="{{ t('plans.calendar_previous') }}"><x-lucide-chevron-left width="19" height="19"
                            aria-hidden="true" /></a>
                @else
                    <span class="apc-icon-button is-disabled" aria-hidden="true"><x-lucide-chevron-left width="19"
                            height="19" /></span>
                @endif
                <h2 tabindex="-1" data-apc-heading>{{ $calendar['label'] }}</h2>
                @if($calendar['next'])
                    <a class="apc-icon-button" data-apc-nav href="{{ $url(['date' => $calendar['next']]) }}"
                        aria-label="{{ t('plans.calendar_next') }}"><x-lucide-chevron-right width="19" height="19"
                            aria-hidden="true" /></a>
                @else
                    <span class="apc-icon-button is-disabled" aria-hidden="true"><x-lucide-chevron-right width="19"
                            height="19" /></span>
                @endif
                <a class="apc-today" data-apc-nav
                    href="{{ $url(['date' => $calendar['today']]) }}">{{ t('plans.calendar_today') }}</a>
            </div>
            <nav class="apc-views" aria-label="{{ t('calendar.view') }}">
                @foreach(['month', 'week', 'day'] as $view)
                    <a data-apc-nav href="{{ $url(['view' => $view]) }}" @if($calendar['view'] === $view) aria-current="page"
                    @endif>{{ t('calendar.' . $view) }}</a>
                @endforeach
            </nav>
        </div>
        <form method="GET" action="{{ route('calendar.index', ['locale' => $locale]) }}" class="apc-filters"
            data-apc-filter>
            <input type="hidden" name="view" value="{{ $calendar['view'] }}">
            <label>{{ t('calendar.date') }}<input type="date" name="date" required value="{{ $calendar['selected'] }}"
                    min="1900-01-01" max="2100-12-31"></label>
            <label>{{ t('calendar.type') }}<select name="type">
                    @foreach(['all', 'task', 'habit', 'goal', 'milestone'] as $type)
                        <option value="{{ $type }}" @selected($calendar['type'] === $type)>{{ t('calendar.type_' . $type) }}
                        </option>
                    @endforeach
                </select></label>
            <label>{{ t('calendar.category') }}<select name="category">
                    <option value="">{{ t('calendar.all_categories') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected($calendar['category'] === (int) $category->id)>
                            {{ $category->translated_name }}</option>
                    @endforeach
                </select></label>
            <label>{{ t('calendar.status') }}<select name="status">
                    @foreach(['all', 'open', 'done'] as $status)
                        <option value="{{ $status }}" @selected($calendar['status'] === $status)>
                            {{ t('calendar.status_' . $status) }}</option>
                    @endforeach
                </select></label>
            <button type="submit" class="apc-filter-button"><x-lucide-filter width="16" height="16"
                    aria-hidden="true" />{{ t('calendar.apply') }}</button>
        </form>
        <div class="apc-legend">
            @foreach(['task' => 'list-checks', 'habit' => 'repeat-2', 'goal' => 'target', 'milestone' => 'flag'] as $type => $icon)
                <span><x-dynamic-component :component="'lucide-' . $icon" width="15" height="15"
                        aria-hidden="true" />{{ t('calendar.type_' . $type) }}</span>
            @endforeach
        </div>
        @if($calendar['view'] !== 'day')
            <div class="apc-weekdays" aria-hidden="true">
                @foreach(range(1, 7) as $day)
                    <span>{{ t('plans.day_' . $day) }}</span>
                @endforeach
            </div>
        @endif
        <div @class(['apc-grid', 'apc-' . $calendar['view']])>
            @foreach($calendar['days'] as $date => $day)
                @php
                    $outside = $calendar['view'] === 'month' && $day['date']->format('Y-m') !== $calendar['month'];
                    $limit = $calendar['view'] === 'month' ? 3 : count($day['events']);
                @endphp
                <section @class(['apc-day', 'is-outside' => $outside, 'is-today' => $date === $calendar['today']])
                    aria-label="{{ $day['date']->locale($locale)->isoFormat('LL') }}">
                    <header class="apc-day-head">
                        @if($valid($date))
                            <a data-apc-nav class="apc-day-number" href="{{ $url(['date' => $date, 'view' => 'day']) }}"
                                @if($date === $calendar['today']) aria-current="date" @endif>
                                {{ $calendar['view'] === 'day' ? $day['date']->locale($locale)->isoFormat('dddd') : $day['date']->format('j') }}
                            </a>
                        @else
                            <span class="apc-day-number">{{ $day['date']->format('j') }}</span>
                        @endif
                        @if($valid($date))
                            @if($calendar['view'] === 'day')
                                <div class="apc-create-links">
                                    <a class="apc-action" href="{{ $create('task', $date) }}"><x-lucide-plus width="16" height="16"
                                            aria-hidden="true" />{{ t('plans.new_task') }}</a>
                                    <a class="apc-action" href="{{ $create('habit', $date) }}"><x-lucide-plus width="16" height="16"
                                            aria-hidden="true" />{{ t('plans.new_habit') }}</a>
                                </div>
                            @else
                                <a data-apc-nav class="apc-add" href="{{ $url(['date' => $date, 'view' => 'day']) }}"
                                    aria-label="{{ t('calendar.open_day') }} {{ $date }}"
                                    title="{{ t('calendar.open_day') }}"><x-lucide-plus width="16" height="16"
                                        aria-hidden="true" /></a>
                            @endif
                        @endif
                    </header>
                    <div class="apc-events">
                        @foreach(array_slice($day['events'], 0, $limit) as $event)
                            @include('calendar.event', ['event' => $event])
                        @endforeach
                        @if(count($day['events']) > $limit && $valid($date))
                            <a class="apc-more" data-apc-nav
                                href="{{ $url(['date' => $date, 'view' => 'day']) }}">+{{ count($day['events']) - $limit }}
                                {{ t('calendar.more') }}</a>
                        @endif
                        @if(!$day['events'] && $calendar['view'] === 'day')
                            <p class="apc-empty">{{ t('calendar.empty_day') }}</p>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
        <p class="apc-note">{{ t('calendar.weekly_note') }}</p>
    </section>
    @if($calendar['unscheduledCount'] > 0)
        <section class="apc-panel apc-unscheduled">
            <header>
                <h2>{{ t('calendar.unscheduled') }} <small>{{ $calendar['unscheduledCount'] }}</small></h2>
                <a class="apc-today"
                    href="{{ route('plans.index', ['locale' => $locale, 'tab' => 'tasks']) }}">{{ t('calendar.all_tasks') }}</a>
            </header>
            <div class="apc-unscheduled-list">
                @foreach($calendar['unscheduled'] as $event)
                    @include('calendar.event', ['event' => $event])
                @endforeach
            </div>
        </section>
    @endif
</div>