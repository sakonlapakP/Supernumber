<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Database\Seeders\NewYear2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewYear2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_seeder_creates_new_year_2570_article_copies_covers_and_links_existing_plan(): void
    {
        $manager = User::factory()->create([
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $plan = ArticlePlan::query()->create([
            'publish_date' => '2027-01-01',
            'publish_time' => '09:00',
            'type' => 'หวย/สำคัญ',
            'topic' => 'วันขึ้นปีใหม่',
            'is_lottery' => true,
            'status' => ArticlePlan::STATUS_TODO,
        ]);

        (new NewYear2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', NewYear2570ArticleSeeder::SLUG)->first();
        $this->assertNotNull($article);
        $this->assertSame('สุขสันต์วันปีใหม่ 2570', $article->title);
        $this->assertFalse($article->is_published);
        $this->assertTrue($article->is_auto_post);
        $this->assertSame($manager->id, $article->author_user_id);
        $this->assertSame('2027-01-01 09:00:00', $article->published_at->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'));

        $this->assertSame(NewYear2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(NewYear2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(NewYear2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        Storage::disk('public')->assertExists(NewYear2570ArticleSeeder::COVER_LANDSCAPE_PATH);
        Storage::disk('public')->assertExists(NewYear2570ArticleSeeder::COVER_SQUARE_PATH);

        $plan->refresh();
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }

    public function test_seeder_creates_missing_plan_and_is_idempotent_preserving_live_publish_state(): void
    {
        (new NewYear2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', NewYear2570ArticleSeeder::SLUG)->firstOrFail();
        $article->update(['is_published' => true]);

        // Re-running should not duplicate records or unpublish an already live article.
        (new NewYear2570ArticleSeeder())->run();

        $this->assertSame(1, Article::query()->where('slug', NewYear2570ArticleSeeder::SLUG)->count());
        $this->assertSame(1, ArticlePlan::query()->whereDate('publish_date', '2027-01-01')->count());

        $article->refresh();
        $this->assertTrue($article->is_published);

        $plan = ArticlePlan::query()->whereDate('publish_date', '2027-01-01')->firstOrFail();
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }

    public function test_article_meets_editorial_seo_and_sanitizer_standards(): void
    {
        (new NewYear2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', NewYear2570ArticleSeeder::SLUG)->firstOrFail();

        $metaLength = mb_strlen((string) $article->meta_description, 'UTF-8');
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);

        $keywords = array_filter(array_map('trim', explode(',', (string) $article->keywords)));
        $lsiKeywords = array_filter(array_map('trim', explode(',', (string) $article->lsi_keywords)));
        $this->assertCount(5, $keywords);
        $this->assertCount(10, $lsiKeywords);

        $this->assertIsArray($article->image_guidelines);
        $this->assertNotEmpty($article->image_guidelines['landscape_prompt'] ?? null);
        $this->assertNotEmpty($article->image_guidelines['square_prompt'] ?? null);

        $content = (string) $article->content;
        $this->assertSame('สุขสันต์วันปีใหม่ 2570', $article->title);
        $this->assertStringNotContainsString('<h1', $content);
        $this->assertStringNotContainsString('style=', $content);
        $this->assertStringNotContainsString('class=', $content);
        $this->assertStringNotContainsString('เบอร์มงคล', $content);
        $this->assertStringNotContainsString('เลขมงคล', $content);
        $this->assertStringNotContainsString('คู่เลข', $content);
        $this->assertStringNotContainsString('ประวัติความเป็นมา', $content);
        $this->assertStringNotContainsString('ประวัติศาสตร์', $content);
        $this->assertStringNotContainsString('จอมพล ป.', $content);
        $this->assertStringNotContainsString('📲', $content);
        $this->assertSame(trim($content), $article->sanitizedContent());
    }

    public function test_source_holiday_cover_images_exist_with_expected_template_dimensions(): void
    {
        $landscapeFile = public_path('images/holidays/new_year_2570_landscape.png');
        $squareFile = public_path('images/holidays/new_year_2570_square.png');

        $this->assertFileExists($landscapeFile);
        $this->assertFileExists($squareFile);

        $landscapeInfo = getimagesize($landscapeFile);
        $squareInfo = getimagesize($squareFile);

        $this->assertNotFalse($landscapeInfo);
        $this->assertNotFalse($squareInfo);

        $this->assertSame(1582, $landscapeInfo[0]);
        $this->assertSame(994, $landscapeInfo[1]);
        $this->assertSame(IMAGETYPE_PNG, $landscapeInfo[2]);

        $this->assertSame(1254, $squareInfo[0]);
        $this->assertSame(1254, $squareInfo[1]);
        $this->assertSame(IMAGETYPE_PNG, $squareInfo[2]);
    }

    public function test_published_new_year_2570_article_renders_cleanly_on_public_pages(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-01 09:05:00', 'Asia/Bangkok'));

        (new NewYear2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', NewYear2570ArticleSeeder::SLUG)->firstOrFail();
        $article->update(['is_published' => true]);

        $showResponse = $this->get(route('articles.show', ['slug' => $article->slug]));
        $showResponse->assertOk();
        $showResponse->assertSee($article->title, false);
        $showResponse->assertSee('images/new_year_2570_square.png', false);
        $showResponse->assertSee('article-detail__content--html', false);
        $showResponse->assertSee('รวมคำอวยพรวันปีใหม่ 2570', false);

        $indexResponse = $this->get(route('articles.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($article->title, false);
        $indexResponse->assertSee('images/new_year_2570_landscape.png', false);
    }
}
