<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\PhoneNumber;
use Database\Seeders\ArticlePlanSeeder;
use Database\Seeders\LuckyNumber324423ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LuckyNumber324423ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_324_423_article_with_minimal_covers_and_links_2027_plan(): void
    {
        ArticlePlan::query()->whereDate('publish_date', LuckyNumber324423ArticleSeeder::PUBLISH_DATE)->delete();
        Article::query()->where('slug', LuckyNumber324423ArticleSeeder::SLUG)->delete();

        (new ArticlePlanSeeder())->run();
        (new LuckyNumber324423ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', LuckyNumber324423ArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame('lucky-number-324-423-love-attraction', $article->slug);
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertTrue($article->is_auto_post);
        $this->assertSame('2027-07-08 09:09:00', $article->published_at?->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'));

        $this->assertStringContainsString('324 / 423', $article->title);
        $this->assertStringContainsString('แห่งความรัก', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));

        $this->assertSame(LuckyNumber324423ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(LuckyNumber324423ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(LuckyNumber324423ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $this->assertFileExists(storage_path('app/public/' . LuckyNumber324423ArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . LuckyNumber324423ArticleSeeder::COVER_LANDSCAPE_PATH));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);

        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);

        $plan = ArticlePlan::query()->where('article_id', $article->id)->firstOrFail();
        $this->assertSame('2027-07-08', $plan->publish_date->format('Y-m-d'));
        $this->assertSame('09:09', $plan->publish_time);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);

        // Strictly idempotent
        $articleCountBefore = Article::query()->count();
        $planCountBefore = ArticlePlan::query()->count();
        (new LuckyNumber324423ArticleSeeder())->run();
        $this->assertSame($articleCountBefore, Article::query()->count());
        $this->assertSame($planCountBefore, ArticlePlan::query()->count());
    }

    public function test_324_423_article_renders_public_page_with_matching_numbers(): void
    {
        (new LuckyNumber324423ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', LuckyNumber324423ArticleSeeder::SLUG)
            ->firstOrFail();

        $article->update([
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        PhoneNumber::create([
            'phone_number' => '0643245642',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 4590,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('324 / 423');
        $response->assertSee('0643245642');
    }
}
