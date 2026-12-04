<?php

namespace App\Providers;

use App\Models\Album;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // счётчик удалённых альбомов для ссылки на корзину
        View::composer('layouts.app', function ($view) {
            $view->with('trashedCount', Album::onlyTrashed()->count());
        });
    }
}
