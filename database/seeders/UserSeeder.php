<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // создаём демонстрационных пользователей и администратора
    public function run(): void
    {
        $users = [
            [
                'name' => 'Администратор',
                'username' => 'admin',
                'email' => 'admin@example.com',
                'password' => 'password',
                'is_admin' => true,
            ],
            [
                'name' => 'Анна Смирнова',
                'username' => 'anna',
                'email' => 'anna@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'Борис Иванов',
                'username' => 'boris',
                'email' => 'boris@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'Виктор Петров',
                'username' => 'viktor',
                'email' => 'viktor@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'Дарья Козлова',
                'username' => 'darya',
                'email' => 'darya@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'Егор Волков',
                'username' => 'egor',
                'email' => 'egor@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
            [
                'name' => 'Жанна Орлова',
                'username' => 'zhanna',
                'email' => 'zhanna@example.com',
                'password' => 'password',
                'is_admin' => false,
            ],
        ];

        foreach ($users as $data) {
            // пароль хешируется cast-ом 'hashed' в модели User
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'password' => $data['password'],
                ]
            );

            $user->is_admin = $data['is_admin'];
            $user->save();
        }
    }
}
