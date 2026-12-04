<section class="am-week-recommendations" aria-labelledby="am-recommendations-title">
    <h3 id="am-recommendations-title">{{ t('progress.recommendations_title') }}</h3>
    <p>{{ t('progress.recommendations_source_' . $weeklyRecommendations['source']) }}</p>
    @if($weeklyRecommendations['cards'] !== [])
        <div class="am-recommendation-grid">
            @foreach($weeklyRecommendations['cards'] as $recommendation)
                <article class="am-recommendation-card">
                    <div class="am-recommendation-heading">
                        <span class="am-recommendation-icon" aria-hidden="true"><x-dynamic-component :component="'lucide-' . $recommendation['icon']" width="19" height="19" /></span>
                        <h4>{{ t('progress.weekly_factor_' . $recommendation['factor']) }}</h4>
                    </div>
                    <p>{{ t('progress.recommendation_action_' . $recommendation['factor']) }}</p>
                    @if($recommendation['count'] !== null)
                        <p class="am-recommendation-context">{{ t('progress.recommendation_context', ['section' => t('progress.weekly_section_' . $recommendation['section']), 'count' => $recommendation['count']]) }}</p>
                    @endif
                    <a class="am-recommendation-link" href="{{ route($recommendation['route'], ['locale' => $locale] + $recommendation['parameters']) }}">
                        {{ t('progress.weekly_section_' . $recommendation['section']) }}<x-lucide-arrow-up-right width="15" height="15" aria-hidden="true" />
                    </a>
                </article>
            @endforeach
        </div>
        <p class="am-recommendation-note">{{ t('progress.recommendations_note') }}</p>
    @endif
</section>
