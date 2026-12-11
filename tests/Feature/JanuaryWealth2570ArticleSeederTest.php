<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\JanuaryWealth2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JanuaryWealth2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_january_wealth_evergreen_article_with_seo_and_covers(): void
    {
        Storage::fake('public');

        (new JanuaryWealth2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', JanuaryWealth2570ArticleSeeder::SLUG)->first();

        $this->assertNotNull($article);
        $this->assertStringContainsString('มกรา พารวย', $article->title);
        $this->assertStringContainsString('28 / 82', $article->content);
        $this->assertStringContainsString('56 / 65', $article->content);
        $this->assertStringContainsString('78 / 87', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertStringContainsString('FAQ', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));
        $this->assertSame(JanuaryWealth2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(JanuaryWealth2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertNotEmpty($article->meta_description);
        $this->assertNotEmpty($article->keywords);
        $this->assertNotEmpty($article->lsi_keywords);

        Storage::disk('public')->assertExists(JanuaryWealth2570ArticleSeeder::COVER_SQUARE_PATH);
        Storage::disk('public')->assertExists(JanuaryWealth2570ArticleSeeder::COVER_LANDSCAPE_PATH);

        $plan = ArticlePlan::query()->whereDate('publish_date', JanuaryWealth2570ArticleSeeder::PUBLISH_DATE)->first();
        $this->assertNotNull($plan);
        $this->assertSame('Evergreen', $plan->type);
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }
}
