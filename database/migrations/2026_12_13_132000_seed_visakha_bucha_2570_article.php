<?php

use Database\Seeders\VisakhaBucha2570ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new VisakhaBucha2570ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial article record intact.
    }
};
