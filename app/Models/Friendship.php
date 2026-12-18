<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Friendship extends Model
{
    // поля связи дружбы
    protected $fillable = [
        'user_id',
        'friend_id',
    ];

    // пользователь, который добавил в друзья
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // пользователь, которого добавили в друзья
    public function friend(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }

    // событие обоюдной дружбы: сразу создаём обратную связь
    protected static function booted(): void
    {
        static::created(function (Friendship $friendship) {
            if ($friendship->user_id === $friendship->friend_id) {
                return;
            }

            static::firstOrCreate([
                'user_id' => $friendship->friend_id,
                'friend_id' => $friendship->user_id,
            ]);
        });
    }
}
