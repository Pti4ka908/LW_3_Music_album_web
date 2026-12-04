# Музыкальные альбомы

Лабораторная работа №3 по дисциплине ОТРПО. Приложение на Laravel 12 для хранения музыкальных альбомов и треков.

## Что реализовано

- CRUD для альбомов: список, создание, просмотр, редактирование и мягкое удаление
- Корзина: восстановление удалённых альбомов и окончательное удаление
- Быстрое восстановление из корзины при попытке создать дубликат
- SQLite и миграции для таблиц `albums` и `tracks`
- Eloquent-модели с мутаторами и связью «альбом — треки»
- Загрузка обложек в `storage/app/public`, уменьшение больших изображений до 1200 пикселей
- Проверка полного дубликата альбома, включая удалённые
- Серверная и клиентская валидация формы
- Выпадающие списки типов релиза, жанров и причин блокировки треков
- Отметка Explicit (E), блокировка треков с кодом причины и подсказками
- Необязательный интересный факт об альбоме

## Запуск

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Приложение будет доступно по адресу `http://localhost:8000`.

## Сборка фронтенда

Используется Laravel Mix. Исходники лежат в `resources/scss` и `resources/js`, результат собирается в `public/css` и `public/js`.

```bash
npm run dev
npm run watch
npm run build
```

## Проверка

```bash
php artisan migrate:fresh --seed
php artisan route:list
php artisan tinker
```

В tinker можно создать альбом вручную:

```php
$album = App\Models\Album::create([
    'type' => 'LP Альбом',
    'title' => 'Тестовый альбом',
    'artist' => 'Тестовый исполнитель',
    'release_year' => 2024,
    'genre' => 'Рок',
    'description' => 'Описание для проверки',
]);

$album->tracks()->create([
    'track_number' => 1,
    'title' => 'Первый трек',
    'duration_seconds' => 180,
    'explicit' => false,
    'availability_code' => 0,
]);
```
