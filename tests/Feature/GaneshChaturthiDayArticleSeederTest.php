<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\PhoneNumber;
use Database\Seeders\ArticlePlanSeeder;
use Database\Seeders\GaneshChaturthiDayArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GaneshChaturthiDayArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_article_with_minimal_covers_and_moves_2027_plan_to_actual_date(): void
    {
        // Simulate pre-migration state where the 2027 template plan is still on 2027-08-15
        ArticlePlan::query()->whereYear('publish_date', 2027)->where('topic', 'like', '%คเณศ%')->delete();
        Article::query()->where('slug', GaneshChaturthiDayArticleSeeder::SLUG)->delete();

        (new ArticlePlanSeeder())->run();

        $beforePlan = ArticlePlan::query()
            ->whereYear('publish_date', 2027)
            ->where('topic', 'like', '%คเณศ%')
            ->firstOrFail();
        $this->assertSame('2027-08-15', $beforePlan->publish_date->format('Y-m-d'));

        (new GaneshChaturthiDayArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', GaneshChaturthiDayArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame('ganesh-chaturthi-day', $article->slug);
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertTrue($article->is_auto_post);
        $this->assertSame('2027-09-04 09:09:00', $article->published_at?->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'));

        $this->assertStringContainsString('วันคเณศจตุรถี', $article->title);
        $this->assertStringContainsString('โอม ศรี คเณศายะ นะมะฮา', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));

        $this->assertSame(GaneshChaturthiDayArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(GaneshChaturthiDayArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(GaneshChaturthiDayArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $this->assertFileExists(storage_path('app/public/' . GaneshChaturthiDayArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . GaneshChaturthiDayArticleSeeder::COVER_LANDSCAPE_PATH));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);
        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);

        // Social messages populated
        $this->assertNotEmpty($article->fb_post_message);
        $this->assertNotEmpty($article->line_broadcast_message);
        $this->assertNotEmpty($article->ig_post_message);

        // 2027 plan moved from 2027-08-15 to actual Hindu-calendar date 2027-09-04 and linked
        $afterPlan = ArticlePlan::query()->where('article_id', $article->id)->firstOrFail();
        $this->assertSame('2027-09-04', $afterPlan->publish_date->format('Y-m-d'));
        $this->assertSame('09:09', $afterPlan->publish_time);
        $this->assertSame(ArticlePlan::STATUS_DONE, $afterPlan->status);
        $this->assertSame(1, ArticlePlan::query()->whereYear('publish_date', 2027)->where('topic', 'like', '%คเณศ%')->count());

        // Re-running seeder is strictly idempotent
        $articleCountBefore = Article::query()->count();
        $planCountBefore = ArticlePlan::query()->count();
        (new GaneshChaturthiDayArticleSeeder())->run();
        $this->assertSame($articleCountBefore, Article::query()->count());
        $this->assertSame($planCountBefore, ArticlePlan::query()->count());
    }

    public function test_ganesh_chaturthi_article_renders_public_page_when_published(): void
    {
        (new GaneshChaturthiDayArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', GaneshChaturthiDayArticleSeeder::SLUG)
            ->firstOrFail();

        $article->update([
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        PhoneNumber::create([
            'phone_number' => '0645954515',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('วันคเณศจตุรถี');
        $response->assertSee('0645954515');
    }
}
