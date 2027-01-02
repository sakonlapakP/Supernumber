<?php

use Database\Seeders\SongkranWashAwayBadNumbersArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new SongkranWashAwayBadNumbersArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record.
    }
};
