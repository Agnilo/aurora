@php
    $state = $cell['state'];
    $target = $cell['target'];
    $progress = $cell['progress'];
    $quantitative = $target > 0;
    $actionable = $cell['actionable'];
    $done = $state === 'done';
    $label = t('plans.calendar_' . $state) . ($cell['quantity'] !== null ? ' | ' . $cell['quantity'] : '');
    $action = route('habits.complete', ['locale' => app()->getLocale(), 'habit' => $habit]);
    $toggleLabel = t($done ? 'plans.undo' : 'plans.complete');
@endphp
<div @class(['ahc-cell', 'ahc-cell--weekly' => $weekly, 'ahc-cell--daily' => !$weekly, 'ahc-cell--actionable' => $actionable, 'is-' . $state])>
    @if($weekly || ($quantitative && $actionable))
        @if($quantitative && $actionable)
            <div class="aq-controls ahc-quantity-controls" data-quantity-control data-key="habit-{{ $habit->id }}"
                data-target="{{ $target }}" data-error="{{ t('quantity.update_error') }}" data-available="1">
                <div class="aq-count"><span data-quantity-value>{{ $progress }}</span> / {{ $target }}
                    @if($weekly){{ $habit->quantity_unit }}@endif</div>
                <div class="aq-adjust">
                    <form method="POST" action="{{ $action }}" data-quantity-adjust>
                        @csrf
                        <button type="submit" name="direction" value="decrease"
                            aria-label="{{ t('quantity.decrease') }}: {{ $habit->title }}" @disabled($progress <= 0)><x-lucide-minus width="13" height="13" aria-hidden="true" /></button>
                    </form>
                    <div class="aq-meter" role="progressbar" aria-label="{{ $habit->title }}" aria-valuemin="0"
                        aria-valuemax="{{ $target }}" aria-valuenow="{{ $progress }}"><span
                            style="width: {{ min(100, 100 * $progress / $target) }}%"></span></div>
                    <form method="POST" action="{{ $action }}" data-quantity-adjust>
                        @csrf
                        <button type="submit" name="direction" value="increase"
                            aria-label="{{ t('quantity.increase') }}: {{ $habit->title }}" @disabled($progress >= $target)><x-lucide-plus width="13" height="13" aria-hidden="true" /></button>
                    </form>
                </div>
            </div>
        @elseif($weekly)
            @php
                $weeklyTarget = $quantitative ? $target : 1;
                $weeklyProgress = $quantitative ? $progress : (int) $done;
            @endphp
            <div class="ahc-week-progress">
                @if($state !== 'unscheduled')
                    <div class="ahc-progress-copy"><span>{{ $weeklyProgress }} / {{ $weeklyTarget }}
                            @if($quantitative){{ $habit->quantity_unit }}@endif</span></div>
                    <div class="ahc-progress-track" role="progressbar" aria-label="{{ $habit->title }}" aria-valuemin="0"
                        aria-valuemax="{{ $weeklyTarget }}" aria-valuenow="{{ $weeklyProgress }}"><span
                            style="width: {{ min(100, 100 * $weeklyProgress / $weeklyTarget) }}%"></span></div>
                @endif
            </div>
        @endif
    @endif
    @if($actionable && !$quantitative)
        <form class="ahc-toggle-form" method="POST" action="{{ $action }}" data-plan-submit>
            @csrf
            <input type="hidden" name="completed" value="{{ $done ? 0 : 1 }}">
            <button type="submit" class="ahc-toggle" aria-pressed="{{ $done ? 'true' : 'false' }}"
                aria-label="{{ $toggleLabel }}: {{ $habit->title }}" title="{{ $toggleLabel }}">
                @include('habits.calendar-mark', ['state' => $state])
                @if($weekly)<span>{{ $toggleLabel }}</span>@endif
            </button>
        </form>
    @else
        <span class="ahc-state" title="{{ $label }}">
            @include('habits.calendar-mark', ['state' => $state])
            @if($weekly)<span>{{ t('plans.calendar_' . $state) }}</span>@else<span
            class="visually-hidden">{{ $label }}</span>@endif
        </span>
    @endif
    @if(!$weekly && $quantitative && !$actionable && $cell['quantity'] !== null)
        <small class="ahc-quantity" aria-hidden="true">{{ $cell['quantity'] }}</small>
    @endif
</div>