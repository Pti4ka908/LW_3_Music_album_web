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

                    <li class="nav-item">
                        <a
                            class="nav-link {{ request()->routeIs('albums.create') ? 'active' : '' }}"
                            href="{{ route('albums.create') }}"
                        >
                            Добавить альбом
                        </a>
                    </li>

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
                </ul>

                <button type="button" class="btn btn-accent btn-download">
                    Загрузить
                </button>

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

        {{-- ошибка полного дубликата --}}
        @if ($errors->has('duplicate'))
            @php $duplicateAlbum = session('duplicateAlbum'); @endphp

            <div class="alert alert-danger" role="alert">
                <strong>Ошибка</strong>

                <p class="{{ $duplicateAlbum ? 'mb-2' : 'mb-0' }}">
                    {{ $errors->first('duplicate') }}
                </p>

                @if ($duplicateAlbum)
                    <p class="small mb-2">
                        @if ($duplicateAlbum['trashed'])
                            Альбом «{{ $duplicateAlbum['title'] }}»
                            ({{ $duplicateAlbum['artist'] }}) находится в корзине.
                            Восстановите его, чтобы продолжить работу с ним.
                        @else
                            Такой альбом уже есть в списке:
                            «{{ $duplicateAlbum['title'] }}»
                            ({{ $duplicateAlbum['artist'] }}).
                        @endif
                    </p>

                    <div class="d-flex flex-wrap gap-2">
                        @if ($duplicateAlbum['trashed'])
                            <form
                                action="{{ route('albums.restore', $duplicateAlbum['id']) }}"
                                method="POST"
                            >
                                @csrf
                                @method('PATCH')

                                <input type="hidden" name="redirect" value="album">

                                <button type="submit" class="btn btn-sm btn-accent">
                                    <i class="fa-solid fa-rotate-left me-1"></i>
                                    Восстановить из корзины
                                </button>
                            </form>

                            <a href="{{ route('albums.trash') }}" class="btn btn-sm btn-outline-light">
                                Открыть корзину
                            </a>
                        @else
                            <a
                                href="{{ route('albums.show', $duplicateAlbum['id']) }}"
                                class="btn btn-sm btn-outline-light"
                            >
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>
                                Открыть альбом
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- остальные ошибки формы --}}
        @if ($errors->any() && !$errors->has('duplicate'))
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

    {{-- всплывающее уведомление кнопки загрузки --}}
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1200;">
        <div
            id="downloadToast"
            class="toast"
            role="alert"
            aria-live="assertive"
            aria-atomic="true"
            data-bs-delay="3500"
        >
            <div class="toast-header">
                <i class="fa-solid fa-compact-disc fa-spin text-warning me-2" aria-hidden="true"></i>
                <strong class="me-auto">Загрузка</strong>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="toast"
                    aria-label="Закрыть"
                ></button>
            </div>

            <div class="toast-body">
                Извините, в текущий момент этот функционал недоступен.
            </div>
        </div>
    </div>

    <script src="{{ mix('js/app.js') }}" defer></script>

    @stack('scripts')

</body>
</html>
