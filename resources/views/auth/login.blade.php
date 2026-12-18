@extends('layouts.app')

@section('title', 'Вход')

@section('content')

    <div class="row justify-content-center">

        <div class="col-12 col-md-8 col-lg-5">

            <div class="card album-card auth-card">
                <div class="card-body p-4">

                    <h1 class="h3 mb-2">Вход</h1>

                    <p class="text-secondary mb-4">
                        Войдите, чтобы добавлять альбомы, комментарии и друзей.
                    </p>

                    <form action="{{ route('login') }}" method="POST" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="username"
                            >

                            @error('email')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Пароль *</label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                required
                                autocomplete="current-password"
                            >

                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                            <div class="form-check">
                                <input
                                    type="checkbox"
                                    class="form-check-input"
                                    id="remember"
                                    name="remember"
                                    @checked(old('remember'))
                                >

                                <label class="form-check-label" for="remember">
                                    Запомнить меня
                                </label>
                            </div>

                            <button
                                type="button"
                                class="btn btn-link p-0 text-decoration-none"
                                data-bs-toggle="modal"
                                data-bs-target="#forgotPasswordModal"
                            >
                                Забыли пароль?
                            </button>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="submit" class="btn btn-accent">
                                Войти
                            </button>

                            <a href="{{ route('register') }}" class="btn btn-outline-light">
                                Регистрация
                            </a>
                        </div>
                    </form>

                </div>
            </div>

        </div>

    </div>

    {{-- карточка «Вспоминай» вместо восстановления пароля --}}
    <div
        class="modal fade"
        id="forgotPasswordModal"
        tabindex="-1"
        aria-labelledby="forgotPasswordModalLabel"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content album-card">
                <div class="modal-header">
                    <h2 class="modal-title h4" id="forgotPasswordModalLabel">Вспоминай</h2>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Закрыть"
                    ></button>
                </div>

                <div class="modal-body text-center">
                    <video
                        class="rickroll-video"
                        controls
                        playsinline
                        preload="metadata"
                        title="Вспоминай"
                    >
                        <source src="{{ asset('video/rickroll.mp4') }}" type="video/mp4">
                        Ваш браузер не поддерживает воспроизведение видео.
                    </video>
                </div>
            </div>
        </div>
    </div>

@endsection
