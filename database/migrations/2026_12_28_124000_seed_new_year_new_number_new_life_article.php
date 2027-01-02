<?php

use Database\Seeders\NewYearNewNumberNewLifeArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new NewYearNewNumberNewLifeArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial draft article and plan link intact.
    }
};
