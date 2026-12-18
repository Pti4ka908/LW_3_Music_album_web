<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // запускаем сидеры пользователей и альбомов
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AlbumSeeder::class,
            FriendshipSeeder::class,
            CommentSeeder::class,
        ]);
    }
}
