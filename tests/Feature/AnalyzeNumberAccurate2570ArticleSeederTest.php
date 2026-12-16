<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\AnalyzeNumberAccurate2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyzeNumberAccurate2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_analyze_number_draft_article_with_minimal_covers(): void
    {
        (new AnalyzeNumberAccurate2570ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', AnalyzeNumberAccurate2570ArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertFalse($article->is_auto_post);
        $this->assertNull($article->published_at);

        $this->assertStringContainsString('วิเคราะห์เลย แม่นชัวร์!', $article->title);
        $this->assertStringContainsString('ศาสตร์พลังของตัวเลข', $article->content);
        $this->assertStringContainsString('@supernumber (มี @ ด้วยนะครับ)', $article->content);
        $this->assertStringContainsString('<table>', $article->content);
        $this->assertGreaterThanOrEqual(3500, mb_strlen(strip_tags($article->content)));

        $this->assertSame(AnalyzeNumberAccurate2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(AnalyzeNumberAccurate2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(AnalyzeNumberAccurate2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $this->assertFileExists(storage_path('app/public/' . AnalyzeNumberAccurate2570ArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . AnalyzeNumberAccurate2570ArticleSeeder::COVER_LANDSCAPE_PATH));
        $this->assertFileExists(storage_path('app/public/articles/2027/analyze-phone-number-accurate-supernumber-2570/raw-square.jpg'));
        $this->assertFileExists(storage_path('app/public/articles/2027/analyze-phone-number-accurate-supernumber-2570/raw-landscape.jpg'));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);
        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);
    }

    public function test_analyze_number_article_renders_when_published(): void
    {
        (new AnalyzeNumberAccurate2570ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', AnalyzeNumberAccurate2570ArticleSeeder::SLUG)
            ->firstOrFail();

        $article->update([
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        PhoneNumber::create([
            'phone_number' => '0644556324',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('วิเคราะห์เลย แม่นชัวร์!');
        $response->assertSee('0644556324');
    }
}
