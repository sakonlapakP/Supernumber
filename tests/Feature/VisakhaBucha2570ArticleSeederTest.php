<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\PhoneNumber;
use Database\Seeders\VisakhaBucha2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisakhaBucha2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_visakha_bucha_2570_article_and_updates_2027_plan(): void
    {
        // Reset migration-seeded plan to simulate pre-existing approximate 2027 plan row from ArticlePlanSeeder (2027-05-31)
        ArticlePlan::query()->whereYear('publish_date', 2027)->where('topic', 'like', '%วิสาขบูชา%')->delete();

        $approximatePlan = ArticlePlan::query()->create([
            'publish_date' => '2027-05-31',
            'publish_time' => '09:00',
            'type' => 'วันสำคัญ',
            'topic' => 'วันวิสาขบูชา',
            'is_lottery' => false,
            'status' => ArticlePlan::STATUS_TODO,
        ]);

        (new VisakhaBucha2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', VisakhaBucha2570ArticleSeeder::SLUG)->first();

        $this->assertNotNull($article);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertStringContainsString('วันวิสาขบูชา', $article->title);
        $this->assertStringContainsString('ประสูติ ตรัสรู้ ปรินิพพาน', $article->title);
        $this->assertStringContainsString('อริยสัจ 4', $article->content);
        $this->assertStringContainsString('อัปปมาทธรรม', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));

        $this->assertSame(VisakhaBucha2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(VisakhaBucha2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(VisakhaBucha2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertFileExists(storage_path('app/public/' . VisakhaBucha2570ArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . VisakhaBucha2570ArticleSeeder::COVER_LANDSCAPE_PATH));
        $this->assertFileExists(storage_path('app/public/articles/2027/visakha-bucha-day-2570/raw-square.jpg'));
        $this->assertFileExists(storage_path('app/public/articles/2027/visakha-bucha-day-2570/raw-landscape.jpg'));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);
        $this->assertNotEmpty($article->keywords);
        $this->assertNotEmpty($article->lsi_keywords);
        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);

        $approximatePlan->refresh();
        $this->assertSame(VisakhaBucha2570ArticleSeeder::PUBLISH_DATE, $approximatePlan->publish_date->format('Y-m-d'));
        $this->assertSame($article->id, $approximatePlan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $approximatePlan->status);
    }

    public function test_visakha_bucha_article_renders_recommended_merit_numbers_when_published(): void
    {
        (new VisakhaBucha2570ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', VisakhaBucha2570ArticleSeeder::SLUG)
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
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('วันวิสาขบูชา');
        $response->assertSee('ประสูติ ตรัสรู้ ปรินิพพาน');
        $response->assertSee('เบอร์มงคลสายบุญ สติปัญญา และบารมีแนะนำจาก Supernumber');
        $response->assertSee('0645954515');
    }
}
