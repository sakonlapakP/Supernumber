<?php

use Database\Seeders\BadNumber2772ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new BadNumber2772ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep editorial draft article and plan link intact.
    }
};
