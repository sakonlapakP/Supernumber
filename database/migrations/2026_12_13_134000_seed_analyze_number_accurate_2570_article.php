<?php

use Database\Seeders\AnalyzeNumberAccurate2570ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new AnalyzeNumberAccurate2570ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial draft article intact.
    }
};
