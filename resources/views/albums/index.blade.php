@extends('layouts.app')

@section('title', 'Музыкальные альбомы')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <h1 class="mb-0">Подборка альбомов дня</h1>

        <a href="{{ route('albums.create') }}" class="btn btn-accent">
            <i class="fa-solid fa-plus me-1"></i>
            Добавить альбом
        </a>
    </div>

    @if ($albums->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-compact-disc fa-3x mb-3 text-warning"></i>

            <h2 class="h4">Пока альбомов нет</h2>

            <p class="text-secondary mb-3">
                Добавьте первый альбом в свою коллекцию.
            </p>

            <a href="{{ route('albums.create') }}" class="btn btn-accent">
                Добавить альбом
            </a>
        </div>

    @else

        <div class="row">

            @foreach ($albums as $album)

                <div class="col-12 col-sm-6 col-md-4 col-lg-4 col-xl-3 col-xxl-3 col-wide mb-4 album-col">

                    <article class="card album-card h-100">

                        {{-- тип релиза и обложка --}}
                        <div class="position-relative">

                            <span
                                class="album-type"
                                data-bs-toggle="popover"
                                data-bs-trigger="hover focus"
                                data-bs-container="body"
                                data-bs-content="{{ \App\Models\Album::typeDescription($album->type) }}"
                                tabindex="0"
                            >
                                {{ $album->type }}
                            </span>

                            @if ($album->image_path)
                                <img
                                    src="{{ asset('storage/' . $album->image_path) }}"
                                    class="card-img-top img-fluid album-cover"
                                    alt="{{ $album->artist }} — {{ $album->title }}"
                                    loading="lazy"
                                >
                            @else
                                <div class="album-cover album-cover-empty text-center">
                                    <i class="fa-solid fa-compact-disc fa-5x text-secondary"></i>
                                </div>
                            @endif

                        </div>

                        {{-- основная информация --}}
                        <div class="card-body">

                            <h3 class="card-title h5">
                                {{ $album->title }}
                            </h3>

                            <p class="card-text">
                                {{ $album->artist }},
                                <strong>{{ $album->release_year }}</strong>
                            </p>

                            @if ($album->genre)
                                <span class="badge text-bg-secondary mb-2">
                                    {{ $album->genre }}
                                </span>
                            @endif

                            {{-- первые три трека --}}
                            <ul class="track-list">

                                @foreach ($album->tracks->take(3) as $track)

                                    <li class="d-flex justify-content-between align-items-center gap-2 mb-1 {{ !$track->isAvailable() ? 'track-blocked' : '' }}">

                                        <span class="track-title">
                                            {{ $track->track_number }}.
                                            {{ $track->title }}

                                            @if ($track->explicit)
                                                <span
                                                    class="badge text-bg-warning ms-1"
                                                    data-bs-toggle="tooltip"
                                                    title="Содержит нецензурную лексику или взрослые темы"
                                                >
                                                    E
                                                </span>
                                            @endif
                                        </span>

                                        <span class="d-flex align-items-center gap-2 flex-shrink-0">

                                            @if (!$track->isAvailable())
                                                <span
                                                    class="badge text-bg-secondary code-badge"
                                                    data-bs-toggle="tooltip"
                                                    title="Код {{ $track->availability_code }}: {{ $track->availabilityReason() }}"
                                                >
                                                    код {{ $track->availability_code }}
                                                </span>

                                                <i
                                                    class="fa-solid fa-lock text-secondary"
                                                    data-bs-toggle="tooltip"
                                                    title="Недоступно: {{ $track->availabilityReason() }}"
                                                ></i>
                                            @endif

                                            <span>{{ $track->formattedDuration() }}</span>

                                        </span>

                                    </li>

                                @endforeach

                            </ul>

                            @if ($album->tracks->count() > 3)
                                <p class="small text-secondary mt-2 mb-0">
                                    И ещё {{ $album->tracks->count() - 3 }} трек(ов)
                                </p>
                            @endif

                        </div>

                        {{-- действия --}}
                        <div class="card-footer d-flex flex-wrap gap-2">

                            <a href="{{ route('albums.show', $album) }}" class="btn btn-accent">
                                Подробнее
                            </a>

                            <a href="{{ route('albums.edit', $album) }}" class="btn btn-outline-light">
                                Изменить
                            </a>

                            <form
                                action="{{ route('albums.destroy', $album) }}"
                                method="POST"
                                onsubmit="return confirm('Удалить этот альбом?');"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-outline-danger">
                                    Удалить
                                </button>
                            </form>

                        </div>

                    </article>

                </div>

            @endforeach

        </div>

    @endif

@endsection
