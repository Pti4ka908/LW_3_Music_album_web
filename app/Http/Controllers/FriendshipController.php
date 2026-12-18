<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FriendshipController extends Controller
{
    // добавление в друзья (обратная связь создаётся событием модели)
    public function store(Request $request, User $user)
    {
        $current = $request->user();

        if ((int) $current->id === (int) $user->id) {
            throw ValidationException::withMessages([
                'friend' => 'Нельзя добавить в друзья самого себя.',
            ]);
        }

        DB::transaction(function () use ($current, $user) {
            Friendship::firstOrCreate([
                'user_id' => $current->id,
                'friend_id' => $user->id,
            ]);
        });

        return back()->with('success', 'Пользователь добавлен в друзья.');
    }

    // удаление из друзей в обе стороны
    public function destroy(Request $request, User $user)
    {
        $current = $request->user();

        if ((int) $current->id === (int) $user->id) {
            throw ValidationException::withMessages([
                'friend' => 'Нельзя удалить из друзей самого себя.',
            ]);
        }

        DB::transaction(function () use ($current, $user) {
            Friendship::where('user_id', $current->id)
                ->where('friend_id', $user->id)
                ->delete();

            Friendship::where('user_id', $user->id)
                ->where('friend_id', $current->id)
                ->delete();
        });

        return back()->with('success', 'Пользователь удалён из друзей.');
    }
}
