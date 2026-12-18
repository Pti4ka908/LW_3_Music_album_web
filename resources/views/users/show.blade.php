@extends('layouts.app')

@section('title', 'Альбомы пользователя ' . $user->name)

@section('content')

    @php
        $isFriend = auth()->check()
            && in_array((int) $user->id, array_map('intval', $friendIds ?? []), true);
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="mb-1">
                <a
                    href="{{ route('users.show', $user->username) }}"
                    class="author-link {{ $isFriend ? 'friend-link' : '' }}"
                >
                    {{ $user->name }}
                </a>

                @if ($user->isAdmin())
                    <span class="badge text-bg-warning align-middle profile-admin-badge">админ</span>
                @endif
            </h1>

            <p class="text-secondary mb-0">
                &#64;{{ $user->username }} · альбомов: {{ $albums->count() }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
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

            <a href="{{ route('users.index') }}" class="btn btn-outline-light">
                <i class="fa-solid fa-arrow-left me-1"></i>
                К пользователям
            </a>
        </div>
    </div>

    @if ($albums->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-compact-disc fa-3x mb-3 text-warning"></i>
            <h2 class="h4">У пользователя пока нет альбомов</h2>
        </div>

    @else

        <div class="row">

            @foreach ($albums as $album)

                <div class="col-12 col-sm-6 col-md-4 col-lg-4 col-xl-3 col-xxl-3 col-wide mb-4 album-col">
                    @include('albums._card', ['album' => $album, 'friendIds' => $friendIds])
                </div>

            @endforeach

        </div>

    @endif

@endsection
