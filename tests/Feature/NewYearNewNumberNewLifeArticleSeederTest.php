<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\PhoneNumber;
use Database\Seeders\ArticlePlanSeeder;
use Database\Seeders\NewYearNewNumberNewLifeArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewYearNewNumberNewLifeArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_new_year_new_number_article_and_links_dec_31_plan_idempotently(): void
    {
        ArticlePlan::query()->whereDate('publish_date', NewYearNewNumberNewLifeArticleSeeder::PUBLISH_DATE)->delete();
        Article::query()->where('slug', NewYearNewNumberNewLifeArticleSeeder::SLUG)->delete();

        (new ArticlePlanSeeder())->run();
        (new NewYearNewNumberNewLifeArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', NewYearNewNumberNewLifeArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame('new-year-new-number-new-life', $article->slug);
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertTrue($article->is_auto_post);
        $this->assertSame('2026-12-31 09:09:00', $article->published_at?->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'));

        $this->assertStringContainsString('ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่', $article->title);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertGreaterThanOrEqual(3000, mb_strlen(strip_tags($article->content)));

        $this->assertSame(NewYearNewNumberNewLifeArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(NewYearNewNumberNewLifeArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(NewYearNewNumberNewLifeArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $this->assertFileExists(storage_path('app/public/' . NewYearNewNumberNewLifeArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . NewYearNewNumberNewLifeArticleSeeder::COVER_LANDSCAPE_PATH));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);

        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);

        $plan = ArticlePlan::query()->where('article_id', $article->id)->firstOrFail();
        $this->assertSame('2026-12-31', $plan->publish_date->format('Y-m-d'));
        $this->assertSame('09:09', $plan->publish_time);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);

        // Strictly idempotent
        $articleCountBefore = Article::query()->count();
        $planCountBefore = ArticlePlan::query()->count();
        (new NewYearNewNumberNewLifeArticleSeeder())->run();
        $this->assertSame($articleCountBefore, Article::query()->count());
        $this->assertSame($planCountBefore, ArticlePlan::query()->count());
    }

    public function test_new_year_new_number_article_renders_public_page_when_published(): void
    {
        (new NewYearNewNumberNewLifeArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', NewYearNewNumberNewLifeArticleSeeder::SLUG)
            ->firstOrFail();

        $article->update([
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        PhoneNumber::create([
            'phone_number' => '0645955645',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 4990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่');
        $response->assertSee('0645955645');
    }
}
