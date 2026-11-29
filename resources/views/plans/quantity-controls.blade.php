@php
    $isHabit = $record instanceof \App\Models\Habit;
    $quantity = (int) ($isHabit ? $record->currentCompletion?->quantity_progress : $record->quantity_progress);
    $target = (int) $record->quantity_target;
    $available = $isHabit ? $record->dueToday() : !$record->archived_at;
    $url = route($isHabit ? 'habits.complete' : 'tasks.toggle-complete', ['locale' => app()->getLocale(), ($isHabit ? 'habit' : 'task') => $record]);
@endphp
<div class="aq-controls" data-quantity-control data-key="{{ $isHabit ? 'habit' : 'task' }}-{{ $record->id }}"
    data-target="{{ $target }}" data-error="{{ t('quantity.update_error') }}"
    data-available="{{ $available ? '1' : '0' }}">
    <div class="aq-count"><span data-quantity-value>{{ $quantity }}</span> / {{ $target }}
        <span>{{ $record->quantity_unit }}</span></div>
    <div class="aq-adjust">
        @if($available)
            <form method="POST" action="{{ $url }}" data-quantity-adjust>
                @csrf
                <button type="submit" name="direction" value="decrease"
                    aria-label="{{ t('quantity.decrease') }}: {{ $record->title }}" @disabled($quantity <= 0)><x-lucide-minus
                        class="aurora-icon" width="14" height="14" aria-hidden="true" /></button>
            </form>
        @endif
        <div class="aq-meter" role="progressbar" aria-label="{{ $record->title }}" aria-valuemin="0"
            aria-valuemax="{{ $target }}" aria-valuenow="{{ $quantity }}"><span
                style="width:{{ $target > 0 ? min(100, 100 * $quantity / $target) : 0 }}%"></span></div>
        @if($available)
            <form method="POST" action="{{ $url }}" data-quantity-adjust>
                @csrf
                <button type="submit" name="direction" value="increase"
                    aria-label="{{ t('quantity.increase') }}: {{ $record->title }}" @disabled($quantity >= $target)><x-lucide-plus class="aurora-icon" width="14" height="14" aria-hidden="true" /></button>
            </form>
        @endif
    </div>
</div>