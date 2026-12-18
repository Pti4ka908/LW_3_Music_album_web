<?php

namespace Database\Seeders;

use App\Models\Album;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    // добавляем примеры комментариев от пользователей с разными связями
    public function run(): void
    {
        $albums = Album::orderBy('id')->take(12)->get();
        $comments = [
            ['admin', 0, 'Красивая подборка, особенно понравилась обложка'],
            ['anna', 1, 'Этот релиз часто слушаю по дороге домой'],
            ['boris', 2, 'Отличная запись, гитары звучат очень чисто'],
            ['darya', 3, 'Добавила себе в любимые, спасибо за альбом'],
            ['egor', 4, 'Интересный альбом, раньше его не слышал'],
            ['viktor', 5, 'Мне понравилась спокойная атмосфера этой записи'],
            ['admin', 6, 'Хороший выбор треков для сборника'],
            ['egor', 7, 'Послушал вечером, теперь переслушиваю снова'],
            ['zhanna', 8, 'Раньше не знала эту группу, альбом понравился'],
        ];

        foreach ($comments as [$username, $albumIndex, $body]) {
            $user = User::where('username', $username)->first();
            $album = $albums->get($albumIndex);

            if (!$user || !$album) {
                continue;
            }

            Comment::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'album_id' => $album->id,
                    'body' => $body,
                ]
            );
        }
    }
}
