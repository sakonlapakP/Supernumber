<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\EnhanceLuckyNumberPowerByYourselfArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnhanceLuckyNumberPowerByYourselfArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_standard_article_idempotently(): void
    {
        $seeder = new EnhanceLuckyNumberPowerByYourselfArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(
            1,
            Article::query()->where('slug', EnhanceLuckyNumberPowerByYourselfArticleSeeder::SLUG)->count()
        );

        $article = Article::query()
            ->where('slug', EnhanceLuckyNumberPowerByYourselfArticleSeeder::SLUG)
            ->firstOrFail();

        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_auto_post);
        $this->assertSame(
            EnhanceLuckyNumberPowerByYourselfArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_path
        );
        $this->assertSame(
            EnhanceLuckyNumberPowerByYourselfArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_square_path
        );
        $this->assertSame(
            EnhanceLuckyNumberPowerByYourselfArticleSeeder::COVER_LANDSCAPE_PATH,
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
        $this->assertStringNotContainsString('🙏', $combined);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $combined);

        $this->assertStringContainsString('ทำบุญตักบาตร', $article->content);
        $this->assertStringContainsString('มีเมตตา', $article->content);
        $this->assertStringContainsString('สวดมนต์', $article->content);
        $this->assertStringContainsString('พระในบ้าน', $article->content);
        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(3, $article->recommended_number_groups);
    }

    public function test_public_article_page_renders_content_and_matching_available_numbers(): void
    {
        PhoneNumber::create([
            'phone_number' => '0645955645',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        (new EnhanceLuckyNumberPowerByYourselfArticleSeeder())->run();

        Article::query()
            ->where('slug', EnhanceLuckyNumberPowerByYourselfArticleSeeder::SLUG)
            ->update([
                'is_published' => true,
                'published_at' => now()->subMinute(),
            ]);

        $response = $this->get(route('articles.show', ['slug' => EnhanceLuckyNumberPowerByYourselfArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('หนุนให้เบอร์มงคลมีพลังมากขึ้นด้วยตัวคุณ');
        $response->assertSee('ทำบุญตักบาตร');
        $response->assertSee('มีเมตตา');
        $response->assertSee('สวดมนต์');
        $response->assertSee('0645955645');
    }

    public function test_composed_article_image_assets_exist_in_single_source_folder(): void
    {
        $paths = [
            EnhanceLuckyNumberPowerByYourselfArticleSeeder::COVER_LANDSCAPE_PATH,
            EnhanceLuckyNumberPowerByYourselfArticleSeeder::COVER_SQUARE_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
