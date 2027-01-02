<?php

use Database\Seeders\LuckyNumberNeverStuckInLifeArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new LuckyNumberNeverStuckInLifeArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record.
    }
};
