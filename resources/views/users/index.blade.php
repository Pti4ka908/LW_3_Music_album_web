@extends('layouts.app')

@section('title', 'Пользователи')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="mb-1">Пользователи</h1>
            <p class="text-secondary mb-0">Перейдите в профиль пользователя, чтобы посмотреть все его альбомы.</p>
        </div>
    </div>

    @if ($users->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-users fa-3x mb-3 text-warning"></i>
            <h2 class="h4">Пользователей пока нет</h2>
        </div>

    @else

        <div class="row">

            @foreach ($users as $user)

                @php
                    $isFriend = auth()->check()
                        && in_array((int) $user->id, array_map('intval', $friendIds ?? []), true);
                @endphp

                <div class="col-12 col-md-6 col-xl-4 mb-4 album-col">

                    <article class="card album-card h-100">
                        <div class="card-body">

                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h2 class="h5 mb-0">
                                    <a
                                        href="{{ route('users.show', $user->username) }}"
                                        class="author-link {{ $isFriend ? 'friend-link' : '' }}"
                                    >
                                        {{ $user->name }}
                                    </a>
                                </h2>

                                @if ($user->isAdmin())
                                    <span class="badge text-bg-warning">админ</span>
                                @endif
                            </div>

                            <p class="text-secondary small mb-2">
                                &#64;{{ $user->username }}
                            </p>

                            <p class="card-text mb-3">
                                Альбомов: {{ $user->albums_count }}
                                · Комментариев: {{ $user->comments_count }}
                                · Друзей: {{ $user->friends_count }}
                            </p>

                        </div>

                        <div class="card-footer d-flex flex-wrap gap-2">

                            <a href="{{ route('users.show', $user->username) }}" class="btn btn-accent">
                                Альбомы пользователя
                            </a>

                            @auth
                                @if ((int) auth()->id() !== (int) $user->id)
                                    @if ($isFriend)
                                        <form action="{{ route('friendships.destroy', $user->username) }}" method="POST">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-outline-light">
                                                Удалить из друзей
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('friendships.store', $user->username) }}" method="POST">
                                            @csrf

                                            <button type="submit" class="btn btn-outline-light">
                                                Добавить в друзья
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            @endauth

                        </div>
                    </article>

                </div>

            @endforeach

        </div>

    @endif

@endsection
