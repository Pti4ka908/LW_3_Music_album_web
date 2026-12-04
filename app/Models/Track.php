<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Track extends Model
{
    // код 0 значит доступен, остальные коды - причины блокировки
    public const AVAILABILITY_REASONS = [
        0 => 'Доступен',
        1 => 'Удалён по требованию правообладателя',
        2 => 'Недоступен в вашем регионе',
        3 => 'Истёк срок лицензии на распространение',
        4 => 'Удалён исполнителем или лейблом',
        5 => 'Временно недоступен по техническим причинам',
        6 => 'Не распространяется на данной платформе',
        7 => 'Заменён новой версией записи',
        8 => 'Исключён из альбома',
        9 => 'Ожидает повторной публикации',
    ];

    // поля, которые можно заполнять
    protected $fillable = [
        'album_id',
        'track_number',
        'title',
        'duration_seconds',
        'explicit',
        'availability_code',
    ];

    protected function casts(): array
    {
        return [
            'album_id' => 'integer',
            'track_number' => 'integer',
            'duration_seconds' => 'integer',
            'explicit' => 'boolean',
            'availability_code' => 'integer',
        ];
    }

    // трек принадлежит альбому
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    // проверяем, доступен ли трек
    public function isAvailable(): bool
    {
        return $this->availability_code === 0;
    }

    // текст причины блокировки
    public function availabilityReason(): string
    {
        return self::AVAILABILITY_REASONS[$this->availability_code]
            ?? 'Неизвестная причина';
    }

    // длительность в формате минуты:секунды
    public function formattedDuration(): string
    {
        $minutes = intdiv($this->duration_seconds, 60);
        $seconds = $this->duration_seconds % 60;

        return $minutes . ':' . str_pad((string) $seconds, 2, '0', STR_PAD_LEFT);
    }
}
