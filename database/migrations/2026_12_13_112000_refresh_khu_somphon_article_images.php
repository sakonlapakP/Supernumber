<?php

use App\Models\Article;
use Database\Seeders\KhuSomphonArticleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        (new KhuSomphonArticleSeeder())->syncImagesToPublicDisk();

        if (! Schema::hasTable('articles')) {
            return;
        }

        Article::query()
            ->where('slug', KhuSomphonArticleSeeder::SLUG)
            ->update(['updated_at' => now()]);
    }

    public function down(): void
    {
        // No rollback needed for refreshed static image assets.
    }
};
