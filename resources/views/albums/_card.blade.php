@php
    $creator = $album->user;
    $creatorIsFriend = $creator !== null
        && auth()->check()
        && in_array((int) $creator->id, array_map('intval', $friendIds ?? []), true);
@endphp

<article class="card album-card h-100 {{ $album->trashed() ? 'album-trashed' : '' }}">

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

        @if ($album->trashed())
            <span class="badge text-bg-danger album-deleted-badge">
                В корзине
            </span>
        @endif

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

        <p class="card-text mb-1">
            {{ $album->artist }},
            <strong>{{ $album->release_year }}</strong>
        </p>

        <p class="album-author small mb-2">
            Добавил(а):

            @if ($creator)
                <a
                    href="{{ route('users.show', $creator->username) }}"
                    class="author-link {{ $creatorIsFriend ? 'friend-link' : '' }}"
                >
                    {{ $creator->name }}
                </a>
            @else
                <span class="text-secondary">неизвестный пользователь</span>
            @endif
        </p>

        <p class="small text-secondary mb-2">
            Комментариев: {{ $album->comments_count ?? 0 }}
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
                            <i
                                class="fa-solid fa-lock text-secondary"
                                data-bs-toggle="tooltip"
                                title="Недоступен: {{ $track->availabilityReason() }}"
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

        @if ($album->trashed())

            @can('restore-album', $album)
                <form action="{{ route('albums.restore', $album->id) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <button type="submit" class="btn btn-accent">
                        <i class="fa-solid fa-rotate-left me-1"></i>
                        Восстановить
                    </button>
                </form>
            @endcan

            @can('force-delete-album', $album)
                <form
                    action="{{ route('albums.forceDelete', $album->id) }}"
                    method="POST"
                    onsubmit="return confirm('Удалить альбом навсегда? Это действие нельзя отменить.');"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-outline-danger">
                        <i class="fa-solid fa-trash me-1"></i>
                        Навсегда
                    </button>
                </form>
            @endcan

        @else

            <a href="{{ route('albums.show', $album) }}" class="btn btn-accent">
                Подробнее
            </a>

            @can('update-album', $album)
                <a href="{{ route('albums.edit', $album) }}" class="btn btn-outline-light">
                    Изменить
                </a>
            @endcan

            @can('delete-album', $album)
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
            @endcan

        @endif

    </div>

</article>
