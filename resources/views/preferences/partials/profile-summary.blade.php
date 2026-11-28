@php
    $profileDimensions = \App\Models\Preferences\UserAssessment::PLAYER_TYPES;
    $profileScores = array_intersect_key($profileAssessment->profile_scores ?? [], array_flip($profileDimensions));
    $profileValid = count($profileScores) === count($profileDimensions);
    foreach ($profileScores as $profileScore) {
        $profileValid = $profileValid && is_int($profileScore) && $profileScore >= 2 && $profileScore <= 14;
    }
    $profileDominant = $profileValid ? array_keys($profileScores, max($profileScores), true) : [];
    $profileIcons = ['philanthropist' => 'heart-handshake', 'socializer' => 'users', 'free_spirit' => 'compass', 'achiever' => 'target', 'player' => 'gift', 'disruptor' => 'sparkles'];
    arsort($profileScores, SORT_NUMERIC);
@endphp
@once
<style>
    .aurora-hexad-summary { margin: 20px 0 0; color: inherit; }
    .aurora-hexad-summary h3 { font: inherit; font-weight: 600; margin: 0 0 12px; }
    .aurora-hexad-result { display: grid; gap: 12px; margin-bottom: 12px; }
    .aurora-hexad-type { display: grid; grid-template-columns: 42px minmax(0, 1fr) auto; align-items: start; gap: 12px; padding: 14px; background: rgba(130, 151, 115, .10); border-radius: 12px; }
    .aurora-hexad-icon { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 10px; background: rgba(130, 151, 115, .16); color: #647a56; }
    .aurora-hexad-name { font-size: 1.05rem; font-weight: 600; display: block; }
    .aurora-hexad-original { display: block; opacity: .7; font-size: .78rem; }
    .aurora-hexad-description { margin: 6px 0 0; font-size: .875rem; line-height: 1.5; }
    .aurora-hexad-value { font-variant-numeric: tabular-nums; white-space: nowrap; font-size: .875rem; font-weight: 600; }
    .aurora-hexad-details { margin: 0 0 16px; }
    .aurora-hexad-details > summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 11px 12px; border-radius: 9px; background: rgba(133, 116, 121, .08); cursor: pointer; list-style: none; font-size: .875rem; font-weight: 500; }
    .aurora-hexad-details > summary::-webkit-details-marker { display: none; }
    .aurora-hexad-details > summary::marker { content: ''; }
    .aurora-hexad-details > summary:focus-visible { outline: 2px solid #bc8392; outline-offset: 3px; }
    .aurora-hexad-details > summary:hover { background: rgba(133, 116, 121, .12); }
    .aurora-hexad-chevron { flex-shrink: 0; }
    .aurora-hexad-details[open] .aurora-hexad-chevron { transform: rotate(180deg); }
    .aurora-hexad-details-content { padding: 16px 0 0; }
    .aurora-hexad-scores { display: grid; gap: 11px; margin: 0; }
    .aurora-hexad-score { display: grid; gap: 5px; }
    .aurora-hexad-score-label { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
    .aurora-hexad-score-label dt, .aurora-hexad-score-label dd { margin: 0; font-size: .875rem; font-weight: 400; }
    .aurora-hexad-score-label dd { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .aurora-hexad-score.is-dominant dt { font-weight: 600; }
    .aurora-hexad-meter { height: 6px; border-radius: 99px; overflow: hidden; background: rgba(133, 116, 121, .13); }
    .aurora-hexad-meter > span { display: block; height: 100%; background: #d6bfcf; border-radius: inherit; }
    .aurora-hexad-score.is-dominant .aurora-hexad-meter > span { background: #879b78; }
    .aurora-hexad-note { margin: 12px 0 0; font-size: .8rem; opacity: .72; }
    @media (max-width: 420px) { .aurora-hexad-type { grid-template-columns: 32px minmax(0, 1fr); gap: 9px; } .aurora-hexad-icon { width: 32px; height: 32px; } .aurora-hexad-type > .aurora-hexad-value { grid-column: 2; } }
</style>
@endonce
<div class="aurora-hexad-summary">
    @if($profileValid)
        <h3>{{ t(count($profileDominant) === 1 ? 'preferences.profile_summary.dominant' : 'preferences.profile_summary.dominant_multiple') }}</h3>
        <div class="aurora-hexad-result">
            @foreach($profileDominant as $profileType)
                <div class="aurora-hexad-type">
                    <span class="aurora-hexad-icon" aria-hidden="true"><x-dynamic-component :component="'lucide-' . $profileIcons[$profileType]" width="21" height="21" /></span>
                    <div>
                        <span class="aurora-hexad-name">{{ t('preferences.profile_summary.type.' . $profileType) }}</span>
                        @if(app()->getLocale() !== 'en')
                            <span class="aurora-hexad-original" lang="en">{{ ucwords(str_replace('_', ' ', $profileType)) }}</span>
                        @endif
                        <p class="aurora-hexad-description">{{ t('preferences.profile_summary.description.' . $profileType) }}</p>
                    </div>
                    <span class="aurora-hexad-value">{{ $profileScores[$profileType] }} / 14</span>
                </div>
            @endforeach
        </div>
        <details class="aurora-hexad-details">
            <summary>
                <span>{{ t('preferences.profile_summary.details') }}</span>
                <x-lucide-chevron-down class="aurora-hexad-chevron" width="16" height="16" aria-hidden="true" />
            </summary>
            <div class="aurora-hexad-details-content">
                <dl class="aurora-hexad-scores">
                    @foreach($profileScores as $profileType => $profileScore)
                        <div class="aurora-hexad-score {{ in_array($profileType, $profileDominant, true) ? 'is-dominant' : '' }}">
                            <div class="aurora-hexad-score-label">
                                <dt>{{ t('preferences.admin.dimensions.' . $profileType) }}</dt>
                                <dd>{{ $profileScore }} / 14</dd>
                            </div>
                            <div class="aurora-hexad-meter" aria-hidden="true"><span style="width: {{ $profileScore / 14 * 100 }}%"></span></div>
                        </div>
                    @endforeach
                </dl>
                @if($profileIsAdmin ?? false)
                    <p class="aurora-hexad-note">{{ t('preferences.profile_summary.saved_note') }}</p>
                @endif
            </div>
        </details>
    @else
        <p class="aurora-hexad-note">{{ t('preferences.profile_summary.unavailable') }}</p>
    @endif
</div>
