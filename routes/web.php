<?php

use App\Http\Controllers\AlbumController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// главная страница ведёт к общему списку альбомов
Route::redirect('/', '/albums');

// общая страница альбомов доступна всем
Route::get('albums', [AlbumController::class, 'index'])->name('albums.index');

require __DIR__ . '/auth.php';

// действия для авторизованных пользователей
Route::middleware('auth')->group(function () {
    // профиль
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('profile/api-tokens', [ProfileController::class, 'createApiToken'])->name('profile.apiTokens.store');
    Route::delete('profile/api-tokens/{tokenId}', [ProfileController::class, 'revokeApiToken'])->name('profile.apiTokens.destroy');

    // пользователи
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user:username}', [UserController::class, 'show'])->name('users.show');

    // лента друзей
    Route::get('feed', [FeedController::class, 'index'])->name('feed.index');

    // создание и редактирование альбомов
    Route::get('albums/create', [AlbumController::class, 'create'])->name('albums.create');
    Route::post('albums', [AlbumController::class, 'store'])->name('albums.store');
    Route::post('albums/check-duplicate', [AlbumController::class, 'checkDuplicate'])->name('albums.checkDuplicate');

    // комментарии к альбомам
    Route::post('albums/{album}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('albums/{album}/edit', [AlbumController::class, 'edit'])->name('albums.edit');
    Route::put('albums/{album}', [AlbumController::class, 'update'])->name('albums.update');
    Route::delete('albums/{album}', [AlbumController::class, 'destroy'])->name('albums.destroy');

    // добавление и удаление друзей
    Route::post('users/{user:username}/friend', [FriendshipController::class, 'store'])->name('friendships.store');
    Route::delete('users/{user:username}/friend', [FriendshipController::class, 'destroy'])->name('friendships.destroy');
});

// корзина: только администратор
Route::middleware(['auth', 'can:manage-trash'])->group(function () {
    Route::get('albums/trash', [AlbumController::class, 'trash'])->name('albums.trash');
    Route::patch('albums/trash/restore-all', [AlbumController::class, 'restoreAll'])->name('albums.restoreAll');
    Route::delete('albums/trash/force-delete-all', [AlbumController::class, 'forceDeleteAll'])->name('albums.forceDeleteAll');
    Route::patch('albums/{id}/restore', [AlbumController::class, 'restore'])->name('albums.restore');
    Route::delete('albums/{id}/force-delete', [AlbumController::class, 'forceDelete'])->name('albums.forceDelete');
    Route::patch('comments/trash/restore-all', [CommentController::class, 'restoreAll'])->name('comments.restoreAll');
    Route::delete('comments/trash/force-delete-all', [CommentController::class, 'forceDeleteAll'])->name('comments.forceDeleteAll');
    Route::patch('comments/{id}/restore', [CommentController::class, 'restore'])->name('comments.restore');
    Route::delete('comments/{id}/force-delete', [CommentController::class, 'forceDelete'])->name('comments.forceDelete');
});

// подробная страница альбома (регистрируется после конкретных маршрутов)
Route::get('albums/{album}', [AlbumController::class, 'show'])->name('albums.show');
