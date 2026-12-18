<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    // список всех пользователей с переходом к их альбомам
    public function index()
    {
        $users = User::withCount(['albums', 'comments', 'friends'])
            ->orderBy('name')
            ->get();

        $friendIds = $this->friendIds();

        return view('users.index', compact('users', 'friendIds'));
    }

    // альбомы конкретного пользователя (ссылка по username)
    public function show(User $user)
    {
        $currentUser = auth()->user();
        $isAdmin = $currentUser !== null && $currentUser->isAdmin();

        $query = $user->albums()
            ->with(['tracks', 'user'])
            ->withCount('comments');

        // администратор видит и удалённые альбомы пользователя
        if ($isAdmin) {
            $query->withTrashed();
        }

        $albums = $query
            ->orderByDesc('release_year')
            ->orderBy('title')
            ->get();

        $friendIds = $this->friendIds();

        return view('users.show', compact('user', 'albums', 'friendIds'));
    }
}
