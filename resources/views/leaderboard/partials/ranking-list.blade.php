<div class="community-ranking-list">
    @forelse ($ranking as $entry)
    @php($member = $rankingUsers->get($entry['user_id']))
    @if ($member)
        <div class="community-rank-row {{ $member->id === $viewer->id ? 'is-current' : '' }}">
            <span class="community-rank-number">{{ $entry['rank'] }}</span>
            @include('leaderboard.partials.member-link', ['member' => $member])
            @if ($metric === 'active_days')
                <div class="community-day-strip community-ranking-days" aria-hidden="true">
                    @foreach ($days as $day)
                        <span
                            class="{{ isset($entry['stats']['days'][$day->toDateString()]) ? 'is-active' : '' }} {{ $day->isAfter($now) ? 'is-future' : '' }}"></span>
                    @endforeach
                </div>
            @endif
            <strong class="community-rank-score">{{ $entry['score'] }}{{ $metric === 'active_days' ? '/7' : '' }}</strong>
        </div>
    @endif
    @empty
    <p class="community-empty">{{ t('community.no_ranked') }}</p>
    @endforelse
</div>