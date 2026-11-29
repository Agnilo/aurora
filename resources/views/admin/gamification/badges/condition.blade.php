@php
    $conditionKey = \App\Services\BadgeRules::thresholdKey($categoryKey);
    $conditionLabel = match ($categoryKey) {
        'task' => t('admin.tasks_completed_count'),
        'habit' => t('badges.habits_completed_count'),
        'goals' => t('admin.goals_completed_count'),
        'milestones' => t('admin.milestones_completed_count'),
        'streak' => t('admin.consistency.streak_days'),
        'level' => t('admin.level_reached'),
        'general' => t('badges.event'),
        default => '',
    };
    $field = $categoryKey === 'general' ? 'event' : $conditionKey;
    $value = $categoryKey === 'general' ? \App\Services\BadgeRules::event($badge?->condition) : \App\Services\BadgeRules::threshold($categoryKey, $badge?->condition);
@endphp
@if($field)
    <div class="condition-field {{ $dynamic ? 'd-none' : 'mb-4' }}" data-category="{{ $categoryKey }}">
        <label class="form-label" for="badge-condition-{{ $categoryKey }}">{{ $conditionLabel }}</label>
        @if($categoryKey === 'general')
            <select id="badge-condition-{{ $categoryKey }}" name="condition[event]"
                class="form-select @error('condition.event') is-invalid @enderror" @if($dynamic) disabled @else required @endif>
                <option value="">{{ t('admin.consistency.choose') }}</option>
                @foreach(\App\Services\BadgeRules::EVENTS as $event)
                    <option value="{{ $event }}" @selected(old('condition.event', $value) === $event)>
                        {{ t('badges.event_' . $event) }}</option>
                @endforeach
            </select>
        @else
            <input id="badge-condition-{{ $categoryKey }}" type="number" name="condition[{{ $field }}]"
                value="{{ old('condition.' . $field, $value) }}"
                class="form-control @error('condition.' . $field) is-invalid @enderror" min="1" max="1000000" @if($dynamic)
                disabled @else required @endif>
        @endif
        @error('condition.' . $field)
        <div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif