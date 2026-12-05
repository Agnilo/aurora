@extends('layouts.app')

@section('title', t('plans.habit') . ' | Aurora')

@section('content')
    <div class="container pl-page pl-form-page">
        @php
            $fromCalendar = !$habit->exists && request()->filled('calendar_date');
            $backUrl = $fromCalendar ? route('calendar.index', ['locale' => app()->getLocale(), 'date' => request()->query('calendar_date'), 'view' => request()->query('calendar_view', 'day')]) : route('plans.index', ['locale' => app()->getLocale(), 'tab' => 'habits']);
        @endphp
        <a class="pl-back" href="{{ $backUrl }}">
            <x-lucide-arrow-left class="aurora-icon" width="20" height="20" aria-hidden="true" focusable="false" />
            {{ t($fromCalendar ? 'calendar.title' : 'plans.habits') }}
        </a>

        <h1>{{ t($habit->exists ? 'plans.edit_habit' : 'plans.new_habit') }}</h1>
        <p class="pl-form-intro">{{ t('plans.form.habit_intro') }}</p>

        <form class="pl-panel pl-form pl-editor" data-plan-editor="habit" method="POST"
            action="{{ $habit->exists ? route('habits.update', ['locale' => app()->getLocale(), 'habit' => $habit]) : route('habits.store', ['locale' => app()->getLocale(), 'goal' => request()->query('goal'), 'calendar_date' => request()->query('calendar_date'), 'calendar_view' => request()->query('calendar_view')]) }}">
            @csrf
            @if ($habit->exists)
                @method('PUT')
            @endif

            @if (!$habit->exists && $habit->source_task_id)
                <input type="hidden" name="source_task_id" value="{{ $habit->source_task_id }}">
                <p class="pl-hint">{{ t('plans.convert_hint') }}</p>
            @endif

            <div class="pl-editor-section">
                <label>
                    {{ t('plans.form.habit_name') }}
                    <input name="title" required maxlength="255" placeholder="{{ t('plans.form.habit_example') }}"
                        value="{{ old('title', $habit->title) }}">
                </label>

                @include('plans.assignment-fields', ['record' => $habit])
            </div>

            <section class="pl-editor-section" aria-labelledby="habit-schedule-heading">
                <div class="pl-info-heading">
                    <h2 id="habit-schedule-heading">{{ t('plans.form.how_often') }}</h2>
                    @if ($scheduleLocked)
                        <x-plan-info id="habit-schedule-info" :label="t('plans.form.how_often')"
                            :message="t('plans.schedule_locked')" />
                    @endif
                </div>

                <fieldset class="pl-presets" data-habit-presets hidden @disabled($scheduleLocked)>
                    <legend class="pl-sr-only">{{ t('plans.form.how_often') }}</legend>
                    @foreach (['everyday', 'workdays', 'custom', 'weekly'] as $preset)
                        <label class="pl-preset">
                            <input type="radio" name="schedule_preset" value="{{ $preset }}" @disabled($scheduleLocked)>
                            <span>{{ t('plans.form.' . $preset) }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <label data-frequency-fallback>
                    {{ t('plans.frequency') }}
                    <select name="frequency" data-habit-frequency @disabled($scheduleLocked)>
                        @foreach (['daily', 'weekly'] as $frequency)
                            <option value="{{ $frequency }}" @selected(($scheduleLocked ? $habit->frequency : old('frequency', $habit->frequency)) === $frequency)>
                                {{ t('plans.' . $frequency) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                @if ($scheduleLocked)
                    <input type="hidden" name="frequency" value="{{ $habit->frequency }}">
                @endif

                <fieldset class="pl-days" data-habit-days>
                    <legend>{{ t('plans.days') }}</legend>
                    @foreach (range(1, 7) as $day)
                        <label>
                            <input type="checkbox" name="weekdays[]" value="{{ $day }}"
                                @checked(in_array($day, $scheduleLocked ? ($habit->weekdays ?? []) : old('weekdays', session()->hasOldInput() ? [] : ($habit->weekdays ?? []))))
                                @disabled($scheduleLocked)>
                            <span>{{ t('plans.day_' . $day) }}</span>
                        </label>
                        @if ($scheduleLocked && in_array($day, $habit->weekdays ?? []))
                            <input type="hidden" name="weekdays[]" value="{{ $day }}">
                        @endif
                    @endforeach
                </fieldset>
            </section>

            @include('plans.quantity-fields', ['record' => $habit, 'quantityLocked' => $scheduleLocked])

            <div class="pl-editor-section">
                @include('plans.reward-fields', ['record' => $habit, 'rewardHint' => t('plans.habit_reward_hint')])
            </div>

            <details class="pl-more" @if ($errors->any() || $habit->exists || old('description')) open @endif>
                <summary>{{ t('plans.form.more') }}</summary>
                <div class="pl-more-content">
                    <label>
                        {{ t('plans.description') }}
                        <textarea name="description" maxlength="10000" rows="3">{{ old('description', $habit->description) }}</textarea>
                    </label>

                    <div class="pl-fields">
                        <label>
                            {{ t('plans.starts') }}
                            <input type="date" name="starts_on" required
                                value="{{ $scheduleLocked ? $habit->starts_on?->format('Y-m-d') : old('starts_on', $habit->starts_on?->format('Y-m-d')) }}"
                                @disabled($scheduleLocked)>
                        </label>
                        @if ($scheduleLocked)
                            <input type="hidden" name="starts_on" value="{{ $habit->starts_on?->format('Y-m-d') }}">
                        @endif
                        <label>
                            {{ t('plans.ends') }}
                            <input type="date" name="ends_on"
                                value="{{ old('ends_on', $habit->ends_on?->format('Y-m-d')) }}">
                        </label>
                    </div>

                    <label>
                        {{ t('plans.timezone') }}
                        <select name="timezone" @disabled($scheduleLocked)>
                            @foreach (timezone_identifiers_list() as $zone)
                                <option @selected(($scheduleLocked ? $habit->timezone : old('timezone', $habit->timezone)) === $zone)>{{ $zone }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($scheduleLocked)
                        <input type="hidden" name="timezone" value="{{ $habit->timezone }}">
                    @endif
                </div>
            </details>

            <div class="pl-editor-actions">
                <button class="pl-primary" type="submit">
                    {{ t($habit->exists ? 'plans.save' : 'plans.form.create_habit') }}
                </button>
                <a href="{{ $backUrl }}">
                    {{ t('plans.form.cancel') }}
                </a>
            </div>
        </form>

        @if ($habit->exists)
            <form class="pl-secondary-actions" method="POST"
                action="{{ route('habits.archive', ['locale' => app()->getLocale(), 'habit' => $habit]) }}">
                @csrf
                <button class="pl-secondary">{{ t($habit->archived_at ? 'plans.restore' : 'plans.pause') }}</button>
            </form>

            <section class="pl-panel">
                <h2>{{ t('plans.history') }}</h2>
                @forelse ($history as $entry)
                    <div class="pl-row">
                        <span>{{ $entry->period_start->format('Y-m-d') }}</span>
                        <span>@if($habit->quantity_target){{ (int) $entry->quantity_progress }} / {{ $habit->quantity_target }}
                        {{ $habit->quantity_unit }}@else{{ t($entry->completed_at ? 'plans.completed' : 'plans.undone') }}@endif</span>
                        <span class="pl-number aurora-reward">{{ $entry->completed_at ? $entry->awarded_xp : 0 }} XP</span>
                    </div>
                @empty
                    <p>{{ t('plans.empty_history') }}</p>
                @endforelse
                {{ $history->withQueryString()->links('plans.pagination') }}
            </section>
        @endif
    </div>
@endsection
