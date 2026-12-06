@php
    $survey = app(\App\Services\Preferences\SurveyPreferencesService::class)->latest($user);
    $priorityMode = old('priority_mode', match (true) {
        $preferences?->priority_category_ids === null => 'survey',
        $preferences->priority_category_ids === [] => 'none',
        default => 'custom',
    });
    $savedCategories = $preferences?->priority_category_ids ?? ($survey['priority_category_ids'] ?? []);
    $selectedCategories = array_map('intval', array_filter((array) old('priority_category_ids', $savedCategories), 'is_scalar'));
    $surveyLabels = [];
    foreach (['gamification_level', 'xp_mode'] as $field) {
        if (isset($survey[$field]) && is_string($survey[$field])) {
            $surveyLabels[$field] = t('profile_settings.option_' . $survey[$field]);
        }
    }
    if (isset($survey['show_streak'])) {
        $surveyLabels['show_streak'] = t('profile_settings.option_' . ($survey['show_streak'] ? 'show' : 'hide'));
    }
    if (isset($survey['priority_category_ids']) && is_array($survey['priority_category_ids'])) {
        $surveyLabels['priority_mode'] = $survey['priority_category_ids'] === []
            ? t('profile_settings.option_none')
            : $categories->whereIn('id', $survey['priority_category_ids'])->pluck('translated_name')->join(', ');
    }
    $fields = [
        'gamification_level' => ['choices' => ['survey', 'hidden', 'subtle', 'prominent'], 'selected' => $preferences?->gamification_level ?? 'survey'],
        'xp_mode' => ['choices' => ['survey', 'system', 'manual'], 'selected' => $preferences?->xp_mode ?? 'survey'],
        'show_streak' => ['choices' => ['survey', 'show', 'hide'], 'selected' => $preferences?->show_streak === null ? 'survey' : ($preferences->show_streak ? 'show' : 'hide')],
        'priority_mode' => ['choices' => ['survey', 'none', 'custom'], 'selected' => $priorityMode],
    ];
@endphp
<section class="pr-settings-section" aria-labelledby="pr-preference-title">
    <h2 class="pr-section-title" id="pr-preference-title">{{ t('admin_user_preferences.title') }}</h2>
    <form method="POST" action="{{ route('profile.personalization.save', ['locale' => app()->getLocale()]) }}" class="pr-form" data-profile-preferences>
        @csrf
        <div class="pr-preference-grid">
            @foreach($fields as $field => $config)
                <div class="pr-preference-option">
                <div class="pr-field">
                    <label for="pr-pref-{{ $field }}">{{ t('profile_settings.' . $field) }}</label>
                    <select id="pr-pref-{{ $field }}" name="{{ $field }}" required
                        @if($field === 'priority_mode') aria-controls="pr-preference-categories" data-preference-category-mode @endif
                        @error($field) aria-invalid="true" aria-describedby="pr-pref-{{ $field }}-error" @enderror>
                        @foreach($config['choices'] as $choice)
                            <option value="{{ $choice }}" @selected(old($field, $config['selected']) === $choice)>{{ t('profile_settings.option_' . $choice) }}{{ $choice === 'survey' && !empty($surveyLabels[$field]) ? ' (' . $surveyLabels[$field] . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error($field)<p class="pr-error" id="pr-pref-{{ $field }}-error">{{ $message }}</p>@enderror
                </div>
                    @if($field === 'priority_mode')
                    <fieldset id="pr-preference-categories" class="pr-preference-categories" data-preference-categories>
                        <legend>{{ t('profile_settings.categories') }}</legend>
                        <div class="pr-preference-category-grid">
                            @foreach($categories as $category)
                                <label><input type="checkbox" name="priority_category_ids[]" value="{{ $category->id }}" @checked(in_array((int) $category->id, $selectedCategories, true))> {{ $category->translated_name }}</label>
                            @endforeach
                        </div>
                        @error('priority_category_ids')<p class="pr-error">{{ $message }}</p>@enderror
                        @error('priority_category_ids.*')<p class="pr-error">{{ $message }}</p>@enderror
                    </fieldset>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="pr-actions"><button type="submit" class="pr-button">{{ t('button.save') }}</button></div>
    </form>
</section>
