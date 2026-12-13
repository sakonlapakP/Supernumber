<?php

use Database\Seeders\NinthDayNinthMonth2570ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new NinthDayNinthMonth2570ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep article record intact.
    }
};
