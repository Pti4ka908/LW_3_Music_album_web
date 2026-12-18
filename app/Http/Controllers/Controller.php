<?php

namespace App\Http\Controllers;

abstract class Controller
{
    // id друзей текущего пользователя для подсветки в шаблонах
    protected function friendIds(): array
    {
        $user = auth()->user();

        if ($user === null) {
            return [];
        }

        return $user->friends()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
    }
}
