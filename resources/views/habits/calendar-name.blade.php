<a href="{{ route('habits.edit', ['locale' => app()->getLocale(), 'habit' => $habit]) }}">{{ $habit->title }}</a>
<small>{{ $habit->category?->translated_name }}@if((int) $habit->quantity_target > 0) | {{ $habit->quantity_target }}
{{ $habit->quantity_unit }}@endif</small>