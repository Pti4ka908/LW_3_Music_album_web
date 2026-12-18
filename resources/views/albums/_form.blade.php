@php
    $isEdit = $album->exists;

    // берём старые данные или треки из базы
    $formTracks = old('tracks');

    if (!is_array($formTracks)) {
        $formTracks = $isEdit
            ? $album->tracks->map(fn ($track) => [
                'title' => $track->title,
                'duration_seconds' => $track->duration_seconds,
                'explicit' => $track->explicit,
                'availability_code' => $track->availability_code,
            ])->all()
            : [[
                'title' => '',
                'duration_seconds' => 60,
                'explicit' => false,
                'availability_code' => 0,
            ]];
    }

    $factEnabled = old('interesting_fact_enabled', filled($album->interesting_fact));

    // следующий номер для нового трека
    $nextTrackIndex = 0;

    foreach (array_keys($formTracks) as $trackKey) {
        $nextTrackIndex = max($nextTrackIndex, (int) $trackKey + 1);
    }
@endphp

<form
    id="albumForm"
    action="{{ $isEdit ? route('albums.update', $album) : route('albums.store') }}"
    method="POST"
    enctype="multipart/form-data"
    class="album-form"
    data-duplicate-url="{{ route('albums.checkDuplicate') }}"
    data-album-id="{{ $isEdit ? $album->id : '' }}"
    novalidate
>
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <div id="duplicateError" class="alert alert-danger py-2" role="alert" hidden>
        Данный альбом уже существует!
    </div>

    {{-- основная информация --}}
    <div class="card album-card mb-4">
        <div class="card-body">

            <h2 class="h4 mb-4">Основная информация</h2>

            <div class="mb-3">
                <label for="type" class="form-label">Тип релиза *</label>

                <select id="type" name="type" class="form-select" required data-validate="type">
                    <option value="">Выберите тип релиза</option>

                    @foreach ($types as $type)
                        <option
                            value="{{ $type }}"
                            title="{{ $typeDescriptions[$type] }}"
                            @selected(old('type', $album->type) === $type)
                        >
                            {{ $type }}
                        </option>
                    @endforeach
                </select>

                <div id="typeInfo" class="form-text">
                    Наведите на тип релиза, чтобы увидеть краткую справку
                </div>

                <div class="invalid-feedback" data-error-for="type"></div>

                @error('type')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="title" class="form-label">Название альбома *</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control"
                    value="{{ old('title', $album->title) }}"
                    minlength="2"
                    maxlength="150"
                    required
                    data-validate="title"
                >

                <div class="invalid-feedback" data-error-for="title"></div>

                @error('title')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="artist" class="form-label">Исполнитель *</label>

                <input
                    type="text"
                    id="artist"
                    name="artist"
                    class="form-control"
                    value="{{ old('artist', $album->artist) }}"
                    minlength="2"
                    maxlength="200"
                    required
                    data-validate="artist"
                >

                <div class="invalid-feedback" data-error-for="artist"></div>

                @error('artist')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">

                <div class="col-md-6 mb-3">
                    <label for="release_year" class="form-label">Год выпуска *</label>

                    <input
                        type="number"
                        id="release_year"
                        name="release_year"
                        class="form-control"
                        value="{{ old('release_year', $album->release_year) }}"
                        min="{{ $minYear }}"
                        max="{{ $maxYear }}"
                        step="1"
                        required
                        data-validate="release_year"
                    >

                    <div class="invalid-feedback" data-error-for="release_year"></div>

                    @error('release_year')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="genre" class="form-label">Жанр</label>

                    <select id="genre" name="genre" class="form-select">
                        <option value="">Не указан</option>

                        @foreach ($genres as $genre)
                            <option value="{{ $genre }}" @selected(old('genre', $album->genre) === $genre)>
                                {{ $genre }}
                            </option>
                        @endforeach
                    </select>

                    @error('genre')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

            </div>

        </div>
    </div>

    {{-- описание и факт --}}
    <div class="card album-card mb-4">
        <div class="card-body">

            <h2 class="h4 mb-4">Описание и дополнительная информация</h2>

            <div class="mb-3">
                <label for="description" class="form-label">Описание альбома</label>

                <textarea
                    id="description"
                    name="description"
                    class="form-control"
                    rows="3"
                    minlength="2"
                    maxlength="500"
                    data-validate="description"
                    data-counter-target="descriptionCounter"
                >{{ old('description', $album->description) }}</textarea>

                <div class="d-flex justify-content-between gap-2">
                    <div class="invalid-feedback" data-error-for="description"></div>
                    <div id="descriptionCounter" class="form-text ms-auto">0 / 500</div>
                </div>

                <div class="form-text">
                    Необязательное поле. От 2 до 500 символов.
                </div>

                @error('description')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <div class="form-check form-switch">
                    <input
                        type="checkbox"
                        class="form-check-input"
                        id="interestingFactToggle"
                        name="interesting_fact_enabled"
                        value="1"
                        @checked($factEnabled)
                    >

                    <label class="form-check-label" for="interestingFactToggle">
                        Добавить интересный факт
                    </label>
                </div>

                <div id="interestingFactContainer" class="mt-3" @if (!$factEnabled) hidden @endif>
                    <label for="interesting_fact" class="form-label">Интересный факт</label>

                    <textarea
                        id="interesting_fact"
                        name="interesting_fact"
                        class="form-control"
                        rows="3"
                        minlength="2"
                        maxlength="1000"
                        data-validate="interesting_fact"
                        data-counter-target="interestingFactCounter"
                    >{{ old('interesting_fact', $album->interesting_fact) }}</textarea>

                    <div class="d-flex justify-content-between gap-2">
                        <div class="invalid-feedback" data-error-for="interesting_fact"></div>
                        <div id="interestingFactCounter" class="form-text ms-auto">0 / 1000</div>
                    </div>

                    <div class="form-text">
                        Необязательное поле. Если факт не нужен, просто выключите переключатель.
                    </div>

                    @error('interesting_fact')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

        </div>
    </div>

    {{-- обложка --}}
    <div class="card album-card mb-4">
        <div class="card-body">

            <h2 class="h4 mb-3">Обложка альбома</h2>

            @if ($album->image_path)
                <div class="mb-3">
                    <p class="form-label">Текущая обложка:</p>

                    <img
                        src="{{ asset('storage/' . $album->image_path) }}"
                        alt="Текущая обложка"
                        class="img-fluid rounded image-preview"
                    >
                </div>
            @endif

            <label for="image" class="form-label">
                {{ $isEdit ? 'Заменить обложку' : 'Выберите изображение' }}
            </label>

            <input
                type="file"
                id="image"
                name="image"
                class="form-control"
                accept="image/jpeg,image/png,image/webp"
                data-max-size="5242880"
            >

            <div class="invalid-feedback" data-error-for="image"></div>

            <div class="form-text">
                JPEG, PNG или WebP. Не более 5 МБ. Большие изображения уменьшаются до 1200 пикселей.
            </div>

            <img id="imagePreview" class="img-fluid rounded mt-3 image-preview" alt="Предпросмотр" hidden>

            @error('image')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror

        </div>
    </div>

    {{-- треки --}}
    <div class="card album-card mb-4">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h4 mb-0">Список треков</h2>

                <button type="button" id="addTrackBtn" class="btn btn-outline-light">
                    <i class="fa-solid fa-plus me-1"></i>
                    Добавить трек
                </button>
            </div>

            <p class="text-secondary">
                Укажите название, длительность, отметку E и доступность каждого трека.
            </p>

            <div id="tracksContainer" data-next-index="{{ $nextTrackIndex }}">

                @foreach ($formTracks as $index => $track)

                    @php
                        $duration = (int) ($track['duration_seconds'] ?? 0);
                    @endphp

                    <div class="track-row border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong>Трек №<span data-track-number>{{ $index + 1 }}</span></strong>

                            <button type="button" class="btn btn-sm btn-outline-danger remove-track-btn">
                                <i class="fa-solid fa-trash"></i>
                                Удалить
                            </button>
                        </div>

                        <div class="mb-3">
                            <label for="track_title_{{ $index }}" class="form-label">
                                Название трека *
                            </label>

                            <input
                                type="text"
                                id="track_title_{{ $index }}"
                                name="tracks[{{ $index }}][title]"
                                class="form-control"
                                value="{{ old("tracks.$index.title", $track['title'] ?? '') }}"
                                minlength="2"
                                maxlength="200"
                                required
                                data-track-title
                            >

                            <div class="invalid-feedback" data-error-for="track_title"></div>

                            @error("tracks.$index.title")
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Длительность *</label>

                                <div class="input-group">
                                    <input
                                        type="number"
                                        class="form-control"
                                        name="tracks[{{ $index }}][duration_minutes]"
                                        value="{{ intdiv($duration, 60) }}"
                                        min="0"
                                        max="120"
                                        data-duration-minutes
                                        required
                                    >

                                    <span class="input-group-text">мин.</span>

                                    <input
                                        type="number"
                                        class="form-control"
                                        name="tracks[{{ $index }}][duration_seconds_part]"
                                        value="{{ $duration % 60 }}"
                                        min="0"
                                        max="59"
                                        data-duration-seconds
                                        required
                                    >

                                    <span class="input-group-text">сек.</span>
                                </div>

                                <input
                                    type="hidden"
                                    name="tracks[{{ $index }}][duration_seconds]"
                                    value="{{ $duration }}"
                                    data-duration-total
                                >

                                <div class="invalid-feedback d-block" data-error-for="duration"></div>

                                @error("tracks.$index.duration_seconds")
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="track_availability_{{ $index }}" class="form-label">
                                    Доступность
                                </label>

                                <select
                                    id="track_availability_{{ $index }}"
                                    name="tracks[{{ $index }}][availability_code]"
                                    class="form-select"
                                    required
                                >
                                    @foreach ($availabilityReasons as $code => $reason)
                                        <option
                                            value="{{ $code }}"
                                            @selected((int) old("tracks.$index.availability_code", $track['availability_code'] ?? 0) === (int) $code)
                                        >
                                            {{ $reason }}
                                        </option>
                                    @endforeach
                                </select>

                                @error("tracks.$index.availability_code")
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <div class="form-check">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                id="track_explicit_{{ $index }}"
                                name="tracks[{{ $index }}][explicit]"
                                value="1"
                                @checked(old("tracks.$index.explicit", $track['explicit'] ?? false))
                            >

                            <label
                                class="form-check-label"
                                for="track_explicit_{{ $index }}"
                                title="Содержит нецензурную лексику или взрослые темы"
                            >
                                Explicit (E)
                            </label>
                        </div>

                    </div>

                @endforeach

            </div>

            @error('tracks')
                <div class="text-danger small mt-2">{{ $message }}</div>
            @enderror

        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-5">

        <button type="submit" class="btn btn-accent">
            <i class="fa-solid fa-floppy-disk me-1"></i>
            {{ $isEdit ? 'Сохранить изменения' : 'Добавить альбом' }}
        </button>

        <a
            href="{{ $isEdit ? route('albums.show', $album) : route('albums.index') }}"
            class="btn btn-outline-light"
        >
            Отмена
        </a>

    </div>

</form>

{{-- шаблон новой строки трека --}}
<template id="trackRowTemplate">

    <div class="track-row border rounded p-3 mb-3">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong>Трек №<span data-track-number></span></strong>

            <button type="button" class="btn btn-sm btn-outline-danger remove-track-btn">
                <i class="fa-solid fa-trash"></i>
                Удалить
            </button>
        </div>

        <div class="mb-3">
            <label for="track_title___INDEX__" class="form-label">Название трека *</label>

            <input
                type="text"
                id="track_title___INDEX__"
                name="tracks[__INDEX__][title]"
                class="form-control"
                minlength="2"
                maxlength="200"
                required
                data-track-title
            >

            <div class="invalid-feedback" data-error-for="track_title"></div>
        </div>

        <div class="row">

            <div class="col-md-6 mb-3">
                <label class="form-label">Длительность *</label>

                <div class="input-group">
                    <input
                        type="number"
                        name="tracks[__INDEX__][duration_minutes]"
                        class="form-control"
                        value="1"
                        min="0"
                        max="120"
                        data-duration-minutes
                        required
                    >

                    <span class="input-group-text">мин.</span>

                    <input
                        type="number"
                        name="tracks[__INDEX__][duration_seconds_part]"
                        class="form-control"
                        value="0"
                        min="0"
                        max="59"
                        data-duration-seconds
                        required
                    >

                    <span class="input-group-text">сек.</span>
                </div>

                <input
                    type="hidden"
                    name="tracks[__INDEX__][duration_seconds]"
                    value="60"
                    data-duration-total
                >

                <div class="invalid-feedback d-block" data-error-for="duration"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="track_availability___INDEX__" class="form-label">
                    Доступность
                </label>

                <select
                    id="track_availability___INDEX__"
                    name="tracks[__INDEX__][availability_code]"
                    class="form-select"
                    required
                >
                    @foreach ($availabilityReasons as $code => $reason)
                        <option value="{{ $code }}" @selected($code === 0)>
                            {{ $reason }}
                        </option>
                    @endforeach
                </select>
            </div>

        </div>

        <div class="form-check">
            <input
                type="checkbox"
                class="form-check-input"
                id="track_explicit___INDEX__"
                name="tracks[__INDEX__][explicit]"
                value="1"
            >

            <label
                class="form-check-label"
                for="track_explicit___INDEX__"
                title="Содержит нецензурную лексику или взрослые темы"
            >
                Explicit (E)
            </label>
        </div>

    </div>

</template>
