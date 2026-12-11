<?php

use App\Models\ArticlePlan;
use Database\Seeders\NewYear2570ArticleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || ! Schema::hasTable('articles') || ! Schema::hasTable('article_plans')) {
            return;
        }

        (new NewYear2570ArticleSeeder())->run();
    }

    public function down(): void
    {
        if (app()->runningUnitTests() || ! Schema::hasTable('articles')) {
            return;
        }

        $article = DB::table('articles')
            ->where('slug', NewYear2570ArticleSeeder::SLUG)
            ->first();

        if (! $article) {
            return;
        }

        if (Schema::hasTable('article_plans')) {
            DB::table('article_plans')
                ->where('article_id', $article->id)
                ->update([
                    'article_id' => null,
                    'status' => ArticlePlan::STATUS_TODO,
                ]);
        }

        DB::table('articles')->where('id', $article->id)->delete();
    }
};
