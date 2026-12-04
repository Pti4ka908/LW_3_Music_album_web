@extends('layouts.app')

@section('title', 'Добавление альбома')

@section('content')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h1 class="mb-0">Добавить альбом</h1>

        <a href="{{ route('albums.index') }}" class="btn btn-outline-light">
            <i class="fa-solid fa-arrow-left me-1"></i>
            К списку альбомов
        </a>
    </div>

    @include('albums._form')

@endsection
