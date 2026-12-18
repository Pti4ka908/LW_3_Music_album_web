<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // поля, которые можно заполнять из форм
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
    ];

    // скрываем чувствительные поля при сериализации
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // преобразование типов полей
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    // альбомы, созданные пользователем
    public function albums(): HasMany
    {
        return $this->hasMany(Album::class);
    }

    // комментарии пользователя
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    // друзья пользователя (связь многие-ко-многим)
    public function friends(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'friendships', 'user_id', 'friend_id')
            ->withTimestamps();
    }

    // проверка, является ли пользователь администратором
    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    // проверка дружбы с другим пользователем
    public function isFriendsWith(?User $user): bool
    {
        if ($user === null || $user->id === $this->id) {
            return false;
        }

        return $this->friends()->whereKey($user->id)->exists();
    }
}
