<?php

use App\Http\Controllers\Api\AlbumController;
use App\Http\Controllers\Api\TrackController;
use App\Http\Controllers\Api\CommentController; // ДОБАВИЛИ
use Illuminate\Support\Facades\Route;

// REST API доступен только с действующим OAuth2 Bearer-токеном
Route::middleware('auth:api')->group(function () {

    // АЛЬБОМЫ
    Route::get('albums', [AlbumController::class, 'index']);
    Route::post('albums', [AlbumController::class, 'store']);
    Route::get('albums/{album}', [AlbumController::class, 'show']);
    Route::put('albums/{album}', [AlbumController::class, 'update']);

    // ТРЕКИ
    Route::get('tracks', [TrackController::class, 'index']);
    Route::get('tracks/{track}', [TrackController::class, 'show']);
    Route::get('albums/{album}/tracks', [TrackController::class, 'albumIndex']);
    Route::post('albums/{album}/tracks', [TrackController::class, 'store']);
    Route::put('albums/{album}/tracks/{track}', [TrackController::class, 'update']);

    // КОММЕНТАРИИ
    Route::get('comments', [CommentController::class, 'index']);
    Route::get('comments/{comment}', [CommentController::class, 'show']);
    Route::put('comments/{comment}', [CommentController::class, 'update']);

    Route::get('albums/{album}/comments', [CommentController::class, 'albumIndex']);
    Route::post('albums/{album}/comments', [CommentController::class, 'store']);
});