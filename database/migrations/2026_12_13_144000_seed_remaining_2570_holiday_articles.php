<?php

use Database\Seeders\HolidayArticles2570Seeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new HolidayArticles2570Seeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial article records intact.
    }
};
