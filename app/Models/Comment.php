<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use SoftDeletes;

    // поля, которые можно заполнять
    protected $fillable = [
        'user_id',
        'body',
    ];

    // комментарий принадлежит альбому
    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    // комментарий оставлен пользователем
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // убираем лишние пробелы в тексте комментария
    public function setBodyAttribute($value): void
    {
        $this->attributes['body'] = trim((string) $value);
    }
}
