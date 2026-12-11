<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\ChristmasStopOverthinking2026ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChristmasStopOverthinking2026ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_christmas_2026_article_and_plan(): void
    {
        $this->seed(ChristmasStopOverthinking2026ArticleSeeder::class);

        $article = Article::query()
            ->where('slug', ChristmasStopOverthinking2026ArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame('สุขสันต์วันคริสต์มาส กับเบอร์ดี เลิกคิดมาก', $article->title);
        $this->assertSame(ChristmasStopOverthinking2026ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(ChristmasStopOverthinking2026ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(ChristmasStopOverthinking2026ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $plan = ArticlePlan::query()
            ->whereDate('publish_date', ChristmasStopOverthinking2026ArticleSeeder::PUBLISH_DATE)
            ->first();

        $this->assertNotNull($plan);
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }
}
