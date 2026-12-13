<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\NinthDayNinthMonth2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NinthDayNinthMonth2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_9_9_article_about_history_and_meaning_of_number_9(): void
    {
        (new NinthDayNinthMonth2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', NinthDayNinthMonth2570ArticleSeeder::SLUG)->first();

        $this->assertNotNull($article);
        $this->assertStringContainsString('วันที่ 9 เดือน 9', $article->title);
        $this->assertStringContainsString('ดาวเกตุ', $article->title);
        $this->assertStringContainsString('ดาวเกตุคืออะไร', $article->content);
        $this->assertStringContainsString('วิญญาณธาตุ', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertStringNotContainsString('FAQ', $article->content);
        $this->assertGreaterThanOrEqual(3000, mb_strlen(strip_tags($article->content)));
        $this->assertSame(NinthDayNinthMonth2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(NinthDayNinthMonth2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertFileExists(storage_path('app/public/' . NinthDayNinthMonth2570ArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . NinthDayNinthMonth2570ArticleSeeder::COVER_LANDSCAPE_PATH));
        $this->assertNotEmpty($article->meta_description);
        $this->assertNotEmpty($article->keywords);
        $this->assertNotEmpty($article->lsi_keywords);

        $plan = ArticlePlan::query()->whereDate('publish_date', NinthDayNinthMonth2570ArticleSeeder::PUBLISH_DATE)->first();
        $this->assertNotNull($plan);
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }
}
