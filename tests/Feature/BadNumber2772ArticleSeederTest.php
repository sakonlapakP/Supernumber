<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\PhoneNumber;
use Database\Seeders\ArticlePlanSeeder;
use Database\Seeders\BadNumber2772ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadNumber2772ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_bad_number_27_72_article_with_minimal_covers_and_links_2027_plan(): void
    {
        ArticlePlan::query()->whereDate('publish_date', BadNumber2772ArticleSeeder::PUBLISH_DATE)->delete();
        Article::query()->where('slug', BadNumber2772ArticleSeeder::SLUG)->delete();

        (new ArticlePlanSeeder())->run();
        (new BadNumber2772ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', BadNumber2772ArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame('bad-number-27-72-money-drain', $article->slug);
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertTrue($article->is_auto_post);
        $this->assertSame('2027-06-21 09:09:00', $article->published_at?->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'));

        $this->assertStringContainsString('27 / 72', $article->title);
        $this->assertStringContainsString('คู่เลขเสีย สูบเงิน', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));

        $this->assertSame(BadNumber2772ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(BadNumber2772ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(BadNumber2772ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $this->assertFileExists(storage_path('app/public/' . BadNumber2772ArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . BadNumber2772ArticleSeeder::COVER_LANDSCAPE_PATH));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);

        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);
        foreach ($article->recommended_number_groups as $group) {
            $this->assertContains('27', $group['excluded_numbers']);
            $this->assertContains('72', $group['excluded_numbers']);
        }

        $plan = ArticlePlan::query()->where('article_id', $article->id)->firstOrFail();
        $this->assertSame('2027-06-21', $plan->publish_date->format('Y-m-d'));
        $this->assertSame('09:09', $plan->publish_time);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);

        // Strictly idempotent
        $articleCountBefore = Article::query()->count();
        $planCountBefore = ArticlePlan::query()->count();
        (new BadNumber2772ArticleSeeder())->run();
        $this->assertSame($articleCountBefore, Article::query()->count());
        $this->assertSame($planCountBefore, ArticlePlan::query()->count());
    }

    public function test_recommended_numbers_exclude_27_and_72_when_published(): void
    {
        (new BadNumber2772ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', BadNumber2772ArticleSeeder::SLUG)
            ->firstOrFail();

        $article->update([
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        // Good number with 56 65 (no 27 or 72)
        PhoneNumber::create([
            'phone_number' => '0645654624',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        // Bad number containing 27 — must NOT be shown in recommendations
        PhoneNumber::create([
            'phone_number' => '0645652799',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('คู่เลขเสีย สูบเงิน');
        $response->assertSee('0645654624');
        $response->assertDontSee('0645652799');
    }
}
