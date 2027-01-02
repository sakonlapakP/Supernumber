<?php

use Database\Seeders\EnhanceLuckyNumberPowerByYourselfArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new EnhanceLuckyNumberPowerByYourselfArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record.
    }
};
