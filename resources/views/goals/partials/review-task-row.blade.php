@php
    $done = $task->completed_at !== null;
    $archived = $task->archived_at !== null;
@endphp
<div class="pl-row gr-task-row {{ $done ? 'is-done' : '' }}">
    @if(!$archived)

        @if($task->quantity_target)
            <span class="aq-readonly" aria-hidden="true">@if($task->completed_at)<x-lucide-check class="aurora-icon" width="16"
            height="16" />@else<x-lucide-list-checks class="aurora-icon" width="16" height="16" />@endif</span>
        @else
            <form method="POST" action="{{ route('tasks.toggle-complete', ['locale' => app()->getLocale(), 'task' => $task]) }}"
                data-plan-submit>
                @csrf
                <input type="hidden" name="completed" value="{{ $done ? 0 : 1 }}">
                <button type="submit" class="pl-check" aria-pressed="{{ $done ? 'true' : 'false' }}"
                    aria-label="{{ t($done ? 'plans.undo' : 'plans.complete') }}: {{ $task->title }}">
                    @if($done)
                        <x-lucide-check class="aurora-icon" width="14" height="14" aria-hidden="true" focusable="false" />
                    @endif
                </button>
            </form>
        @endif
    @else
        <span class="pl-check gr-archived-check" role="img" aria-label="{{ t('plans.completed') }}">
            <x-lucide-check class="aurora-icon" width="14" height="14" aria-hidden="true" focusable="false" />
        </span>
    @endif
    <div class="pl-row-copy">
        @if($archived)
            <span class="gr-archived-title">{{ $task->title }}</span>
        @else
            <a href="{{ route('tasks.edit', ['locale' => app()->getLocale(), 'task' => $task]) }}">{{ $task->title }}</a>
        @endif
        @if($task->scheduled_on || $archived)
            <small>
                @if($task->scheduled_on){{ $task->scheduled_on->format('Y-m-d') }}@endif
                @if($task->scheduled_on && $archived) | @endif
                @if($archived){{ t('plans.archived') }}@endif
            </small>
        @endif
    </div>
    @if($task->quantity_target)@include('plans.quantity-controls', ['record' => $task])@endif
    <span class="pl-number aurora-reward">{{ $task->points }} XP</span>
</div>