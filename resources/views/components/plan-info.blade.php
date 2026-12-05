@props(['id', 'label', 'message'])

<span class="pl-info-help">
    <button type="button" class="pl-info-button" aria-label="{{ $label }}" aria-describedby="{{ $id }}">
        <x-lucide-info class="aurora-icon" width="16" height="16" aria-hidden="true" focusable="false" />
    </button>
    <span class="pl-info-tooltip" id="{{ $id }}" role="tooltip">{{ $message }}</span>
</span>