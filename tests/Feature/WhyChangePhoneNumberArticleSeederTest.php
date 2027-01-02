<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Database\Seeders\WhyChangePhoneNumberArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhyChangePhoneNumberArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_evergreen_multi_card_article_idempotently(): void
    {
        $seeder = new WhyChangePhoneNumberArticleSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(1, Article::query()->where('slug', WhyChangePhoneNumberArticleSeeder::SLUG)->count());

        $article = Article::query()->where('slug', WhyChangePhoneNumberArticleSeeder::SLUG)->firstOrFail();

        $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);
        $this->assertFalse($article->is_auto_post);
        $this->assertSame(
            WhyChangePhoneNumberArticleSeeder::COVER_LANDSCAPE_PATH,
            $article->cover_image_landscape_path
        );
        $this->assertSame(
            WhyChangePhoneNumberArticleSeeder::COVER_SQUARE_PATH,
            $article->cover_image_square_path
        );
        $this->assertDoesNotMatchRegularExpression('/20\d{2}|25\d{2}/', $article->slug);
        $this->assertDoesNotMatchRegularExpression('/\d/', $article->title);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', $article->excerpt . ' ' . $article->content);
        $this->assertDoesNotMatchRegularExpression('/\d+\s*\/\s*\d+/', (string) $article->fb_post_message . ' ' . (string) $article->line_broadcast_message . ' ' . (string) $article->ig_post_message);
        $this->assertStringNotContainsString('ชีิวิต', $article->content);

        $sections = $article->card_sections;
        $this->assertIsArray($sections);
        $this->assertCount(3, $sections);

        $this->assertSame('24 42', $sections[0]['pair_badge']);
        $this->assertSame(['24', '42'], $sections[0]['numbers']);
        $this->assertSame(WhyChangePhoneNumberArticleSeeder::CARD_LOVE_PATH, $sections[0]['image_path']);

        $this->assertSame('56 65', $sections[1]['pair_badge']);
        $this->assertSame(['56', '65'], $sections[1]['numbers']);
        $this->assertSame(WhyChangePhoneNumberArticleSeeder::CARD_MONEY_PATH, $sections[1]['image_path']);

        $this->assertSame('64 46', $sections[2]['pair_badge']);
        $this->assertSame(['64', '46'], $sections[2]['numbers']);
        $this->assertSame(WhyChangePhoneNumberArticleSeeder::CARD_HEALTH_PATH, $sections[2]['image_path']);
    }

    public function test_public_article_page_renders_all_three_cards_and_matching_available_numbers(): void
    {
        PhoneNumber::create([
            'phone_number' => '0642424569',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        PhoneNumber::create([
            'phone_number' => '0645656598',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3590,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        PhoneNumber::create([
            'phone_number' => '0646464598',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        (new WhyChangePhoneNumberArticleSeeder())->run();

        Article::query()
            ->where('slug', WhyChangePhoneNumberArticleSeeder::SLUG)
            ->update(['is_published' => true, 'published_at' => now()]);

        $response = $this->get(route('articles.show', ['slug' => WhyChangePhoneNumberArticleSeeder::SLUG]));

        $response->assertOk();
        $response->assertSee('คุณเปลี่ยนเบอร์เพื่อหนีอะไร?');
        $response->assertSee('หนีคนไม่รักดี');
        $response->assertSee('หนีความจน');
        $response->assertSee('หนีโรคภัยที่มี');
        $response->assertSee('24 42');
        $response->assertSee('56 65');
        $response->assertSee('64 46');
        $response->assertSee('18 81');
        $response->assertSee('27 72');
        $response->assertSee('07 70');
        $response->assertSee('id="mc-recommended-numbers"', false);
        $response->assertSee('data-mc-pair-filter="escape-bad-people"', false);
        $response->assertSee('data-mc-pair-filter="escape-poverty"', false);
        $response->assertSee('data-mc-pair-filter="escape-illness"', false);
        $response->assertSee('0642424569');
        $response->assertSee('0645656598');
        $response->assertSee('0646464598');
    }

    public function test_composed_article_image_assets_exist_in_single_source_folder(): void
    {
        $paths = [
            WhyChangePhoneNumberArticleSeeder::COVER_LANDSCAPE_PATH,
            WhyChangePhoneNumberArticleSeeder::COVER_SQUARE_PATH,
            WhyChangePhoneNumberArticleSeeder::CARD_LOVE_PATH,
            WhyChangePhoneNumberArticleSeeder::CARD_MONEY_PATH,
            WhyChangePhoneNumberArticleSeeder::CARD_HEALTH_PATH,
        ];

        foreach ($paths as $relativePath) {
            $fullPath = storage_path('app/public/' . $relativePath);
            $this->assertFileExists($fullPath);
            $this->assertGreaterThan(50000, filesize($fullPath));
        }
    }
}
