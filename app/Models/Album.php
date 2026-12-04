<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Album extends Model
{
    use SoftDeletes;

    // допустимые типы релиза
    public const TYPES = [
        'LP Альбом',
        'EP альбом',
        'Сингл',
        'Сборник',
        'Саундтрек',
        'Концертный альбом',
        'Ремикс-альбом',
        'Демо-альбом',
    ];

    // краткая справка по каждому типу
    public const TYPE_DESCRIPTIONS = [
        'LP Альбом' => 'Полноформатный альбом, обычно от 8 треков и больше',
        'EP альбом' => 'Мини-альбом: больше сингла, но меньше полноценного LP',
        'Сингл' => 'Небольшой релиз из одной или нескольких песен',
        'Сборник' => 'Подборка треков разных лет или исполнителей',
        'Саундтрек' => 'Музыка к фильму, сериалу или компьютерной игре',
        'Концертный альбом' => 'Запись живого выступления',
        'Ремикс-альбом' => 'Альбом с переработанными версиями треков',
        'Демо-альбом' => 'Черновые записи до официального релиза',
    ];

    // основные музыкальные жанры
    public const GENRES = [
        'Рок',
        'Альтернативный рок',
        'Инди-рок',
        'Поп',
        'Поп-рок',
        'Хип-хоп',
        'Рэп',
        'Метал',
        'Хард-рок',
        'Панк',
        'Электронная музыка',
        'Техно',
        'Хаус',
        'Транс',
        'Джаз',
        'Блюз',
        'Соул',
        'R&B',
        'Классическая музыка',
        'Фолк',
        'Кантри',
        'Регги',
        'Саундтрек',
    ];

    // поля, которые можно заполнять из формы
    protected $fillable = [
        'type',
        'title',
        'artist',
        'release_year',
        'genre',
        'description',
        'interesting_fact',
        'image_path',
        'image_hash',
    ];

    protected function casts(): array
    {
        return [
            'release_year' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    // убираем лишние пробелы в названии
    public function setTitleAttribute($value): void
    {
        $this->attributes['title'] = trim((string) $value);
    }

    // убираем лишние пробелы в имени исполнителя
    public function setArtistAttribute($value): void
    {
        $this->attributes['artist'] = trim((string) $value);
    }

    // пустое описание храним как null
    public function setDescriptionAttribute($value): void
    {
        $value = trim((string) $value);
        $this->attributes['description'] = $value === '' ? null : $value;
    }

    // пустой факт храним как null
    public function setInterestingFactAttribute($value): void
    {
        $value = trim((string) $value);
        $this->attributes['interesting_fact'] = $value === '' ? null : $value;
    }

    // пустой жанр храним как null
    public function setGenreAttribute($value): void
    {
        $value = trim((string) $value);
        $this->attributes['genre'] = $value === '' ? null : $value;
    }

    // год приводим к числу
    public function setReleaseYearAttribute($value): void
    {
        $this->attributes['release_year'] = (int) $value;
    }

    // у альбома много треков
    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class)->orderBy('track_number');
    }

    // справка по типу релиза
    public static function typeDescription(?string $type): string
    {
        return self::TYPE_DESCRIPTIONS[$type] ?? 'Описание типа релиза пока не добавлено';
    }
}
