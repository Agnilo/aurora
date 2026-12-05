@php($done = (bool) $habit->currentCompletion?->completed_at)
<div class="pl-row {{ $done ? 'is-done' : '' }}">
    @if($habit->dueToday())

        @if($habit->quantity_target)
            <span class="aq-readonly" aria-hidden="true">@if($habit->currentCompletion?->completed_at)<x-lucide-check
            class="aurora-icon" width="16" height="16" />@else<x-lucide-list-checks class="aurora-icon" width="16"
                    height="16" />@endif</span>
        @else
            <form method="POST" action="{{ route('habits.complete', ['locale' => app()->getLocale(), 'habit' => $habit]) }}"
                data-plan-submit>
                @csrf<input type="hidden" name="completed" value="{{ $done ? 0 : 1 }}">
                <button class="pl-check" aria-label="{{ t($done ? 'plans.undo' : 'plans.complete') }}: {{ $habit->title }}"
                    aria-pressed="{{ $done ? 'true' : 'false' }}">@if ($done)<x-lucide-check class="aurora-icon" width="20"
                    height="20" aria-hidden="true" focusable="false" />@endif</button>
            </form>
        @endif
    @else
        <button type="button" class="pl-check" disabled
            aria-label="{{ t($habit->archived_at ? 'plans.archived' : 'plans.not_today') }}"
            title="{{ t($habit->archived_at ? 'plans.archived' : 'plans.not_today') }}">
        </button>
    @endif
    <div class="pl-row-copy">
        <a
            href="{{ route('habits.edit', ['locale' => app()->getLocale(), 'habit' => $habit]) }}">{{ $habit->title }}</a>
        <small>{{ t('plans.' . $habit->frequency) }} | {{ $habit->category?->translated_name }}
            @if($habit->archived_at) | {{ t('plans.archived') }}
            @elseif(!$habit->dueToday()) | {{ t('plans.not_today') }} @endif
        </small>
    </div>
    <span class="pl-number aurora-reward">{{ $habit->currentCompletion?->awarded_xp ?? $habit->points }} XP</span>
</div>