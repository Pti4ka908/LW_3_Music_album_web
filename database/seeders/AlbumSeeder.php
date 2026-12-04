<?php

namespace Database\Seeders;

use App\Models\Album;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AlbumSeeder extends Seeder
{
    // заполняем базу примерами для проверки
    public function run(): void
    {
        if (Album::withTrashed()->exists()) {
            return;
        }

        foreach ($this->albums() as $data) {
            $imagePath = $this->makeCover($data['cover_seed']);

            $album = Album::create([
                'type' => $data['type'],
                'title' => $data['title'],
                'artist' => $data['artist'],
                'release_year' => $data['release_year'],
                'genre' => $data['genre'],
                'description' => $data['description'],
                'interesting_fact' => $data['interesting_fact'],
                'image_path' => $imagePath,
                'image_hash' => hash('sha256', Storage::disk('public')->get($imagePath)),
            ]);

            foreach ($data['tracks'] as $track) {
                $album->tracks()->create($track);
            }
        }
    }

    // примеры альбомов
    private function albums(): array
    {
        return [
            [
                'type' => 'LP Альбом',
                'title' => 'См.рис.2',
                'artist' => 'Дайте танк (!)',
                'release_year' => 2018,
                'genre' => 'Инди-рок',
                'description' => 'Инди-рок альбом группы «Дайте танк (!)» с ироничными текстами и живым звучанием.',
                'interesting_fact' => 'Название альбома отсылает к подписям в школьных учебниках.',
                'cover_seed' => 'daitetank',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Три четверти', 'duration_seconds' => 212, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Джин', 'duration_seconds' => 182, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Чудо', 'duration_seconds' => 147, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 4, 'title' => 'Живые', 'duration_seconds' => 195, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 5, 'title' => 'Шум', 'duration_seconds' => 188, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 6, 'title' => 'Монополия', 'duration_seconds' => 225, 'explicit' => false, 'availability_code' => 1],
                    ['track_number' => 7, 'title' => 'Вставить', 'duration_seconds' => 254, 'explicit' => true, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'Сингл',
                'title' => 'QWERTY (Live in Tokyo, 2006)',
                'artist' => 'Linkin Park',
                'release_year' => 2024,
                'genre' => 'Альтернативный рок',
                'description' => 'Концертный сингл с записью выступления в Токио.',
                'interesting_fact' => 'Запись долгое время существовала только в фанатских бутлегах.',
                'cover_seed' => 'qwerty',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'QWERTY (Live)', 'duration_seconds' => 234, 'explicit' => true, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'QWERTY (Instrumental)', 'duration_seconds' => 201, 'explicit' => false, 'availability_code' => 2],
                    ['track_number' => 3, 'title' => 'QWERTY', 'duration_seconds' => 201, 'explicit' => true, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'LP Альбом',
                'title' => 'Roots',
                'artist' => 'Caroline Breitler',
                'release_year' => 2026,
                'genre' => 'Хард-рок',
                'description' => 'Полноформатный альбом с тяжёлыми гитарами и мелодичными припевами.',
                'interesting_fact' => null,
                'cover_seed' => 'roots',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Sentinel', 'duration_seconds' => 236, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Genghis Khan', 'duration_seconds' => 242, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'A Million Miles', 'duration_seconds' => 192, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 4, 'title' => 'If Nobody Loves You', 'duration_seconds' => 278, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 5, 'title' => 'Calling', 'duration_seconds' => 256, 'explicit' => false, 'availability_code' => 4],
                ],
            ],
            [
                'type' => 'EP альбом',
                'title' => 'Ответь!',
                'artist' => "Канцлер Ги, Bregan D'Ert",
                'release_year' => 2026,
                'genre' => 'Фолк',
                'description' => 'Мини-альбом с фолковыми мотивами и театральной подачей.',
                'interesting_fact' => 'Партии записывались в домашней студии почти без постобработки.',
                'cover_seed' => 'otvet',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'papa Legba', 'duration_seconds' => 258, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Ответь!', 'duration_seconds' => 202, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Assassino Piangente', 'duration_seconds' => 193, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'Сингл',
                'title' => 'Came On Me',
                'artist' => 'Carvillian Whitemage',
                'release_year' => 2026,
                'genre' => 'Поп-рок',
                'description' => 'Сингл с плотным гитарным звуком и запоминающимся припевом.',
                'interesting_fact' => 'Обложка была нарисована за один вечер обычной шариковой ручкой.',
                'cover_seed' => 'cameonme',
                'tracks' => [
                    ['track_number' => 1, 'title' => "Let's Stay Friends", 'duration_seconds' => 354, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Crash on Me', 'duration_seconds' => 305, 'explicit' => true, 'availability_code' => 3],
                    ['track_number' => 3, 'title' => "Let's Stay Friends 2", 'duration_seconds' => 310, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
        ];
    }

    // рисуем простую обложку без внешних картинок
    private function makeCover(string $seed): string
    {
        $path = 'albums/seed-' . $seed . '.jpg';

        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        $image = imagecreatetruecolor(600, 600);
        $palette = [
            'daitetank' => [40, 70, 120],
            'qwerty' => [120, 40, 40],
            'roots' => [35, 90, 60],
            'otvet' => [95, 55, 120],
            'cameonme' => [110, 80, 30],
        ];

        [$baseR, $baseG, $baseB] = $palette[$seed] ?? [60, 60, 60];

        // плавный градиент
        for ($y = 0; $y < 600; $y++) {
            $ratio = $y / 600;
            $color = imagecolorallocate(
                $image,
                (int) ($baseR + 60 * $ratio),
                (int) ($baseG + 60 * $ratio),
                (int) ($baseB + 60 * $ratio)
            );
            imageline($image, 0, $y, 600, $y, $color);
        }

        // пластинка
        $accent = imagecolorallocate($image, 255, 204, 0);
        $dark = imagecolorallocate($image, 20, 20, 20);
        imagefilledellipse($image, 300, 300, 360, 360, $accent);
        imagefilledellipse($image, 300, 300, 280, 280, $dark);
        imagefilledellipse($image, 300, 300, 60, 60, $accent);

        ob_start();
        imagejpeg($image, null, 90);
        $contents = ob_get_clean();

        imagedestroy($image);

        Storage::disk('public')->put($path, $contents);

        return $path;
    }
}
