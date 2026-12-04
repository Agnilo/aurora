<section class="ap-progress-panel" id="weekly-review" aria-labelledby="am-weekly-title">
    <div class="am-panel-heading">
        <div>
            <h2 id="am-weekly-title">{{ t('progress.weekly_title') }}</h2>
            <p>{{ t('progress.weekly_hint') }}</p>
        </div>
        <nav class="ap-progress-dates am-week-nav" aria-label="{{ t('progress.weekly_title') }}">
            @if($weekly['previous'])
                <a href="{{ route('progress.motivation', ['locale' => $locale, 'compare' => $comparison?->id ?? 'none', 'week' => $weekly['previous']]) }}#weekly-review"
                    aria-label="{{ t('progress.previous') }}"><x-lucide-chevron-left width="18" height="18"
                        aria-hidden="true" /></a>
            @else
                <span aria-disabled="true"><x-lucide-chevron-left width="18" height="18" aria-hidden="true" /></span>
            @endif
            <span class="ap-progress-date">{{ $weekly['start'] }} – {{ $weekly['end'] }}</span>
            @if($weekly['next'])
                <a href="{{ route('progress.motivation', ['locale' => $locale, 'compare' => $comparison?->id ?? 'none', 'week' => $weekly['next']]) }}#weekly-review"
                    aria-label="{{ t('progress.next') }}"><x-lucide-chevron-right width="18" height="18"
                        aria-hidden="true" /></a>
            @else
                <span aria-disabled="true"><x-lucide-chevron-right width="18" height="18" aria-hidden="true" /></span>
            @endif
        </nav>
    </div>
    <div class="am-week-grid">
        <div class="am-week-region">
            <h3>{{ t('progress.weekly_interactions') }}</h3>
            <p>{{ t('progress.weekly_interactions_hint') }}</p>
            @if(!$weekly['enabled'])
                <p class="am-week-empty">{{ t('progress.weekly_disabled') }}</p>
                <a class="ap-progress-link"
                    href="{{ route('profile.privacy', ['locale' => $locale]) }}">{{ t('profile_settings.privacy') }}<x-lucide-arrow-up-right
                        width="15" height="15" aria-hidden="true" /></a>
            @elseif($weekly['outsideRetention'])
                <p class="am-week-empty">{{ t('progress.weekly_expired') }}</p>
            @else
                @if($weekly['partialRetention'])
                <p>{{ t('progress.weekly_partial') }}</p>@endif
                <div class="am-week-bars">
                    @forelse($weekly['sections'] as $section)
                        <div class="am-week-bar">
                            <div>
                                <span>{{ t('progress.weekly_section_' . $section['key']) }}</span><strong>{{ $section['count'] }}</strong>
                            </div>
                            <progress class="aurora-native-meter am-meter" value="{{ $section['relative'] }}" max="100"
                                aria-hidden="true"></progress>
                        </div>
                    @empty
                        <p class="am-week-empty">{{ t('progress.weekly_no_interactions') }}</p>
                    @endforelse
                </div>
                <p>{{ t('progress.weekly_retention') }}</p>
            @endif
        </div>
        <div class="am-week-region">
            <form method="POST" action="{{ route('progress.motivation.reflection', ['locale' => $locale]) }}">
                @csrf
                <input type="hidden" name="week" value="{{ $weekly['start'] }}">
                <input type="hidden" name="compare" value="{{ $comparison?->id ?? 'none' }}">
                <fieldset class="am-week-fieldset">
                    <legend>{{ t('progress.weekly_question') }}</legend>
                    <p>{{ t('progress.weekly_reflection_hint') }}</p>
                    <div class="am-week-factors">
                        @foreach($weekly['options'] as $factor)
                            <label class="am-week-factor">
                                <input type="checkbox" name="factors[]" value="{{ $factor }}" @checked(in_array($factor, (array) old('factors', $weekly['selected']), true))>
                                <span>{{ t('progress.weekly_factor_' . $factor) }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @error('factors')
                <p class="am-week-error" role="alert">{{ $message }}</p>@enderror
                @error('factors.*')
                <p class="am-week-error" role="alert">{{ $message }}</p>@enderror
                @error('week')
                <p class="am-week-error" role="alert">{{ $message }}</p>@enderror
                <div class="am-week-actions">
                    <button class="ap-progress-link am-week-save" type="submit" name="operation"
                        value="save">{{ t('button.save') }}</button>
                    @if($weekly['saved'])
                        <button class="ap-progress-link" type="submit" name="operation"
                            value="delete">{{ t('progress.weekly_delete') }}</button>
                    @endif
                </div>
                @if($weekly['saved'])
                <p>{{ t('progress.weekly_saved_hint') }}</p>@endif
            </form>
        </div>
    </div>
    @include('progress.weekly-recommendations')
</section>