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

    @if ($albums->isEmpty())

        <div class="alert alert-dark text-center py-5">
            <i class="fa-solid fa-trash-can fa-3x mb-3 text-secondary"></i>

            <h2 class="h4">Корзина пуста</h2>

            <p class="text-secondary mb-0">
                Сюда попадают удалённые альбомы, и их можно восстановить.
            </p>
        </div>

    @else

        <p class="text-secondary">
            Удалённые альбомы остаются в базе, пока вы не удалите их навсегда.
        </p>

        <div class="card album-card">

            <div class="table-responsive">

                <table class="table table-dark table-hover align-middle mb-0">

                    <thead>
                        <tr>
                            <th scope="col">Обложка</th>
                            <th scope="col">Альбом</th>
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

@endsection
