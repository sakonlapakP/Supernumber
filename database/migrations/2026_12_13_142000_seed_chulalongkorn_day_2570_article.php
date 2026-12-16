<?php

use Database\Seeders\ChulalongkornDay2570ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new ChulalongkornDay2570ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial article record intact.
    }
};
