@extends('layouts.app')

@section('title', 'Корзина')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

        <h1 class="mb-0">
            <i class="fa-solid fa-trash-can text-warning me-2"></i>
            Корзина
        </h1>

        <a href="{{ route('albums.index') }}" class="btn btn-outline-light">
            <i class="fa-solid fa-arrow-left me-1"></i>
            К списку альбомов
        </a>

    </div>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a
                class="nav-link {{ $activeTab === 'albums' ? 'active' : '' }}"
                href="{{ route('albums.trash', ['tab' => 'albums']) }}"
            >
                Альбомы
                <span class="badge text-bg-secondary ms-1">{{ $albums->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a
                class="nav-link {{ $activeTab === 'comments' ? 'active' : '' }}"
                href="{{ route('albums.trash', ['tab' => 'comments']) }}"
            >
                Комментарии
                <span class="badge text-bg-secondary ms-1">{{ $trashedComments->count() }}</span>
            </a>
        </li>
    </ul>

    @if ($activeTab === 'comments')

        @if ($trashedComments->isEmpty())

            <div class="alert alert-dark text-center py-5">
                <i class="fa-solid fa-comments fa-3x mb-3 text-secondary"></i>
                <h2 class="h4">Удалённых комментариев нет</h2>
                <p class="text-secondary mb-0">
                    Удалённые комментарии можно восстановить или удалить навсегда.
                </p>
            </div>

        @else

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <p class="text-secondary mb-0">
                    Удалённые комментарии можно восстановить или удалить навсегда.
                    В корзине: {{ $trashedComments->count() }}.
                </p>

                <div class="d-flex flex-wrap gap-2 trash-bulk-actions">
                    <form action="{{ route('comments.restoreAll') }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-accent">
                            <i class="fa-solid fa-rotate-left me-1"></i>
                            Восстановить всё
                        </button>
                    </form>

                    <form
                        action="{{ route('comments.forceDeleteAll') }}"
                        method="POST"
                        onsubmit="return confirm('Удалить все комментарии навсегда? Это действие нельзя отменить.');"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="fa-solid fa-trash me-1"></i>
                            Удалить всё
                        </button>
                    </form>
                </div>
            </div>

            <div class="card album-card">
                <div class="table-responsive">
                    <table class="table table-dark table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Комментарий</th>
                                <th scope="col">Автор</th>
                                <th scope="col">Альбом</th>
                                <th scope="col">Удалён</th>
                                <th scope="col" class="text-end">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trashedComments as $comment)
                                <tr>
                                    <td class="text-break">{{ $comment->body }}</td>
                                    <td>
                                        @if ($comment->user)
                                            <a href="{{ route('users.show', $comment->user->username) }}">
                                                {{ $comment->user->name }}
                                            </a>
                                        @else
                                            <span class="text-secondary">неизвестен</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $comment->album?->title ?? 'Альбом удалён' }}
                                    </td>
                                    <td class="small text-secondary">
                                        {{ $comment->deleted_at?->format('d.m.Y H:i') }}
                                    </td>
                                    <td class="text-end">
                                        <div class="trash-actions d-inline-flex flex-wrap gap-2 justify-content-end">
                                            <form action="{{ route('comments.restore', $comment->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-accent">
                                                    <i class="fa-solid fa-rotate-left me-1"></i>
                                                    Восстановить
                                                </button>
                                            </form>

                                            <form
                                                action="{{ route('comments.forceDelete', $comment->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Удалить комментарий навсегда? Это действие нельзя отменить.');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fa-solid fa-trash me-1"></i>
                                                    Навсегда
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        @endif

    @else

    @if ($albums->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-trash-can fa-3x mb-3 text-secondary"></i>

            <h2 class="h4">Корзина пуста</h2>

            <p class="text-secondary mb-0">
                Сюда попадают удалённые альбомы, и их можно восстановить.
            </p>
        </div>

    @else

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <p class="text-secondary mb-0">
                Удалённые альбомы остаются в базе, пока вы не удалите их навсегда.
                Доступно действий: {{ $albums->count() }}.
            </p>

            <div class="d-flex flex-wrap gap-2 trash-bulk-actions">

                <form action="{{ route('albums.restoreAll') }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <button type="submit" class="btn btn-accent">
                        <i class="fa-solid fa-rotate-left me-1"></i>
                        Восстановить всё
                    </button>
                </form>

                <form
                    action="{{ route('albums.forceDeleteAll') }}"
                    method="POST"
                    onsubmit="return confirm('Удалить все альбомы из корзины навсегда? Это действие нельзя отменить.');"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-outline-danger">
                        <i class="fa-solid fa-trash me-1"></i>
                        Удалить всё
                    </button>
                </form>

            </div>
        </div>

        <div class="card album-card">

            <div class="table-responsive">

                <table class="table table-dark table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th scope="col">Обложка</th>
                            <th scope="col">Альбом</th>
                            <th scope="col">Владелец</th>
                            <th scope="col">Удалён</th>
                            <th scope="col" class="text-end">Действия</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($albums as $album)

                            <tr>

                                <td style="width: 80px;">
                                    @if ($album->image_path)
                                        <img
                                            src="{{ asset('storage/' . $album->image_path) }}"
                                            alt="{{ $album->title }}"
                                            class="rounded trash-thumb"
                                        >
                                    @else
                                        <div class="trash-thumb d-flex align-items-center justify-content-center rounded bg-secondary bg-opacity-25">
                                            <i class="fa-solid fa-compact-disc text-secondary"></i>
                                        </div>
                                    @endif
                                </td>

                                <td>
                                    <div class="fw-semibold">{{ $album->title }}</div>

                                    <div class="small text-secondary">
                                        {{ $album->artist }}, {{ $album->release_year }}
                                        · {{ $album->type }}
                                        · треков: {{ $album->tracks->count() }}
                                    </div>
                                </td>

                                <td class="small">
                                    @if ($album->user)
                                        <a href="{{ route('users.show', $album->user->username) }}">
                                            {{ $album->user->name }}
                                        </a>
                                    @else
                                        <span class="text-secondary">неизвестен</span>
                                    @endif
                                </td>

                                <td class="small text-secondary">
                                    {{ $album->deleted_at?->format('d.m.Y H:i') }}
                                </td>

                                <td class="text-end">
                                    <div class="trash-actions d-inline-flex flex-wrap gap-2 justify-content-end">

                                        <form action="{{ route('albums.restore', $album->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')

                                            <button type="submit" class="btn btn-sm btn-accent">
                                                <i class="fa-solid fa-rotate-left me-1"></i>
                                                Восстановить
                                            </button>
                                        </form>

                                        <form
                                            action="{{ route('albums.forceDelete', $album->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Удалить альбом навсегда? Это действие нельзя отменить.');"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fa-solid fa-trash me-1"></i>
                                                Навсегда
                                            </button>
                                        </form>

                                    </div>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

    @endif

    @endif

@endsection
