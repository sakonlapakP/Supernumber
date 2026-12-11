<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\ChildrensDay2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChildrensDay2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_updates_childrens_day_2570_article_with_seo_and_covers(): void
    {
        Storage::fake('public');

        Article::query()->updateOrCreate(
            ['slug' => ChildrensDay2570ArticleSeeder::SLUG],
            [
                'title' => 'วันเด็กแห่งชาติ 2570 เดิม',
                'excerpt' => 'old excerpt',
                'content' => '<p>old content</p>',
                'is_published' => false,
                'is_auto_post' => true,
            ]
        );

        (new ChildrensDay2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', ChildrensDay2570ArticleSeeder::SLUG)->first();

        $this->assertNotNull($article);
        $this->assertStringContainsString('สุขสันต์วันเด็ก', $article->title);
        $this->assertStringContainsString('14 / 41', $article->content);
        $this->assertStringContainsString('15 / 51', $article->content);
        $this->assertStringContainsString('16 / 61', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertStringContainsString('FAQ', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));
        $this->assertStringNotContainsString('0644914415', $article->content);
        $this->assertStringNotContainsString('999 บาท', $article->content);
        $this->assertSame(ChildrensDay2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(ChildrensDay2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertNotEmpty($article->meta_description);
        $this->assertNotEmpty($article->keywords);
        $this->assertNotEmpty($article->lsi_keywords);

        Storage::disk('public')->assertExists(ChildrensDay2570ArticleSeeder::COVER_SQUARE_PATH);
        Storage::disk('public')->assertExists(ChildrensDay2570ArticleSeeder::COVER_LANDSCAPE_PATH);

        $plan = ArticlePlan::query()->whereDate('publish_date', ChildrensDay2570ArticleSeeder::PUBLISH_DATE)->first();
        $this->assertNotNull($plan);
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }
}
