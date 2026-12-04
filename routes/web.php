<?php

use App\Http\Controllers\AlbumController;
use Illuminate\Support\Facades\Route;

// главная страница ведёт к списку альбомов
Route::redirect('/', '/albums');

// все действия CRUD для альбомов
Route::resource('albums', AlbumController::class);
