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

        <div class="col-12">
            <div class="card album-card">
                <div class="card-body">
                    <h2 class="h4 mb-2">OAuth2 / REST API</h2>
                    <p class="text-secondary">
                        Создайте персональный токен для API-запросов. Секрет показывается только сразу после создания.
                        Токен действует 30 дней.
                    </p>

                    @if (session('apiToken'))
                        <div class="alert alert-warning" role="alert">
                            <strong>Скопируйте токен сейчас — позже его нельзя будет посмотреть.</strong>
                            <code class="d-block text-break mt-2">{{ session('apiToken') }}</code>
                        </div>
                    @endif

                    <form action="{{ route('profile.apiTokens.store') }}" method="POST" class="row g-2 align-items-end mb-4">
                        @csrf
                        <div class="col-12 col-md-6">
                            <label for="token_name" class="form-label">Название токена *</label>
                            <input
                                type="text"
                                id="token_name"
                                name="token_name"
                                class="form-control @error('token_name') is-invalid @enderror"
                                minlength="2"
                                maxlength="100"
                                required
                            >
                            @error('token_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-accent">Создать токен</button>
                        </div>
                    </form>

                    <p class="small text-secondary">
                        Для запросов передавайте заголовок
                        <code>Authorization: Bearer ВАШ_ТОКЕН</code>.
                        API доступен по адресу <code>{{ url('/api') }}</code>.
                    </p>

                    @if ($apiTokens->isNotEmpty())
                        <h3 class="h5 mt-4">Мои токены</h3>
                        <div class="table-responsive">
                            <table class="table table-dark table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Название</th>
                                        <th>Создан</th>
                                        <th>Последнее использование</th>
                                        <th>Истекает</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($apiTokens as $apiToken)
                                        <tr>
                                            <td>{{ $apiToken->name }}</td>
                                            <td>{{ $apiToken->created_at?->format('d.m.Y H:i') }}</td>
                                            <td>{{ $apiToken->last_used_at?->format('d.m.Y H:i') ?? 'ещё не использовался' }}</td>
                                            <td>{{ $apiToken->expires_at?->format('d.m.Y H:i') ?? 'без срока' }}</td>
                                            <td>
                                                @if (!$apiToken->revoked)
                                                    <form action="{{ route('profile.apiTokens.destroy', $apiToken->id) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            Отозвать
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="badge text-bg-secondary">отозван</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card album-card">
                <div class="card-body">
                    <h2 class="h4 mb-3">
                        Мои друзья
                        <span class="badge text-bg-secondary">{{ $friends->count() }}</span>
                    </h2>

                    @forelse ($friends as $friend)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <a href="{{ route('users.show', $friend->username) }}"
                                class="text-decoration-none text-light fw-semibold">
                                    {{ $friend->name }}
                                </a>

                                <div class="small text-secondary">
                                    &#64;{{ $friend->username }}
                                </div>
                            </div>

                            @if ($friend->isAdmin())
                                <span class="badge text-bg-warning">админ</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-secondary mb-0">
                            У вас пока нет друзей.
                        </p>
                    @endforelse

                    <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-light mt-3">
                        Найти пользователей
                    </a>
                </div>
            </div>
        </div>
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
