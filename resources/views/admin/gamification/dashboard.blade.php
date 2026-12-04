@extends('layouts.admin')

@section('content')
    @php
        $locale = app()->getLocale();
        $number = fn($value) => number_format($value, 0, ',', ' ');
    @endphp
    <section class="admin-game admin-game--stats" aria-labelledby="admin-game-title">
        <header class="admin-page-heading">
            <h1 id="admin-game-title" class="admin-title">{{ t('admin.game_overview.title') }}</h1>
        </header>
        @if(count($attention) > 0)
            <section class="admin-game__attention" aria-label="{{ t('admin.game_overview.attention_title') }}">
                <div class="admin-game__attention-heading">
                    <x-lucide-alert-circle class="aurora-icon" width="18" height="18" aria-hidden="true" />
                    <strong>{{ t('admin.game_overview.attention_title') }}</strong>
                </div>
                <p>{{ t('admin.game_overview.attention_note') }}</p>
                <ul>
                    @foreach($attention as $item)
                        <li>
                            <span>{{ t('admin.game_overview.' . $item['key']) }}</span>
                            <a href="{{ route($item['route'], ['locale' => $locale]) }}">{{ t('admin.game_overview.resolve') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif


        <p class="admin-stats-scope">{{ t('admin.gamification_stats.scope') }}</p>
        <div class="admin-stats-summary">
            @foreach(['users' => 'users', 'badgeUsers' => 'badge_users', 'coinsSpent' => 'spent', 'buyers' => 'buyers'] as $metric => $label)
                <div class="admin-panel admin-stats-metric">
                    <span>{{ t('admin.gamification_stats.' . $label) }}</span>
                    <strong>{{ $number($stats[$metric]) }}</strong>
                    @if(in_array($metric, ['badgeUsers', 'buyers'], true))
                        <small>{{ $stats['users'] > 0 ? number_format($stats[$metric] / $stats['users'] * 100, 1, ',', ' ') : '0' }}%
                            | {{ t('admin.gamification_stats.users') }}</small>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="admin-stats-grid">
            <section class="admin-panel admin-stats-panel" aria-labelledby="admin-coins-title">
                <div class="admin-section-heading">
                    <h2 id="admin-coins-title">{{ t('profile.coins') }}</h2>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">{{ t('admin.gamification_stats.metric') }}</th>
                                <th scope="col" class="text-end">{{ t('admin.gamification_stats.all_time') }}</th>
                                <th scope="col" class="text-end">{{ t('admin.gamification_stats.last_30') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(['awarded' => ['coinsAwarded', 'coinsAwardedRecent'], 'spent' => ['coinsSpent', 'coinsSpentRecent']] as $label => $keys)
                                <tr>
                                    <td>{{ t('admin.gamification_stats.' . $label) }}</td>
                                    <td class="text-end">{{ $number($stats[$keys[0]]) }}</td>
                                    <td class="text-end">{{ $number($stats[$keys[1]]) }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td>{{ t('admin.gamification_stats.balance') }}</td>
                                <td class="text-end">{{ $number($stats['coinsBalance']) }}</td>
                                <td class="text-end">—</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="admin-stats-note">{{ t('admin.gamification_stats.coin_note') }}</p>
            </section>
            <section class="admin-panel admin-stats-panel" aria-labelledby="admin-levels-title">
                <div class="admin-section-heading">
                    <h2 id="admin-levels-title">{{ t('admin.gamification_stats.levels') }}</h2>
                </div>
                <div class="admin-stats-levels">
                    @forelse($stats['levels'] as $row)
                        <div class="admin-stats-level">
                            <span>{{ t('admin.gamification_stats.level', ['level' => $row->level]) }}</span>
                            <progress value="{{ $row->total }}" max="{{ max(1, $stats['gameUsers']) }}"
                                aria-label="{{ t('admin.gamification_stats.level', ['level' => $row->level]) }}"></progress>
                            <strong>{{ $number($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="admin-empty">{{ t('admin.consistency.no_records') }}</p>
                    @endforelse
                </div>
                <p class="admin-stats-note">{{ t('admin.gamification_stats.level_note', ['count' => $stats['gameUsers']]) }}
                </p>
            </section>
            <section class="admin-panel admin-stats-panel" aria-labelledby="admin-badges-title">
                <div class="admin-section-heading">
                    <h2 id="admin-badges-title">{{ t('admin.game_overview.badges_title') }}</h2>
                </div>
                <div class="admin-stats-totals">
                    <div>
                        <span>{{ t('admin.gamification_stats.badge_awards') }}</span><strong>{{ $number($stats['badgeAwards']) }}</strong>
                    </div>
                    <div>
                        <span>{{ t('admin.gamification_stats.last_30') }}</span><strong>{{ $number($stats['badgeAwardsRecent']) }}</strong>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">{{ t('admin.consistency.icon') }}</th>
                                <th scope="col">{{ t('admin.gamification_stats.top_badges') }}</th>
                                <th scope="col" class="text-end">{{ t('admin.gamification_stats.users') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stats['topBadges'] as $badge)
                                <tr>
                                    <td class="admin-stats-icon">@if($badge->icon_path)<img
                                        src="{{ asset('storage/' . $badge->icon_path) }}" alt=""
                                    loading="lazy">@else<x-lucide-award width="24" height="24"
                                            aria-hidden="true" />@endif</td>
                                    <td>{{ $badge->translated_name }}<br><code>{{ $badge->key }}</code></td>
                                    <td class="text-end">{{ $number($badge->users_count) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="admin-empty">{{ t('admin.consistency.no_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="admin-panel admin-stats-panel" aria-labelledby="admin-mascot-title">
                <div class="admin-section-heading">
                    <h2 id="admin-mascot-title">{{ t('admin.gamification_stats.mascot') }}</h2>
                </div>
                <div class="admin-stats-totals">
                    <div>
                        <span>{{ t('admin.gamification_stats.purchases') }}</span><strong>{{ $number($stats['purchaseCount']) }}</strong>
                    </div>
                    <div>
                        <span>{{ t('admin.gamification_stats.last_30') }}</span><strong>{{ $number($stats['purchaseCountRecent']) }}</strong>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">{{ t('admin.gamification_stats.top_items') }}</th>
                                <th scope="col">{{ t('mascot.admin.type') }}</th>
                                <th scope="col" class="text-end">{{ t('admin.gamification_stats.purchases') }}</th>
                                <th scope="col" class="text-end">{{ t('profile.coins') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stats['topPurchases'] as $item)
                                <tr>
                                    <td>{{ t($item->translation_key) }}</td>
                                    <td>{{ t('mascot.slot.' . $item->slot) }}</td>
                                    <td class="text-end">{{ $number($item->total) }}</td>
                                    <td class="text-end">{{ $number($item->spent) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="admin-empty">{{ t('admin.consistency.no_records') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
@endsection