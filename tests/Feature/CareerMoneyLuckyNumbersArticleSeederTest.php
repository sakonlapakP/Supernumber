<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\CareerMoneyLuckyNumbers14413663ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CareerMoneyLuckyNumbersArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_multi_card_article_idempotently(): void
    {
        $seeder = new CareerMoneyLuckyNumbers14413663ArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(1, Article::query()->where('slug', CareerMoneyLuckyNumbers14413663ArticleSeeder::SLUG)->count());

        $article = Article::query()->where('slug', CareerMoneyLuckyNumbers14413663ArticleSeeder::SLUG)->firstOrFail();

        $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_auto_post);
        $this->assertSame(
            CareerMoneyLuckyNumbers14413663ArticleSeeder::COVER_LANDSCAPE_PATH,
            $article->cover_image_landscape_path
        );
        $this->assertSame(
            CareerMoneyLuckyNumbers14413663ArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_square_path
        );
        $this->assertDoesNotMatchRegularExpression('/20\d{2}|25\d{2}/', $article->slug);
        $this->assertDoesNotMatchRegularExpression('/\d/', $article->title);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $article->excerpt . ' ' . $article->content);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', (string) $article->fb_post_message . ' ' . (string) $article->line_broadcast_message . ' ' . (string) $article->ig_post_message);

        $sections = $article->card_sections;
        $this->assertIsArray($sections);
        $this->assertCount(2, $sections);
        $this->assertSame('14 41', $sections[0]['pair_badge']);
        $this->assertSame(['14', '41'], $sections[0]['numbers']);
        $this->assertSame(CareerMoneyLuckyNumbers14413663ArticleSeeder::CARD_14_41_PATH, $sections[0]['image_path']);
        $this->assertSame('36 63', $sections[1]['pair_badge']);
        $this->assertSame(['36', '63'], $sections[1]['numbers']);
        $this->assertSame(CareerMoneyLuckyNumbers14413663ArticleSeeder::CARD_36_63_PATH, $sections[1]['image_path']);
    }

    public function test_public_article_page_renders_both_cards_and_matching_available_numbers(): void
    {
        PhoneNumber::create([
            'phone_number' => '0641414568',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        PhoneNumber::create([
            'phone_number' => '0643636598',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3590,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        (new CareerMoneyLuckyNumbers14413663ArticleSeeder())->run();

        Article::query()
            ->where('slug', CareerMoneyLuckyNumbers14413663ArticleSeeder::SLUG)
            ->update(['is_published' => true, 'published_at' => now()]);

        $response = $this->get(route('articles.show', ['slug' => CareerMoneyLuckyNumbers14413663ArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('การงานรุ่ง การเงินแรง เสริมความก้าวหน้ารับปีใหม่ด้วยคู่เลขมงคล');
        $response->assertSee('14 41');
        $response->assertSee('36 63');
        $response->assertDontSee('14 / 41');
        $response->assertDontSee('36 / 63');
        $response->assertDontSee('14/41');
        $response->assertDontSee('36/63');
        $response->assertSee('id="mc-recommended-numbers"', false);
        $response->assertSee('data-mc-pair-filter="pair-14-41"', false);
        $response->assertSee('data-mc-pair-filter="pair-36-63"', false);
        $response->assertSee('0641414568');
        $response->assertSee('0643636598');
    }

    public function test_composed_article_image_assets_exist_in_single_source_folder(): void
    {
        $paths = [
            CareerMoneyLuckyNumbers14413663ArticleSeeder::COVER_LANDSCAPE_PATH,
            CareerMoneyLuckyNumbers14413663ArticleSeeder::COVER_SQUARE_PATH,
            CareerMoneyLuckyNumbers14413663ArticleSeeder::CARD_14_41_PATH,
            CareerMoneyLuckyNumbers14413663ArticleSeeder::CARD_36_63_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
