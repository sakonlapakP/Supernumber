<?php

use Database\Seeders\LuckyNumber324423ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new LuckyNumber324423ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial draft article and plan link intact.
    }
};
