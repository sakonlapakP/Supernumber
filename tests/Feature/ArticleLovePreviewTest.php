<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleLovePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_love_preview_route_renders_all_sections_and_live_available_numbers(): void
    {
        PhoneNumber::create([
            'phone_number' => '0644536245',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        PhoneNumber::create([
            'phone_number' => '0644542651',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 3590,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        PhoneNumber::create([
            'phone_number' => '0644632441',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2590,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        PhoneNumber::create([
            'phone_number' => '0649936249',
            'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
            'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
            'plan_name' => 'เบอร์เติมเงิน',
            'sale_price' => 2990,
            'status' => PhoneNumber::STATUS_SOLD,
        ]);

        $response = $this->get('/articles/preview/love-number-pairs');

        $response->assertOk();
        $response->assertSee('<meta name="robots" content="noindex, nofollow" />', false);
        $response->assertSee('36 + 24 สมหวังดั่งใจ');
        $response->assertSee('42 + 65 ปังแบบตัวแม่');
        $response->assertSee('44 + 63 ราบรื่นไม่สะดุด');
        $response->assertSee('storage/articles/preview/love-number-pairs/hero.jpg');
        $response->assertSee('storage/articles/preview/love-number-pairs/pair-36-24.jpg');
        $response->assertSee('storage/articles/preview/love-number-pairs/pair-42-65.jpg');
        $response->assertSee('storage/articles/preview/love-number-pairs/pair-44-63.jpg');

        // Unified bottom numbers section appears once with pair filter tabs
        $response->assertSee('id="recommended-numbers"', false);
        $response->assertSee('เบอร์มงคลความรักพร้อมจองทั้งหมด');
        $response->assertSee('data-pair-filter="all"', false);
        $response->assertSee('data-pair-filter="pair-36-24"', false);
        $response->assertSee('data-pair-filter="pair-42-65"', false);
        $response->assertSee('data-pair-filter="pair-44-63"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'class="home-card-grid"'));

        // Active numbers appear; sold number must not appear
        $response->assertSee('0644536245');
        $response->assertSee('0644542651');
        $response->assertSee('0644632441');
        $response->assertDontSee('0649936249');
    }

    public function test_signed_article_preview_route_still_enforces_signature(): void
    {
        $article = Article::create([
            'title' => 'บทความทดสอบระบบพรีวิว',
            'slug' => 'test-signed-preview-still-works',
            'content' => '<p>เนื้อหาทดสอบ</p>',
            'is_published' => false,
        ]);

        $this->get('/articles/preview/' . $article->id)->assertForbidden();
    }
}
