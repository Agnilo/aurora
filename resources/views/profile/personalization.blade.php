@extends('profile.layout', ['activeTab' => 'personalization'])
@section('profile-content')
    <h2 class="pr-section-title">{{ t('profile_settings.personalization') }}</h2>
    <form method="POST" action="{{ route('profile.personalization.save', ['locale' => app()->getLocale()]) }}"
        class="pr-form">
        @csrf
        @php
            $choices = [
                'gamification_level' => ['survey', 'hidden', 'subtle', 'prominent'],
                'xp_mode' => ['survey', 'manual', 'system'],
                'show_streak' => ['survey', 'show', 'hide'],
                'priority_mode' => ['survey', 'none', 'custom'],
            ];
            $selected = [
                'gamification_level' => $preferences?->gamification_level ?? 'survey',
                'xp_mode' => $preferences?->xp_mode ?? 'survey',
                'show_streak' => $preferences?->show_streak === null ? 'survey' : ($preferences->show_streak ? 'show' : 'hide'),
                'priority_mode' => $preferences?->priority_category_ids === null ? 'survey' : (empty($preferences->priority_category_ids) ? 'none' : 'custom'),
            ];
            $categoryIds = array_map('strval', array_filter((array) old('priority_category_ids', $preferences?->priority_category_ids ?? []), 'is_scalar'));
        @endphp
        <div class="pr-form-grid">
            @foreach($choices as $field => $options)
                <div class="pr-field">
                    <label for="pr-{{ $field }}">{{ t('profile_settings.' . $field) }}</label>
                    <select id="pr-{{ $field }}" name="{{ $field }}">
                        @foreach($options as $option)
                            <option value="{{ $option }}" @selected(old($field, $selected[$field]) === $option)>
                        {{ t('profile_settings.option_' . $option) }}</option>@endforeach
                    </select>
                    @error($field)
                    <p class="pr-error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <fieldset class="pr-settings-categories" id="pr-category-choices" @if(old('priority_mode', $selected['priority_mode']) !== 'custom') hidden @endif>
            <legend>{{ t('profile_settings.categories') }}</legend>
            <div class="pr-category-grid">
                @foreach($categories as $category)
                    <label class="pr-category-choice"><input type="checkbox" name="priority_category_ids[]"
                            value="{{ $category->id }}" @checked(in_array((string) $category->id, $categoryIds, true))><span>{{ $category->translated_name }}</span></label>
                @endforeach
            </div>
            @error('priority_category_ids')
            <p class="pr-error">{{ $message }}</p>@enderror
            @error('priority_category_ids.*')
            <p class="pr-error">{{ $message }}</p>@enderror
        </fieldset>
        <div class="pr-actions"><button type="submit" class="pr-button">{{ t('button.save') }}</button></div>
    </form>
    <div class="pr-settings-section">
        <div class="pr-settings-section-heading">
            <h2 class="pr-section-title">{{ t('preferences.ui.motivation') }}</h2><a class="pr-button-secondary"
                href="{{ route('preferences.motivation.create', ['locale' => app()->getLocale()]) }}">{{ t($assessment ? 'profile_settings.retake' : 'profile_settings.take') }}</a>
        </div>
        @if($assessment)
            @include('preferences.partials.profile-summary', ['profileAssessment' => $assessment, 'profileIsAdmin' => false])
        @else
            <p class="pr-settings-description">{{ t('preferences.ui.profile_skipped') }}</p>
        @endif
    </div>
    <script>
        (() => {
            const select = document.getElementById('pr-priority_mode');
            const fields = document.getElementById('pr-category-choices');
            const sync = () => { fields.hidden = select.value !== 'custom'; fields.disabled = fields.hidden; };
            select.addEventListener('change', sync); sync();
        })();
    </script>
@endsection