<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // запускаем сидер альбомов
    public function run(): void
    {
        $this->call(AlbumSeeder::class);
    }
}
