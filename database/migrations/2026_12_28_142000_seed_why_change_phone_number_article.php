<?php

use Database\Seeders\WhyChangePhoneNumberArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new WhyChangePhoneNumberArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record.
    }
};
