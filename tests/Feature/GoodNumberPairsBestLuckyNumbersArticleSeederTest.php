<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\GoodNumberPairsBestLuckyNumbersArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoodNumberPairsBestLuckyNumbersArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_standard_article_idempotently(): void
    {
        $seeder = new GoodNumberPairsBestLuckyNumbersArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(
            1,
            Article::query()->where('slug', GoodNumberPairsBestLuckyNumbersArticleSeeder::SLUG)->count()
        );

        $article = Article::query()
            ->where('slug', GoodNumberPairsBestLuckyNumbersArticleSeeder::SLUG)
            ->firstOrFail();

        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_auto_post);
        $this->assertSame(
            GoodNumberPairsBestLuckyNumbersArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_path
        );
        $this->assertSame(
            GoodNumberPairsBestLuckyNumbersArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_square_path
        );
        $this->assertSame(
            GoodNumberPairsBestLuckyNumbersArticleSeeder::COVER_LANDSCAPE_PATH,
            $article->cover_image_landscape_path
        );

        // Evergreen URL (no year) & no numbers in title
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertDoesNotMatchRegularExpression('/20\d{2}|25\d{2}/', $article->slug);
        $this->assertDoesNotMatchRegularExpression('/\d/', $article->title);

        // No slash-separated number pairs & no cut-off "มากกว่า"
        $combined = implode(' ', [
            $article->title,
            (string) $article->excerpt,
            (string) $article->content,
            (string) $article->fb_post_message,
            (string) $article->line_broadcast_message,
            (string) $article->ig_post_message,
        ]);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $combined);
        $this->assertStringNotContainsString('ประเทศมากกว่า', $combined);
        $this->assertStringContainsString('คู่เลขดี', $article->title);
        $this->assertStringContainsString('เบอร์เด็ด', $article->title);
        $this->assertIsArray($article->recommended_number_groups);
        $this->assertCount(4, $article->recommended_number_groups);
    }

    public function test_public_article_page_renders_content_and_matching_available_numbers(): void
    {
        PhoneNumber::create([
            'phone_number' => '0645654645',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        (new GoodNumberPairsBestLuckyNumbersArticleSeeder())->run();

        Article::query()
            ->where('slug', GoodNumberPairsBestLuckyNumbersArticleSeeder::SLUG)
            ->update([
                'is_published' => true,
                'published_at' => now()->subMinute(),
            ]);

        $response = $this->get(route('articles.show', ['slug' => GoodNumberPairsBestLuckyNumbersArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('คู่เลขดี');
        $response->assertSee('เบอร์เด็ด');
        $response->assertSee('0645654645');
    }

    public function test_composed_article_image_assets_exist_in_single_source_folder(): void
    {
        $paths = [
            GoodNumberPairsBestLuckyNumbersArticleSeeder::COVER_LANDSCAPE_PATH,
            GoodNumberPairsBestLuckyNumbersArticleSeeder::COVER_SQUARE_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
