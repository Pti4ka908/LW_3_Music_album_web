@extends('layouts.app')

@section('title', 'Лента друзей')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="mb-1">Лента друзей</h1>
            <p class="text-secondary mb-0">
                Новые альбомы и комментарии ваших друзей в хронологическом порядке.
            </p>
        </div>

        <a href="{{ route('users.index') }}" class="btn btn-outline-light">
            <i class="fa-solid fa-users me-1"></i>
            Найти друзей
        </a>
    </div>

    @if ($activities->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-newspaper fa-3x mb-3 text-warning"></i>
            <h2 class="h4">В ленте пока пусто</h2>
            <p class="text-secondary mb-3">
                Добавьте пользователей в друзья, чтобы видеть их новые альбомы и комментарии.
            </p>
            <a href="{{ route('users.index') }}" class="btn btn-accent">
                Перейти к пользователям
            </a>
        </div>

    @else

        <div class="feed-list">

            @foreach ($activities as $activity)

                @php
                    $actor = $activity['user'];
                    $isFriend = $actor !== null
                        && in_array((int) $actor->id, array_map('intval', $friendIds ?? []), true);
                @endphp

                <article class="card album-card feed-item mb-3 {{ $activity['type'] === 'comment' ? 'feed-comment' : '' }}">
                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div>
                                @if ($actor)
                                    <a
                                        href="{{ route('users.show', $actor->username) }}"
                                        class="author-link feed-author {{ $isFriend ? 'friend-link' : '' }}"
                                    >
                                        {{ $actor->name }}
                                    </a>
                                @else
                                    <span class="text-secondary">Неизвестный пользователь</span>
                                @endif

                                @if ($activity['type'] === 'album')
                                    <span>добавил(а) новый альбом</span>
                                @else
                                    <span>оставил(а) комментарий к альбому</span>
                                @endif
                            </div>

                            <time class="small text-secondary" datetime="{{ $activity['at']?->toIso8601String() }}">
                                {{ $activity['at']?->format('d.m.Y H:i') }}
                            </time>
                        </div>

                        @if ($activity['type'] === 'album')

                            <h2 class="h5 mb-1">
                                <a href="{{ route('albums.show', $activity['album']) }}" class="author-link">
                                    {{ $activity['album']->title }}
                                </a>
                            </h2>

                            <p class="text-secondary mb-0">
                                {{ $activity['album']->artist }},
                                {{ $activity['album']->release_year }}
                                · {{ $activity['album']->type }}
                            </p>

                        @else

                            <div class="feed-comment-body mb-2">
                                {{ $activity['comment']->body }}
                            </div>

                            <a href="{{ route('albums.show', $activity['album']) }}" class="small">
                                Альбом: {{ $activity['album']->title }} — {{ $activity['album']->artist }}
                            </a>

                        @endif

                    </div>
                </article>

            @endforeach

        </div>

    @endif

@endsection
