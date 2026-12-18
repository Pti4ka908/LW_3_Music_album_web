<!DOCTYPE html>
<html lang="ru" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Музыкальные альбомы')</title>

    <link rel="stylesheet" href="{{ mix('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fontawesome.min.css') }}">

    @stack('styles')
</head>
<body>

    {{-- шапка сайта --}}
    <nav class="navbar navbar-expand-lg header mb-4">
        <div class="container">

            <a class="navbar-brand d-flex align-items-center" href="{{ route('albums.index') }}">
                <span class="logo me-2" aria-hidden="true">
                    <i class="fa-solid fa-compact-disc"></i>
                </span>

                <span class="site_name">Музыкальные альбомы</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-controls="mainNav"
                aria-expanded="false"
                aria-label="Переключить навигацию"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">

                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('albums.index') ? 'active' : '' }}"
                            href="{{ route('albums.index') }}"
                        >
                            Главная
                        </a>
                    </li>
                    @auth
                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                            href="{{ route('users.index') }}"
                        >
                            Пользователи
                        </a>
                    </li>
                    @endauth
                    @auth
                        <li class="nav-item">
                            <a
                                class="nav-link {{ request()->routeIs('feed.index') ? 'active' : '' }}"
                                href="{{ route('feed.index') }}"
                            >
                                Лента
                            </a>
                        </li>

                        <li class="nav-item">
                            <a
                                class="nav-link {{ request()->routeIs('albums.create') ? 'active' : '' }}"
                                href="{{ route('albums.create') }}"
                            >
                                Добавить альбом
                            </a>
                        </li>

                        @if (auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a
                                    class="nav-link {{ request()->routeIs('albums.trash') ? 'active' : '' }}"
                                    href="{{ route('albums.trash') }}"
                                >
                                    Корзина

                                    @if (($trashedCount ?? 0) > 0)
                                        <span class="badge text-bg-warning ms-1">{{ $trashedCount }}</span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-2 mb-lg-0">
                    @auth
                        <a class="nav-link text-light px-0" href="{{ route('profile.edit') }}">
                            {{ auth()->user()->name }}

                            @if (auth()->user()->isAdmin())
                                <span class="badge text-bg-warning ms-1">админ</span>
                            @endif
                        </a>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf

                            <button type="submit" class="btn btn-sm btn-outline-light">
                                Выйти
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">
                            Войти
                        </a>

                        <a href="{{ route('register') }}" class="btn btn-sm btn-accent">
                            Регистрация
                        </a>
                    @endauth
                </div>

            </div>
        </div>
    </nav>

    {{-- основной контент --}}
    <main class="container my-4">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Закрыть"
                ></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Проверьте форму</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

    </main>

    {{-- футер --}}
    <footer class="footer">
        <div class="container footer_container">

            <span>© Броницкий Михаил</span>

            <div>
                <a class="social" href="#" aria-label="VK">VK</a>
                <a class="social" href="#" aria-label="Telegram">TG</a>
            </div>

        </div>
    </footer>

    <script src="{{ mix('js/app.js') }}" defer></script>

    @stack('scripts')

</body>
</html>
