@extends('layouts.app')

@section('title', 'Регистрация')

@section('content')

    <div class="row justify-content-center">

        <div class="col-12 col-md-8 col-lg-6">

            <div class="card album-card auth-card">
                <div class="card-body p-4">

                    <h1 class="h3 mb-2">Регистрация</h1>

                    <p class="text-secondary mb-4">
                        Создайте аккаунт, чтобы добавлять альбомы и общаться с друзьями.
                    </p>

                    <form action="{{ route('register') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="name" class="form-label">Имя *</label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}"
                                minlength="2"
                                maxlength="100"
                                pattern="[\p{L}]+(?:-[\p{L}]+)*(?:\s+[\p{L}]+(?:-[\p{L}]+)*)*"
                                required
                                autofocus
                                autocomplete="name"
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
                                value="{{ old('username') }}"
                                minlength="2"
                                maxlength="100"
                                pattern="[A-Za-z0-9][A-Za-z0-9_-]*"
                                required
                                autocomplete="username"
                            >

                            <div class="form-text">
                                Латинские буквы, цифры, дефис и подчёркивание. Используется в ссылке на профиль.
                            </div>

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
                                value="{{ old('email') }}"
                                minlength="2"
                                maxlength="100"
                                required
                                autocomplete="email"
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
                                minlength="8"
                                maxlength="72"
                                required
                                autocomplete="new-password"
                            >

                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">Повторите пароль *</label>

                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                class="form-control"
                                minlength="8"
                                maxlength="72"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="submit" class="btn btn-accent">
                                Зарегистрироваться
                            </button>

                            <a href="{{ route('login') }}" class="btn btn-outline-light">
                                У меня уже есть аккаунт
                            </a>
                        </div>
                    </form>

                </div>
            </div>

        </div>

    </div>

@endsection
