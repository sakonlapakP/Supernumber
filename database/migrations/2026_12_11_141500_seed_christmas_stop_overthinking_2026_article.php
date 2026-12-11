<?php

use Database\Seeders\ChristmasStopOverthinking2026ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new ChristmasStopOverthinking2026ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: keep article record intact.
    }
};
