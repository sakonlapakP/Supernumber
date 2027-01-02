<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\LuckyNumberNeverStuckInLifeArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LuckyNumberNeverStuckInLifeArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_standard_article_idempotently(): void
    {
        $seeder = new LuckyNumberNeverStuckInLifeArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(
            1,
            Article::query()->where('slug', LuckyNumberNeverStuckInLifeArticleSeeder::SLUG)->count()
        );

        $article = Article::query()
            ->where('slug', LuckyNumberNeverStuckInLifeArticleSeeder::SLUG)
            ->firstOrFail();

        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_auto_post);
        $this->assertSame(
            LuckyNumberNeverStuckInLifeArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_path
        );
        $this->assertSame(
            LuckyNumberNeverStuckInLifeArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_square_path
        );
        $this->assertSame(
            LuckyNumberNeverStuckInLifeArticleSeeder::COVER_LANDSCAPE_PATH,
            $article->cover_image_landscape_path
        );

        // Evergreen URL (no year) & no numbers in title
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertDoesNotMatchRegularExpression('/20\d{2}|25\d{2}/', $article->slug);
        $this->assertDoesNotMatchRegularExpression('/\d/', $article->title);

        // No emojis and no slash-separated number pairs
        $combined = implode(' ', [
            $article->title,
            (string) $article->excerpt,
            (string) $article->content,
            (string) $article->fb_post_message,
            (string) $article->line_broadcast_message,
            (string) $article->ig_post_message,
        ]);
        $this->assertStringNotContainsString('👉', $combined);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $combined);

        $this->assertStringContainsString('การงาน', $article->content);
        $this->assertStringContainsString('การเงิน', $article->content);
        $this->assertStringContainsString('สุขภาพ', $article->content);
        $this->assertStringContainsString('ความรัก', $article->content);
        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);
    }

    public function test_public_article_page_renders_content_and_matching_available_numbers(): void
    {
        PhoneNumber::create([
            'phone_number' => '0641414568',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        (new LuckyNumberNeverStuckInLifeArticleSeeder())->run();

        Article::query()
            ->where('slug', LuckyNumberNeverStuckInLifeArticleSeeder::SLUG)
            ->update([
                'is_published' => true,
                'published_at' => now()->subMinute(),
            ]);

        $response = $this->get(route('articles.show', ['slug' => LuckyNumberNeverStuckInLifeArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('มีเบอร์มงคล ไม่มีอับจนแน่นอน');
        $response->assertSee('0641414568');
    }

    public function test_composed_article_image_assets_exist_in_single_source_folder(): void
    {
        $paths = [
            LuckyNumberNeverStuckInLifeArticleSeeder::COVER_LANDSCAPE_PATH,
            LuckyNumberNeverStuckInLifeArticleSeeder::COVER_SQUARE_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
