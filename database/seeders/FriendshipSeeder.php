<?php

namespace Database\Seeders;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FriendshipSeeder extends Seeder
{
    // добавляем несколько взаимных дружеских связей для демонстрации
    public function run(): void
    {
        $friendships = [
            ['anna', 'boris'],
            ['anna', 'darya'],
            ['boris', 'viktor'],
            ['darya', 'egor'],
        ];

        foreach ($friendships as [$username, $friendUsername]) {
            $user = User::where('username', $username)->first();
            $friend = User::where('username', $friendUsername)->first();

            if (!$user || !$friend) {
                continue;
            }

            DB::transaction(function () use ($user, $friend): void {
                Friendship::firstOrCreate([
                    'user_id' => $user->id,
                    'friend_id' => $friend->id,
                ]);
            });
        }
    }
}
