<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('albums', function (Blueprint $table) {
            $table->id();

            // основные данные альбома
            $table->string('type', 50);
            $table->string('title', 150);
            $table->string('artist', 200);
            $table->unsignedSmallInteger('release_year');
            $table->string('genre', 50)->nullable();

            // обложка хранится в storage
            $table->string('image_path')->nullable();
            $table->char('image_hash', 64)->nullable();

            // описание и необязательный факт
            $table->string('description', 500)->nullable();
            $table->string('interesting_fact', 1000)->nullable();

            $table->timestamps();
            $table->softDeletes();

            // ускоряем сортировку и поиск
            $table->index('release_year');
            $table->index(['artist', 'title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('albums');
    }
};
