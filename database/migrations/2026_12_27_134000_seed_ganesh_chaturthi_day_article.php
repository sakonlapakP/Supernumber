<?php

use Database\Seeders\GaneshChaturthiDayArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new GaneshChaturthiDayArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial draft article and updated plan date intact.
    }
};
