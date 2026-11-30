<span class="ahc-mark is-{{ $state }}" aria-hidden="true">
    @switch($state)
        @case('done') <x-lucide-check width="15" height="15" /> @break
        @case('missed') <x-lucide-x width="15" height="15" /> @break
        @case('partial') <x-lucide-circle-dashed width="16" height="16" /> @break
        @case('pending') <x-lucide-circle width="15" height="15" /> @break
        @case('future') <span class="ahc-future-dot"></span> @break
        @default <x-lucide-minus width="12" height="12" />
    @endswitch
</span>
