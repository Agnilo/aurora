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
<div class="aurora-hexad-summary">
    @if($profileValid)
        <h3>{{ t(count($profileDominant) === 1 ? 'preferences.profile_summary.dominant' : 'preferences.profile_summary.dominant_multiple') }}
        </h3>
        <div class="aurora-hexad-result">
            @foreach($profileDominant as $profileType)
                <div class="aurora-hexad-type">
                    <span class="aurora-hexad-icon" aria-hidden="true"><x-dynamic-component :component="'lucide-' . $profileIcons[$profileType]" width="21" height="21" /></span>
                    <div>
                        <span class="aurora-hexad-name">{{ t('preferences.profile_summary.type.' . $profileType) }}</span>
                        @if(app()->getLocale() !== 'en')
                            <span class="aurora-hexad-original" lang="en">{{ ucwords(str_replace('_', ' ', $profileType)) }}</span>
                        @endif
                        <p class="aurora-hexad-description">{{ t('preferences.profile_summary.description.' . $profileType) }}
                        </p>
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
                        <div
                            class="aurora-hexad-score {{ in_array($profileType, $profileDominant, true) ? 'is-dominant' : '' }}">
                            <div class="aurora-hexad-score-label">
                                <dt>{{ t('preferences.admin.dimensions.' . $profileType) }}</dt>
                                <dd>{{ $profileScore }} / 14</dd>
                            </div>
                            <progress class="aurora-hexad-meter" value="{{ $profileScore }}" max="14"
                                aria-hidden="true"></progress>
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