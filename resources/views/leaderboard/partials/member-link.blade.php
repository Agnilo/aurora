<a class="community-member-link"
    href="{{ route('public.show', ['locale' => app()->getLocale(), 'user' => $member->id]) }}">
    <span class="community-avatar" aria-hidden="true">
        @if ($member->detailsRelation?->avatar)
            <img src="{{ asset('storage/' . $member->detailsRelation->avatar) }}" width="40" height="40" loading="lazy"
                alt="">
        @else
            {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
        @endif
    </span>
    <span class="community-member-copy">
        <strong>{{ $member->name }}</strong>
        @if ($member->detailsRelation?->handle)<small>{{ '@' . $member->detailsRelation->handle }}</small>@endif
    </span>
</a>