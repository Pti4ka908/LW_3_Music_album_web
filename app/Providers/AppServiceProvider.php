<?php

namespace App\Providers;

use App\Models\Album;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::tokensCan([
            'albums:read' => 'Просмотр альбомов и треков',
            'albums:write' => 'Создание и изменение альбомов',
            'tracks:read' => 'Просмотр треков',
            'tracks:write' => 'Добавление и изменение треков',
            'comments:read' => 'Просмотр комментариев',
            'comments:write' => 'Добавление и изменение своих комментариев',
        ]);
        Passport::tokensExpireIn(now()->addDays(30));

        // правила доступа для альбомов
        Gate::define('update-album', function (User $user, Album $album) {
            return $user->isAdmin() || (int) $album->user_id === (int) $user->id;
        });

        Gate::define('delete-album', function (User $user, Album $album) {
            return $user->isAdmin() || (int) $album->user_id === (int) $user->id;
        });

        Gate::define('restore-album', function (User $user, Album $album) {
            return $user->isAdmin();
        });

        Gate::define('force-delete-album', function (User $user, Album $album) {
            return $user->isAdmin();
        });

        // корзина доступна только администратору
        Gate::define('manage-trash', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('delete-comment', function (User $user, Comment $comment) {
            return $user->isAdmin() || (int) $comment->user_id === (int) $user->id;
        });

        Gate::define('update-comment', function (User $user, Comment $comment) {
            return $user->isAdmin() || (int) $comment->user_id === (int) $user->id;
        });

        // счётчик удалённых альбомов для ссылки на корзину
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $view->with(
                'trashedCount',
                $user && $user->isAdmin()
                    ? Album::onlyTrashed()->count() + Comment::onlyTrashed()->count()
                    : 0
            );
        });
    }
}
