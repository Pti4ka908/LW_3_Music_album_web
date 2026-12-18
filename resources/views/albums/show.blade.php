@extends('layouts.app')

@section('title', $album->artist . ' — ' . $album->title)

@section('content')

    @php
        $friendIdsInt = array_map('intval', $friendIds ?? []);
        $creator = $album->user;
        $creatorIsFriend = $creator !== null
            && auth()->check()
            && in_array((int) $creator->id, $friendIdsInt, true);
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

        <h1 class="mb-0">Информация об альбоме</h1>

        <a href="{{ route('albums.index') }}" class="btn btn-outline-light">
            <i class="fa-solid fa-arrow-left me-1"></i>
            К списку альбомов
        </a>

    </div>

    {{-- основная информация --}}
    <div class="card album-card mb-4">
        <div class="card-body">

            <div class="row g-4">

                {{-- обложка --}}
                <div class="col-12 col-md-4">

                    @if ($album->image_path)
                        <img
                            src="{{ asset('storage/' . $album->image_path) }}"
                            class="img-fluid rounded w-100"
                            alt="{{ $album->artist }} — {{ $album->title }}"
                        >
                    @else
                        <div class="album-cover album-cover-empty text-center">
                            <i class="fa-solid fa-compact-disc fa-5x text-secondary"></i>
                            <p class="text-secondary mt-3">Обложка не добавлена</p>
                        </div>
                    @endif

                </div>

                {{-- сведения об альбоме --}}
                <div class="col-12 col-md-8">

                    <span
                        class="badge text-bg-warning mb-3 album-type-badge"
                        data-bs-toggle="popover"
                        data-bs-trigger="hover focus"
                        data-bs-container="body"
                        data-bs-content="{{ \App\Models\Album::typeDescription($album->type) }}"
                        tabindex="0"
                    >
                        {{ $album->type }}
                    </span>

                    <h2 class="display-6 mb-2">
                        {{ $album->title }}
                    </h2>

                    <h3 class="h4 text-secondary mb-3">
                        {{ $album->artist }}
                    </h3>

                    <p>
                        <strong>Добавил(а):</strong>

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

                    <p>
                        <strong>Год выпуска:</strong>
                        <span>{{ $album->release_year }}</span>
                    </p>

                    @if ($album->genre)
                        <p>
                            <strong>Жанр:</strong>
                            <span class="badge text-bg-secondary">{{ $album->genre }}</span>
                        </p>
                    @endif

                    <div class="mt-4">
                        <h3 class="h5">Описание</h3>

                        @if ($album->description)
                            <p class="text-break">{{ $album->description }}</p>
                        @else
                            <p class="text-secondary">Описание не добавлено</p>
                        @endif
                    </div>

                    <div class="mt-3">
                        <h3 class="h5">О типе релиза</h3>
                        <p class="text-break text-secondary">
                            {{ \App\Models\Album::typeDescription($album->type) }}
                        </p>
                    </div>

                    @if ($album->interesting_fact)
                        <div class="mt-3">
                            <h3 class="h5">
                                <i class="fa-solid fa-lightbulb text-warning me-1"></i>
                                Интересный факт
                            </h3>

                            <p class="text-break">
                                {{ $album->interesting_fact }}
                            </p>
                        </div>
                    @endif

                </div>

            </div>

        </div>
    </div>

    {{-- список треков --}}
    <div class="card album-card mb-4">
        <div class="card-body">

            <h2 class="h4 mb-4">
                <i class="fa-solid fa-music text-warning me-2"></i>
                Трек-лист
            </h2>

            @if ($album->tracks->isEmpty())

                <p class="text-secondary">
                    Для этого альбома пока не добавлены треки.
                </p>

            @else

                <div class="table-responsive">

                    <table class="table table-dark table-hover align-middle">

                        <thead>
                            <tr>
                                <th scope="col">№</th>
                                <th scope="col">Название</th>
                                <th scope="col">Статус</th>
                                <th scope="col" class="text-center">Длительность</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($album->tracks as $track)

                                <tr class="{{ !$track->isAvailable() ? 'track-blocked' : '' }}">

                                    <td>{{ $track->track_number }}</td>

                                    <td>
                                        {{ $track->title }}

                                        @if ($track->explicit)
                                            <span
                                                class="badge text-bg-warning ms-2"
                                                data-bs-toggle="tooltip"
                                                title="Содержит нецензурную лексику или взрослые темы"
                                            >
                                                E
                                            </span>
                                        @endif
                                    </td>

                                    <td>

                                        @if ($track->isAvailable())

                                            <span class="text-success">
                                                <i class="fa-solid fa-circle-check me-1"></i>
                                                Доступен
                                            </span>

                                        @else

                                            <span class="text-secondary">
                                                <i
                                                    class="fa-solid fa-lock me-1"
                                                    data-bs-toggle="tooltip"
                                                    title="Недоступен: {{ $track->availabilityReason() }}"
                                                ></i>
                                                Недоступен
                                            </span>

                                        @endif

                                    </td>

                                    <td class="text-center">
                                        {{ $track->formattedDuration() }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <p class="text-secondary small mb-0">
                    Всего треков: {{ $album->tracks->count() }}
                </p>

            @endif

        </div>
    </div>

    {{-- комментарии --}}
    <div class="card album-card mb-4" id="comments">
        <div class="card-body">

            <h2 class="h4 mb-4">
                <i class="fa-solid fa-comments text-warning me-2"></i>
                Комментарии ({{ $album->comments->count() }})
            </h2>

            @if ($album->comments->isEmpty())

                <p class="text-secondary">
                    Комментариев пока нет. Будьте первым!
                </p>

            @else

                <div class="comments-list mb-4">

                    @foreach ($album->comments as $comment)

                        @php
                            $commentUser = $comment->user;
                            $commentIsFriend = $commentUser !== null
                                && auth()->check()
                                && in_array((int) $commentUser->id, $friendIdsInt, true);
                        @endphp

                        <article class="comment-item p-3 rounded mb-3 {{ $commentIsFriend ? 'friend-comment' : '' }}">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    @if ($commentUser)
                                        <a
                                            href="{{ route('users.show', $commentUser->username) }}"
                                            class="author-link {{ $commentIsFriend ? 'friend-link' : '' }}"
                                        >
                                            {{ $commentUser->name }}
                                        </a>
                                    @else
                                        <span class="text-secondary">Неизвестный пользователь</span>
                                    @endif

                                    @if ($commentIsFriend)
                                        <span class="badge text-bg-success ms-1">друг</span>
                                    @endif

                                    @if (auth()->check() && (int) auth()->id() === (int) $comment->user_id)
                                        <span class="badge text-bg-secondary ms-1">вы</span>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center gap-2">
                                    <time class="small text-secondary" datetime="{{ $comment->created_at?->toIso8601String() }}">
                                        {{ $comment->created_at?->format('d.m.Y H:i') }}
                                    </time>

                                    @can('delete-comment', $comment)
                                        <form
                                            action="{{ route('comments.destroy', $comment) }}"
                                            method="POST"
                                            onsubmit="return confirm('Переместить этот комментарий в корзину?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fa-solid fa-trash me-1"></i>
                                                В корзину
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>

                            <p class="mb-0 text-break">{{ $comment->body }}</p>
                        </article>

                    @endforeach

                </div>

            @endif

            @auth

                <form
                    action="{{ route('comments.store', $album) }}"
                    method="POST"
                    class="comment-form"
                    data-comment-form
                    novalidate
                >
                    @csrf

                    <div class="mb-3">
                        <label for="commentBody" class="form-label">Оставить комментарий</label>

                        <textarea
                            id="commentBody"
                            name="body"
                            class="form-control @error('body') is-invalid @enderror"
                            rows="3"
                            minlength="2"
                            maxlength="500"
                            required
                            data-comment-input
                            placeholder="Напишите комментарий к альбому"
                        >{{ old('body') }}</textarea>

                        <div class="invalid-feedback @error('body') d-block @enderror" data-comment-error>
                            @error('body')
                                {{ $message }}
                            @enderror
                        </div>

                        <div class="form-text">
                            От 2 до 500 символов. Первый символ — буква или цифра.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent">
                        <i class="fa-solid fa-paper-plane me-1"></i>
                        Отправить
                    </button>
                </form>

            @else

                <p class="mb-0 text-secondary">
                    <a href="{{ route('login') }}">Войдите</a>
                    или
                    <a href="{{ route('register') }}">зарегистрируйтесь</a>,
                    чтобы оставить комментарий.
                </p>

            @endauth

        </div>
    </div>

    {{-- действия с альбомом --}}
    <div class="d-flex flex-wrap gap-2 mb-5">

        @can('update-album', $album)
            <a href="{{ route('albums.edit', $album) }}" class="btn btn-accent">
                <i class="fa-solid fa-pen me-1"></i>
                Редактировать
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
                    <i class="fa-solid fa-trash me-1"></i>
                    Удалить
                </button>

            </form>
        @endcan

        <a href="{{ route('albums.index') }}" class="btn btn-outline-light">
            Назад
        </a>

    </div>

@endsection
