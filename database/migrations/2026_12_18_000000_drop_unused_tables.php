<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // удаляем таблицы стандартной заготовки Laravel, которые приложению не нужны
    public function up(): void
    {
        $tables = [
            'sessions',
            'password_reset_tokens',
            'users',
            'cache_locks',
            'cache',
            'job_batches',
            'jobs',
            'failed_jobs',
        ];

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // эти таблицы не используются, восстанавливать их не нужно
    }
};
