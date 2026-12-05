<a class="community-member-link" data-page-skeleton="public-profile"
    href="{{ route('public.show', ['locale' => app()->getLocale(), 'user' => $member->id]) }}">
    <span class="community-avatar" aria-hidden="true">
        @if ($member->detailsRelation?->avatar)
            <img src="{{ route('profile.media', ['locale' => app()->getLocale(), 'user' => $member->id, 'kind' => 'avatar']) }}"
                width="40" height="40" loading="lazy" alt="">
        @else
            {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
        @endif
    </span>
    <span class="community-member-copy">
        <strong>{{ $member->name }}</strong>
        @if ($member->detailsRelation?->handle)<small>{{ '@' . $member->detailsRelation->handle }}</small>@endif
    </span>
</a>