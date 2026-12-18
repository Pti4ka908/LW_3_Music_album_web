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

        // назначаем владельцев альбомов из числа демонстрационных пользователей
        $userIds = \App\Models\User::orderBy('id')->pluck('id')->all();

        if ($userIds === []) {
            $this->call(UserSeeder::class);
            $userIds = \App\Models\User::orderBy('id')->pluck('id')->all();
        }

        foreach ($this->albums() as $index => $data) {
            $imagePath = $this->makeCover($data['cover_seed']);

            $album = Album::create([
                'user_id' => $userIds[$index % count($userIds)],
                'type' => $data['type'],
                'title' => $data['title'],
                'artist' => $data['artist'],
                'release_year' => $data['release_year'],
                'genre' => $data['genre'],
                'description' => $data['description'],
                'interesting_fact' => $data['interesting_fact'],
                'image_path' => $imagePath,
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
            [
                'type' => 'LP Альбом',
                'title' => 'Ночной эфир',
                'artist' => 'Северный ветер',
                'release_year' => 2021,
                'genre' => 'Инди-рок',
                'description' => 'Ночной инди-рок альбом с мягкими гитарами и атмосферой позднего радиоэфира.',
                'interesting_fact' => 'Запись проходила ночью в студии на окраине города почти без дублей.',
                'cover_seed' => 'night_air',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Первый эфир', 'duration_seconds' => 214, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Тихий город', 'duration_seconds' => 198, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Северный ветер', 'duration_seconds' => 232, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 4, 'title' => 'Огни', 'duration_seconds' => 187, 'explicit' => false, 'availability_code' => 2],
                    ['track_number' => 5, 'title' => 'До рассвета', 'duration_seconds' => 251, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'EP альбом',
                'title' => 'Акустика',
                'artist' => 'Мария Лебедева',
                'release_year' => 2023,
                'genre' => 'Фолк',
                'description' => 'Небольшой акустический релиз с голосом, гитарой и минимальными аранжировками.',
                'interesting_fact' => 'Все партии записаны за один день в загородном доме.',
                'cover_seed' => 'acoustic',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Тихий вечер', 'duration_seconds' => 203, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Голос', 'duration_seconds' => 176, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'В путь', 'duration_seconds' => 229, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'LP Альбом',
                'title' => 'Городские огни',
                'artist' => 'Полночный экспресс',
                'release_year' => 2020,
                'genre' => 'Поп-рок',
                'description' => 'Яркий поп-рок альбом о ночных поездках и больших городах.',
                'interesting_fact' => 'Название группы придумали прямо во время первой репетиции.',
                'cover_seed' => 'city_lights',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Город', 'duration_seconds' => 221, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Мост', 'duration_seconds' => 194, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Небо', 'duration_seconds' => 238, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 4, 'title' => 'Домой', 'duration_seconds' => 205, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'Сингл',
                'title' => 'Летний дождь',
                'artist' => 'Дарья Козлова',
                'release_year' => 2024,
                'genre' => 'Поп',
                'description' => 'Лёгкий поп-сингл о тёплом летнем дожде и новых встречах.',
                'interesting_fact' => 'Песня была записана как подарок к выпускному вечеру.',
                'cover_seed' => 'summer_rain',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Летний дождь', 'duration_seconds' => 189, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'После дождя', 'duration_seconds' => 201, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'LP Альбом',
                'title' => 'Тишина',
                'artist' => 'Виктор Петров',
                'release_year' => 2019,
                'genre' => 'Джаз',
                'description' => 'Камерный джазовый альбом с фортепиано, контрабасом и приглушёнными барабанами.',
                'interesting_fact' => 'Обложка снята в пустом концертном зале перед рассветом.',
                'cover_seed' => 'silence',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Тишина', 'duration_seconds' => 284, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Рассвет', 'duration_seconds' => 246, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Эхо', 'duration_seconds' => 218, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 4, 'title' => 'Вечер', 'duration_seconds' => 263, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'Сборник',
                'title' => 'Лучшее',
                'artist' => 'Вместе',
                'release_year' => 2022,
                'genre' => 'Рок',
                'description' => 'Сборник лучших песен группы за десять лет совместной работы.',
                'interesting_fact' => 'В сборник вошли как студийные записи, так и редкие концертные версии.',
                'cover_seed' => 'best',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Вместе', 'duration_seconds' => 227, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Ветер', 'duration_seconds' => 209, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Дорога', 'duration_seconds' => 241, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 4, 'title' => 'Песня', 'duration_seconds' => 196, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 5, 'title' => 'Финал', 'duration_seconds' => 312, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
            [
                'type' => 'Саундтрек',
                'title' => 'Северное сияние',
                'artist' => 'Оркестр Аврора',
                'release_year' => 2025,
                'genre' => 'Саундтрек',
                'description' => 'Оркестровый саундтрек к документальному фильму о северных широтах.',
                'interesting_fact' => 'Партии струнных записывали в большом зале с естественной акустикой.',
                'cover_seed' => 'aurora',
                'tracks' => [
                    ['track_number' => 1, 'title' => 'Аврора', 'duration_seconds' => 298, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 2, 'title' => 'Полярная ночь', 'duration_seconds' => 265, 'explicit' => false, 'availability_code' => 0],
                    ['track_number' => 3, 'title' => 'Льды', 'duration_seconds' => 244, 'explicit' => false, 'availability_code' => 5],
                    ['track_number' => 4, 'title' => 'Возвращение', 'duration_seconds' => 276, 'explicit' => false, 'availability_code' => 0],
                ],
            ],
        ];
    }

    // копируем готовую обложку из папки сидера в storage
    private function makeCover(string $seed): string
    {
        $path = 'albums/seed-' . $seed . '.jpg';
        $source = database_path('seeders/covers/' . $seed . '.jpg');

        if (!is_file($source)) {
            throw new \RuntimeException('Не найдена обложка для сидера: ' . $seed);
        }

        $contents = file_get_contents($source);

        if ($contents === false) {
            throw new \RuntimeException('Не удалось прочитать обложку: ' . $seed);
        }

        Storage::disk('public')->put($path, $contents);

        return $path;
    }
}
