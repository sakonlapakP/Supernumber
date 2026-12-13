<?php

use Database\Seeders\KhuSomphonArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new KhuSomphonArticleSeeder())->run();
    }

    public function down(): void
    {
        // Keep seeded editorial content intact on rollback.
    }
};
