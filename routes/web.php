<?php

use App\Http\Controllers\AlbumController;
use Illuminate\Support\Facades\Route;

// главная страница ведёт к списку альбомов
Route::redirect('/', '/albums');

// проверка дубликата при вводе в форме
Route::post('albums/check-duplicate', [AlbumController::class, 'checkDuplicate'])->name('albums.checkDuplicate');

// корзина: список, восстановление и окончательное удаление
Route::get('albums/trash', [AlbumController::class, 'trash'])->name('albums.trash');
Route::patch('albums/{id}/restore', [AlbumController::class, 'restore'])->name('albums.restore');
Route::delete('albums/{id}/force-delete', [AlbumController::class, 'forceDelete'])->name('albums.forceDelete');

// все действия CRUD для альбомов
Route::resource('albums', AlbumController::class);
