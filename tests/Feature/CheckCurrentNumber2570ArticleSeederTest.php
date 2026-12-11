<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\CheckCurrentNumber2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckCurrentNumber2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_check_current_number_evergreen_article_with_seo_and_covers(): void
    {
        Storage::fake('public');

        (new CheckCurrentNumber2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', CheckCurrentNumber2570ArticleSeeder::SLUG)->first();

        $this->assertNotNull($article);
        $this->assertStringContainsString('ตรวจเช็คเบอร์ปัจจุบัน', $article->title);
        $this->assertStringContainsString('www.supernumber.co.th', $article->content);
        $this->assertStringContainsString('อ.พี่จิมมี่', $article->content);
        $this->assertStringNotContainsString('0644629326', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertStringContainsString('FAQ', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));
        $this->assertSame(CheckCurrentNumber2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(CheckCurrentNumber2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertNotEmpty($article->meta_description);
        $this->assertNotEmpty($article->keywords);
        $this->assertNotEmpty($article->lsi_keywords);

        Storage::disk('public')->assertExists(CheckCurrentNumber2570ArticleSeeder::COVER_SQUARE_PATH);
        Storage::disk('public')->assertExists(CheckCurrentNumber2570ArticleSeeder::COVER_LANDSCAPE_PATH);

        $plan = ArticlePlan::query()->whereDate('publish_date', CheckCurrentNumber2570ArticleSeeder::PUBLISH_DATE)->first();
        $this->assertNotNull($plan);
        $this->assertSame('Evergreen', $plan->type);
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }
}
