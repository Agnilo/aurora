@php
    $icon = ['task' => 'list-checks', 'habit' => 'repeat-2', 'goal' => 'target', 'milestone' => 'flag'][$event['type']];
    $label = t('calendar.type_' . $event['type']) . ' | ' . $event['title'] . ' | ' . t('calendar.state_' . $event['state']);
    if ($event['weekly'])
        $label .= ' | ' . t('calendar.weekly');
    if ($event['category'])
        $label .= ' | ' . $event['category'];
    if ($event['detail'])
        $label .= ' | ' . $event['detail'];
@endphp
<a @class(['apc-event', 'is-' . $event['state']]) href="{{ $event['url'] }}"
    style="--apc-category: {{ $event['color'] }}" title="{{ $label }}">
    <x-dynamic-component :component="'lucide-' . $icon" class="apc-event-icon" width="15" height="15"
        aria-hidden="true" />
    <span class="apc-event-content">
        <span class="apc-event-title">{{ $event['title'] }}</span>
        <span class="apc-event-meta">
            @if($event['weekly'])<span>{{ t('calendar.weekly') }}</span>@endif
            @if($event['category'])<span>{{ $event['category'] }}</span>@endif
            @if($event['detail'])<span>{{ $event['detail'] }}</span>@endif
        </span>
    </span>
    <span class="visually-hidden">{{ t('calendar.type_' . $event['type']) }} | {{ t('calendar.state_' . $event['state']) }}</span>
    @if($event['state'] === 'done')<x-lucide-check class="apc-status-icon" width="15" height="15" aria-hidden="true" />
    @elseif(in_array($event['state'], ['overdue', 'missed']))<x-lucide-circle-alert class="apc-status-icon" width="14"
        height="14" aria-hidden="true" />
    @elseif($event['state'] === 'partial')<x-lucide-clock class="apc-status-icon" width="14" height="14"
    aria-hidden="true" />@endif
</a>