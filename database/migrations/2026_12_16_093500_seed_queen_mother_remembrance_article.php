<?php

use Database\Seeders\QueenMotherRemembranceArticleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(QueenMotherRemembranceArticleSeeder::class)->run();
    }

    public function down(): void
    {
        // Keep seeded article intact on rollback.
    }
};
