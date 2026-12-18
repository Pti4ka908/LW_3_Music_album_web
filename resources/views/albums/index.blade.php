@extends('layouts.app')

@section('title', 'Музыкальные альбомы')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="mb-1">Все альбомы</h1>
            <p class="text-secondary mb-0">Общая подборка карточек, созданных всеми зарегистрированными пользователями</p>
        </div>

        @auth
            <a href="{{ route('albums.create') }}" class="btn btn-accent">
                <i class="fa-solid fa-plus me-1"></i>
                Добавить альбом
            </a>
        @endauth
    </div>

    @if ($albums->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-compact-disc fa-3x mb-3 text-warning"></i>

            <h2 class="h4">Пока альбомов нет</h2>

            <p class="text-secondary mb-3">
                @auth
                    Добавьте первый альбом в общую коллекцию.
                @else
                    Войдите в аккаунт, чтобы добавить первый альбом.
                @endauth
            </p>

            @auth
                <a href="{{ route('albums.create') }}" class="btn btn-accent">
                    Добавить альбом
                </a>
            @else
                <a href="{{ route('login') }}" class="btn btn-accent">
                    Войти
                </a>
            @endauth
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
