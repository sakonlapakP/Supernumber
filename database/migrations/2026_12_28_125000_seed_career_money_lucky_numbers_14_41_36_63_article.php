<?php

use Database\Seeders\CareerMoneyLuckyNumbers14413663ArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new CareerMoneyLuckyNumbers14413663ArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record.
    }
};
