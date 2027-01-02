<?php

use Database\Seeders\GoodNumberPairsBestLuckyNumbersArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new GoodNumberPairsBestLuckyNumbersArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record.
    }
};
