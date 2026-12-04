@extends('layouts.app')

@section('title', 'Редактирование альбома')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="mb-0">Редактировать альбом</h1>

        <a href="{{ route('albums.show', $album) }}" class="btn btn-outline-light">
            <i class="fa-solid fa-arrow-left me-1"></i>
            К альбому
        </a>
    </div>

    @include('albums._form')

@endsection
