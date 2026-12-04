@extends('layouts.admin')

@section('content')
    <section class="admin-game admin-mascot">
        <a class="admin-mascot-back"
            href="{{ route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()]) }}">
            <x-lucide-arrow-left width="16" height="16" aria-hidden="true" />
            {{ t('mascot.admin.title') }}
        </a>

        <header class="admin-game__header mb-4">
            <div>
                <h1 class="admin-title">
                    {{ t('mascot.character.defaults_title') }}
                </h1>
                <p class="admin-subtitle mb-0">
                    {{ t('mascot.character.defaults_note') }}
                </p>
            </div>
        </header>

        @if($errors->any())
            <p class="text-danger" role="alert">
                {{ $errors->first() }}
            </p>
        @endif

        <div class="row g-3 align-items-stretch">
            @foreach(['female', 'male'] as $character)
                <div class="col-12 col-xl-6 d-flex">
                    <form class="admin-game__panel w-100 d-flex flex-column" method="POST"
                        action="{{ route('admin.gamification.mascot-items.defaults.update', ['locale' => app()->getLocale()]) }}">

                        @csrf

                        <input type="hidden" name="character" value="{{ $character }}">

                        <div class="admin-game__panel-heading">
                            <h2 class="mb-0">
                                {{ t('mascot.compatibility.' . $character) }}
                            </h2>
                        </div>

                        <div class="admin-mascot-fields flex-grow-1 pt-0">

                            @if($missing[$character])
                                <p class="text-danger mb-0" role="status">
                                    {{ t('mascot.character.missing_slots') }}:
                                    {{ implode(', ', array_map(fn($slot) => t('mascot.slot.' . $slot), $missing[$character])) }}
                                </p>
                            @endif

                            <div class="admin-mascot-fields-grid">
                                @foreach($slots as $slot)
                                    <div class="min-w-0">
                                        <label class="form-label" for="default-{{ $character }}-{{ $slot }}">
                                            {{ t('mascot.slot.' . $slot) }}
                                        </label>

                                        <select class="form-select" id="default-{{ $character }}-{{ $slot }}" name="{{ $slot }}"
                                            required>

                                            @if(empty($catalogs[$character][$slot]))
                                                <option value="">
                                                    {{ t('mascot.character.no_free_item') }}
                                                </option>
                                            @else
                                                @foreach($catalogs[$character][$slot] as $key => $option)
                                                    <option value="{{ $key }}" @selected(
                                                        (old('character') === $character
                                                            ? old($slot, $defaults[$character][$slot] ?? '')
                                                            : ($defaults[$character][$slot] ?? '')
                                                        ) === $key
                                                    )>
                                                        {{ $option['label'] }}
                                                    </option>
                                                @endforeach
                                            @endif

                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="admin-game__panel-footer justify-content-end mt-auto">
                            <button type="submit" class="btn btn-primary" @disabled(!empty($missing[$character]))>
                                {{ t('button.save') }}
                            </button>
                        </div>

                    </form>
                </div>
            @endforeach
        </div>
    </section>
@endsection