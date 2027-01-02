<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\MakhaBuchaDayArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakhaBuchaDayArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_or_updates_evergreen_makha_bucha_article_idempotently(): void
    {
        $seeder = new MakhaBuchaDayArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(
            1,
            Article::query()->where('slug', MakhaBuchaDayArticleSeeder::SLUG)->count()
        );

        $article = Article::query()
            ->where('slug', MakhaBuchaDayArticleSeeder::SLUG)
            ->firstOrFail();

        $this->assertSame('makha-bucha-day', $article->slug);
        $this->assertSame(Article::stripYearFromSlug($article->slug), $article->slug);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertSame(MakhaBuchaDayArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(MakhaBuchaDayArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        $combined = implode(' ', [
            $article->title,
            (string) $article->excerpt,
            (string) $article->content,
            (string) $article->fb_post_message,
            (string) $article->line_broadcast_message,
            (string) $article->ig_post_message,
        ]);
        $this->assertStringNotContainsString('🙏', $combined);
        $this->assertStringNotContainsString('ผู้มพระคุณ', $combined);
        $this->assertStringNotContainsString('อานิสงค์', $combined);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $combined);

        $this->assertStringContainsString('21 กุมภาพันธ์ 2570', $combined);
        $this->assertStringContainsString('ทำบุญวันพระใหญ่', $article->content);
        $this->assertStringContainsString('ปล่อยชีวิตสัตว์', $article->content);
        $this->assertStringContainsString('เวียนเทียน', $article->content);
        $this->assertStringContainsString('ผู้มีพระคุณ', $article->content);
        $this->assertStringContainsString('อานิสงส์', $article->content);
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

        (new MakhaBuchaDayArticleSeeder())->run();

        Article::query()
            ->where('slug', MakhaBuchaDayArticleSeeder::SLUG)
            ->update([
                'is_published' => true,
                'published_at' => now()->subMinute(),
            ]);

        $response = $this->get(route('articles.show', ['slug' => MakhaBuchaDayArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('วันมาฆบูชา');
        $response->assertSee('ทำบุญวันพระใหญ่');
        $response->assertSee('ปล่อยชีวิตสัตว์');
        $response->assertSee('เวียนเทียน');
        $response->assertSee('0645955645');
    }

    public function test_composed_article_image_assets_exist_in_single_source_folder(): void
    {
        $paths = [
            MakhaBuchaDayArticleSeeder::COVER_LANDSCAPE_PATH,
            MakhaBuchaDayArticleSeeder::COVER_SQUARE_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
