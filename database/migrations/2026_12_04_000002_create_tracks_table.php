<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();

            // связь с альбомом
            $table->foreignId('album_id')
                ->constrained('albums')
                ->cascadeOnDelete();

            // номер трека внутри альбома
            $table->unsignedSmallInteger('track_number');

            // данные трека
            $table->string('title', 200);
            $table->unsignedSmallInteger('duration_seconds');
            $table->boolean('explicit')->default(false);

            // 0 - доступен, 1-9 - код причины блокировки
            $table->unsignedTinyInteger('availability_code')->default(0);

            $table->timestamps();

            // номер трека не повторяется внутри одного альбома
            $table->unique(['album_id', 'track_number']);
            $table->index('availability_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracks');
    }
};
