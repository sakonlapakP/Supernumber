<?php

use App\Models\Article;
use Database\Seeders\KhuSomphonArticleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $seeder = new KhuSomphonArticleSeeder();
        $seeder->run();

        if (! Schema::hasTable('articles')) {
            return;
        }

        Article::query()
            ->where('slug', KhuSomphonArticleSeeder::SLUG)
            ->update([
                'is_published' => true,
                'published_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Keep published article intact on rollback.
    }
};
