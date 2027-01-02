<?php

use Database\Seeders\MakhaBuchaDayArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new MakhaBuchaDayArticleSeeder())->run();
    }

    public function down(): void
    {
        // Non-destructive rollback: preserve editorial article record and plan link.
    }
};
