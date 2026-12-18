@extends('layouts.app')

@section('title', 'Профиль')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="mb-1">Профиль</h1>
            <p class="text-secondary mb-0">
                &#64;{{ $user->username }}
                @if ($user->isAdmin())
                    <span class="badge text-bg-warning ms-1">админ</span>
                @endif
            </p>
        </div>

        <a href="{{ route('users.show', $user->username) }}" class="btn btn-outline-light">
            <i class="fa-solid fa-compact-disc me-1"></i>
            Мои альбомы
        </a>
    </div>

    <div class="row g-4">

        <div class="col-12 col-lg-6">

            <div class="card album-card h-100">
                <div class="card-body">

                    <h2 class="h4 mb-3">Данные профиля</h2>

                    <form action="{{ route('profile.update') }}" method="POST" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="name" class="form-label">Имя *</label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $user->name) }}"
                                minlength="2"
                                maxlength="100"
                                required
                            >

                            @error('name')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="username" class="form-label">Username *</label>

                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="form-control @error('username') is-invalid @enderror"
                                value="{{ old('username', $user->username) }}"
                                minlength="2"
                                maxlength="100"
                                pattern="[A-Za-z0-9][A-Za-z0-9_-]*"
                                required
                            >

                            @error('username')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $user->email) }}"
                                minlength="2"
                                maxlength="100"
                                required
                            >

                            @error('email')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-accent">
                            Сохранить изменения
                        </button>
                    </form>

                </div>
            </div>

        </div>

        <div class="col-12 col-lg-6">

            <div class="card album-card h-100">
                <div class="card-body">

                    <h2 class="h4 mb-3">Смена пароля</h2>

                    <form action="{{ route('profile.password') }}" method="POST" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="current_password" class="form-label">Текущий пароль *</label>

                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                class="form-control @error('current_password') is-invalid @enderror"
                                required
                                autocomplete="current-password"
                            >

                            @error('current_password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">Новый пароль *</label>

                            <input
                                type="password"
                                id="new_password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >

                            <div class="form-text">
                                Не менее 8 символов. Новый пароль сохраняется в виде хеша.
                            </div>

                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="new_password_confirmation" class="form-label">Повторите новый пароль *</label>

                            <input
                                type="password"
                                id="new_password_confirmation"
                                name="password_confirmation"
                                class="form-control"
                                minlength="8"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <button type="submit" class="btn btn-accent">
                            Сменить пароль
                        </button>
                    </form>

                </div>
            </div>

        </div>

    </div>

@endsection
