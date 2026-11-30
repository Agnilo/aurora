@php
    $progressOnly = auth()->check() && app(\App\Services\Preferences\MotivationProfileService::class)->gamificationLevel(auth()->user()) === 'hidden';
    $mediumPriority = $progressOnly ? $priorities->first(fn($priority) => strtolower($priority->name) === 'medium') : null;
    $savedPriority = $progressOnly ? $priorities->first(fn($priority) => (int) $priority->id === (int) $record->priority_id) : null;
    $hiddenPriority = $savedPriority?->id ?? $mediumPriority?->id;
@endphp
@if($progressOnly && ($locked ?? false))
    <span data-progress-only-reward hidden></span>
@elseif($progressOnly && $systemXp && $hiddenPriority)
    <input type="hidden" name="priority_id" value="{{ $hiddenPriority }}" data-progress-only-reward>
@elseif($progressOnly && !$systemXp)
    @php
        $defaultPoints = $mediumPriority ? app(\App\Services\TaskXpService::class)->pointsForPriority((int) $mediumPriority->id) : 0;
        $hiddenPoints = $record->exists ? (int) $record->points : ((int) $record->points > 0 ? (int) $record->points : $defaultPoints);
    @endphp
    <input type="hidden" name="points" value="{{ $hiddenPoints }}" data-progress-only-reward>
@elseif (!($locked ?? false))
    @if ($systemXp)
        <label>
            {{ t('goals.form.difficulty') }}

            <select name="priority_id" required>
                <option value="">{{ t('plans.select') }}</option>

                @foreach ($priorities as $priority)
                    <option value="{{ $priority->id }}" @selected(old('priority_id', $record->priority_id) == $priority->id)>
                        {{ t('goals.form.difficulty.' . strtolower($priority->name)) }}
                    </option>
                @endforeach
            </select>
        </label>
    @else
        <label>
            {{ t('plans.reward') }}

            <input type="number" name="points" min="0" max="100000" step="1" required
                value="{{ old('points', $record->points ?? 0) }}">
        </label>
    @endif
@else
    <p class="pl-hint">
        {{ t('plans.historical_xp') }}: {{ $record->points }} XP
    </p>
@endif