<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\SongkranWashAwayBadNumbersArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongkranWashAwayBadNumbersArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_standard_article_without_recommended_numbers(): void
    {
        $seeder = new SongkranWashAwayBadNumbersArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(1, Article::query()->where('slug', SongkranWashAwayBadNumbersArticleSeeder::SLUG)->count());

        $article = Article::query()->where('slug', SongkranWashAwayBadNumbersArticleSeeder::SLUG)->firstOrFail();

        $this->assertSame(Article::LAYOUT_STANDARD, $article->layout_type);
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_auto_post);
        $this->assertNull($article->recommended_numbers_heading);
        $this->assertNull($article->recommended_number_groups);
        $this->assertSame(
            SongkranWashAwayBadNumbersArticleSeeder::COVER_LANDSCAPE_PATH,
            $article->cover_image_landscape_path
        );
        $this->assertSame(
            SongkranWashAwayBadNumbersArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_square_path
        );

        $this->assertDoesNotMatchRegularExpression('/20\d{2}|25\d{2}/', $article->slug);
        $this->assertDoesNotMatchRegularExpression('/\d/', $article->title);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $article->excerpt . ' ' . $article->content);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', (string) $article->fb_post_message . ' ' . (string) $article->line_broadcast_message . ' ' . (string) $article->ig_post_message);
        $this->assertStringNotContainsString('พลัดพลาก', $article->content);
        $this->assertStringContainsString('พลัดพราก', $article->content);
        $this->assertStringNotContainsString('❌', $article->content);
    }

    public function test_public_article_page_renders_bad_pairs_without_recommended_number_section(): void
    {
        (new SongkranWashAwayBadNumbersArticleSeeder())->run();

        Article::query()
            ->where('slug', SongkranWashAwayBadNumbersArticleSeeder::SLUG)
            ->update(['is_published' => true, 'published_at' => now()]);

        $response = $this->get(route('articles.show', ['slug' => SongkranWashAwayBadNumbersArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('สงกรานต์นี้ มาสาดส่งคู่เลขเสียออกจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทย');
        $response->assertSee('คู่เลขเครียด');
        $response->assertSee('07 70');
        $response->assertSee('คู่เลขเงินรั่ว');
        $response->assertSee('27 72');
        $response->assertSee('คู่เลขถูกเท');
        $response->assertSee('67 76');
        $response->assertSee('พลัดพราก');
        $response->assertDontSee('id="mc-recommended-numbers"', false);
    }

    public function test_composed_cover_images_exist_in_single_source_folder(): void
    {
        $paths = [
            SongkranWashAwayBadNumbersArticleSeeder::COVER_LANDSCAPE_PATH,
            SongkranWashAwayBadNumbersArticleSeeder::COVER_SQUARE_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
