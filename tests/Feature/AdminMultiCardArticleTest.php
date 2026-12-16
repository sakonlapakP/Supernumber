<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMultiCardArticleTest extends TestCase
{
    use RefreshDatabase;

    private function managerSession(User $manager): array
    {
        return [
            'admin_authenticated' => true,
            'admin_user_id' => $manager->id,
            'admin_user_name' => $manager->name,
            'admin_user_role' => $manager->role,
            'admin_username' => $manager->username,
        ];
    }

    private function createManager(string $username = 'manager-multicard'): User
    {
        return User::factory()->create([
            'username' => $username,
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);
    }

    public function test_create_page_offers_layout_selection_between_standard_and_multi_card(): void
    {
        $manager = $this->createManager('manager-layout-picker');

        $response = $this
            ->withSession($this->managerSession($manager))
            ->get(route('admin.articles.create'));

        $response->assertOk();
        $response->assertSee('name="layout_type"', false);
        $response->assertSee('value="standard"', false);
        $response->assertSee('value="multi_card"', false);
        $response->assertSee('บทความ 1 รูป (แบบมาตรฐาน)');
        $response->assertSee('บทความหลายรูป (แบบการ์ด)');
        $response->assertSee('หลังสร้างแล้วไม่สามารถเปลี่ยนรูปแบบระหว่าง 1 รูป กับ หลายรูป ได้');
    }

    public function test_manager_can_create_multi_card_article_and_public_page_renders_unified_numbers(): void
    {
        Storage::fake('public');
        $manager = $this->createManager('manager-create-multicard');

        Storage::disk('public')->put('articles/tmp/hero_love.jpg', 'hero-bytes');
        Storage::disk('public')->put('articles/tmp/card_3624.jpg', 'card-1-bytes');
        Storage::disk('public')->put('articles/tmp/card_4265.jpg', 'card-2-bytes');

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

        $response = $this
            ->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_MULTI_CARD,
                'title' => 'จับคู่เลขความรักให้สมหวัง',
                'slug' => 'love-pairs-multi-card',
                'excerpt' => 'รวมคู่เลขความรักพร้อมเบอร์ว่างให้เลือกจองด้านล่าง',
                'land_path' => 'articles/tmp/hero_love.jpg',
                'recommended_numbers_heading' => 'เบอร์ความรักพร้อมจองทั้งหมด',
                'is_published' => 1,
                'card_sections' => [
                    [
                        'pair_badge' => '36 + 24',
                        'title' => '36 + 24 สมหวังดั่งใจ',
                        'tagline' => 'คู่เลขสายโรแมนติก',
                        'summary' => 'เสริมเสน่ห์และความอ่อนโยนให้คนรักเอ็นดู',
                        'highlights_text' => "เพิ่มแรงดึงดูด\nสื่อสารกันด้วยความอ่อนโยน",
                        'suitable_for' => 'คนโสดและคนมีคู่',
                        'image_path' => 'articles/tmp/card_3624.jpg',
                        'numbers' => '36, 24',
                        'excluded_numbers' => '0, 7',
                    ],
                    [
                        'pair_badge' => '42 + 65',
                        'title' => '42 + 65 ปังแบบตัวแม่',
                        'tagline' => 'เสน่ห์นำโชค รักดีการเงินเด่น',
                        'summary' => 'สมดุลทั้งความรักและการเงินอย่างลงตัว',
                        'highlights_text' => 'เสริมบุคลิกน่าเชื่อถือ',
                        'suitable_for' => 'สายธุรกิจและงานเจรจา',
                        'image_path' => 'articles/tmp/card_4265.jpg',
                        'numbers' => '42, 65',
                        'excluded_numbers' => '',
                    ],
                ],
            ]);

        $response->assertRedirect(route('admin.articles'));

        $article = Article::where('slug', 'love-pairs-multi-card')->firstOrFail();
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
        $this->assertTrue($article->isMultiCard());
        $this->assertCount(2, $article->card_sections);
        $this->assertNotEmpty($article->cover_image_landscape_path);
        Storage::disk('public')->assertExists($article->cover_image_landscape_path);

        foreach ($article->getCardImagePaths() as $cardPath) {
            $this->assertStringNotContainsString('articles/tmp/', $cardPath);
            Storage::disk('public')->assertExists($cardPath);
        }

        // Public article show renders multi-card layout + single unified bottom numbers block
        $publicResponse = $this->get(route('articles.show', $article->slug));
        $publicResponse->assertOk();
        $publicResponse->assertSee('36 + 24 สมหวังดั่งใจ');
        $publicResponse->assertSee('42 + 65 ปังแบบตัวแม่');
        $publicResponse->assertSee('id="mc-recommended-numbers"', false);
        $publicResponse->assertSee('เบอร์ความรักพร้อมจองทั้งหมด');
        $publicResponse->assertDontSee('data-mc-pair-filter="all"', false);
        $publicResponse->assertSee('data-mc-pair-filter="card-1"', false);
        $publicResponse->assertSee('data-mc-pair-filter="card-2"', false);
        $publicResponse->assertSee('0644536245');
        $publicResponse->assertSee('0644542651');
        $this->assertSame(1, substr_count($publicResponse->getContent(), 'class="home-card-grid"'));
    }

    public function test_edit_pages_lock_layout_type_and_render_matching_editor_only(): void
    {
        $manager = $this->createManager('manager-edit-locked');

        $standardArticle = Article::create([
            'title' => 'บทความแบบ 1 รูป',
            'slug' => 'standard-locked-article',
            'layout_type' => Article::LAYOUT_STANDARD,
            'content' => '<p>เนื้อหาแบบ 1 รูป</p>',
            'is_published' => false,
        ]);

        $multiCardArticle = Article::create([
            'title' => 'บทความแบบหลายรูป',
            'slug' => 'multi-card-locked-article',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'content' => '<p>เนื้อหาสรุป</p>',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'pair_badge' => '36 + 24',
                    'title' => 'การ์ดใบแรก',
                    'tagline' => '',
                    'summary' => 'คำอธิบายการ์ด',
                    'highlights' => [],
                    'suitable_for' => '',
                    'image_path' => '',
                    'numbers' => ['36', '24'],
                    'excluded_numbers' => [],
                ],
            ],
            'is_published' => false,
        ]);

        $standardResponse = $this
            ->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $standardArticle));

        $standardResponse->assertOk();
        $standardResponse->assertSee('data-locked-layout="standard"', false);
        $standardResponse->assertSee('id="rich-editor"', false);
        $standardResponse->assertDontSee('name="layout_type"', false);
        $standardResponse->assertDontSee('id="multi-card-editor"', false);

        $multiResponse = $this
            ->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $multiCardArticle));

        $multiResponse->assertOk();
        $multiResponse->assertSee('data-locked-layout="multi_card"', false);
        $multiResponse->assertSee('id="multi-card-editor"', false);
        $multiResponse->assertSee('การ์ดใบแรก');
        $multiResponse->assertDontSee('name="layout_type"', false);
        $multiResponse->assertDontSee('id="rich-editor"', false);
        $multiResponse->assertDontSee('id="upload_media_sq"', false);
    }

    public function test_layout_type_cannot_be_changed_from_standard_to_multi_card_or_vice_versa(): void
    {
        $manager = $this->createManager('manager-immutable-layout');

        $standardArticle = Article::create([
            'title' => 'Standard Forever',
            'slug' => 'standard-forever',
            'layout_type' => Article::LAYOUT_STANDARD,
            'content' => '<p>Standard body</p>',
            'is_published' => false,
        ]);

        $multiCardArticle = Article::create([
            'title' => 'Multi Card Forever',
            'slug' => 'multi-card-forever',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'content' => '<p>Summary</p>',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'pair_badge' => '42 + 65',
                    'title' => 'การ์ดตั้งต้น',
                    'tagline' => '',
                    'summary' => 'คำอธิบาย',
                    'highlights' => [],
                    'suitable_for' => '',
                    'image_path' => '',
                    'numbers' => ['42', '65'],
                    'excluded_numbers' => [],
                ],
            ],
            'is_published' => false,
        ]);

        // 1. Try switching standard -> multi_card via admin update route
        $resp1 = $this
            ->withSession($this->managerSession($manager))
            ->post(route('admin.articles.update', $standardArticle), [
                'layout_type' => Article::LAYOUT_MULTI_CARD,
                'title' => 'Standard Forever',
                'content' => '<p>Standard body</p>',
                'card_sections' => [['title' => 'Attempted card']],
            ]);

        $resp1->assertSessionHasErrors('layout_type');
        $this->assertSame(Article::LAYOUT_STANDARD, $standardArticle->fresh()->layout_type);

        // 2. Try switching multi_card -> standard via admin update route
        $resp2 = $this
            ->withSession($this->managerSession($manager))
            ->post(route('admin.articles.update', $multiCardArticle), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'Multi Card Forever',
                'content' => '<p>Attempted standard body</p>',
            ]);

        $resp2->assertSessionHasErrors('layout_type');
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $multiCardArticle->fresh()->layout_type);

        // 3. Try switching via bypass update route
        $resp3 = $this
            ->withSession($this->managerSession($manager))
            ->post(route('articles.update.bypass', $standardArticle), [
                'layout_type' => Article::LAYOUT_MULTI_CARD,
                'title' => 'Standard Forever',
                'content' => '<p>Standard body</p>',
            ]);

        $resp3->assertSessionHasErrors('layout_type');
        $this->assertSame(Article::LAYOUT_STANDARD, $standardArticle->fresh()->layout_type);

        // 4. Model-level guard also blocks programmatic mutation
        $standardArticle->update(['layout_type' => Article::LAYOUT_MULTI_CARD]);
        $this->assertSame(Article::LAYOUT_STANDARD, $standardArticle->fresh()->layout_type);

        $multiCardArticle->update(['layout_type' => Article::LAYOUT_STANDARD]);
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $multiCardArticle->fresh()->layout_type);
    }

    public function test_manager_can_edit_and_delete_multi_card_article_with_card_image_cleanup(): void
    {
        Storage::fake('public');
        $manager = $this->createManager('manager-edit-delete-multicard');

        Storage::disk('public')->put('articles/2026/edit-multi/hero.jpg', 'hero');
        Storage::disk('public')->put('articles/2026/edit-multi/card_old_1.jpg', 'old-1');
        Storage::disk('public')->put('articles/2026/edit-multi/card_old_2.jpg', 'old-2');
        Storage::disk('public')->put('articles/tmp/card_new_1.jpg', 'new-1');

        $article = Article::create([
            'title' => 'บทความหลายรูปทดสอบแก้ไข',
            'slug' => 'edit-multi',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'content' => '<p>Summary</p>',
            'cover_image_path' => 'articles/2026/edit-multi/hero.jpg',
            'cover_image_landscape_path' => 'articles/2026/edit-multi/hero.jpg',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'pair_badge' => '36 + 24',
                    'title' => 'การ์ดเก่า 1',
                    'tagline' => '',
                    'summary' => 'คำอธิบาย 1',
                    'highlights' => [],
                    'suitable_for' => '',
                    'image_path' => 'articles/2026/edit-multi/card_old_1.jpg',
                    'numbers' => ['36', '24'],
                    'excluded_numbers' => [],
                ],
                [
                    'id' => 'card-2',
                    'pair_badge' => '42 + 65',
                    'title' => 'การ์ดเก่า 2',
                    'tagline' => '',
                    'summary' => 'คำอธิบาย 2',
                    'highlights' => [],
                    'suitable_for' => '',
                    'image_path' => 'articles/2026/edit-multi/card_old_2.jpg',
                    'numbers' => ['42', '65'],
                    'excluded_numbers' => [],
                ],
            ],
            'is_published' => false,
        ]);

        // Update: replace card 1 image and remove card 2
        $updateResponse = $this
            ->withSession($this->managerSession($manager))
            ->post(route('admin.articles.update', $article), [
                'title' => 'บทความหลายรูปอัปเดตแล้ว',
                'slug' => 'edit-multi',
                'excerpt' => 'คำเกริ่นอัปเดต',
                'card_sections' => [
                    [
                        'id' => 'card-1',
                        'pair_badge' => '44 + 63',
                        'title' => 'การ์ดอัปเดตใหม่',
                        'tagline' => 'ราบรื่นไม่สะดุด',
                        'summary' => 'คำอธิบายอัปเดตใหม่',
                        'highlights_text' => 'คุยกันเข้าใจง่าย',
                        'suitable_for' => 'คู่รักทุกวัย',
                        'image_path' => 'articles/tmp/card_new_1.jpg',
                        'numbers' => '44, 63',
                        'excluded_numbers' => '',
                    ],
                ],
            ]);

        $updateResponse->assertRedirect(route('admin.articles'));

        $article->refresh();
        $this->assertSame('บทความหลายรูปอัปเดตแล้ว', $article->title);
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
        $this->assertCount(1, $article->card_sections);
        $newCardPath = $article->card_sections[0]['image_path'];
        $this->assertNotEmpty($newCardPath);
        Storage::disk('public')->assertExists($newCardPath);
        Storage::disk('public')->assertMissing('articles/2026/edit-multi/card_old_1.jpg');
        Storage::disk('public')->assertMissing('articles/2026/edit-multi/card_old_2.jpg');

        // Delete article: hero cover + remaining card image must all be deleted
        $deleteResponse = $this
            ->withSession($this->managerSession($manager))
            ->delete(route('admin.articles.delete', $article));

        $deleteResponse->assertRedirect(route('admin.articles'));
        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
        Storage::disk('public')->assertMissing('articles/2026/edit-multi/hero.jpg');
        Storage::disk('public')->assertMissing($newCardPath);
    }

    public function test_admin_articles_list_displays_layout_badges(): void
    {
        $manager = $this->createManager('manager-list-badges');

        Article::create([
            'title' => 'Standard In List',
            'slug' => 'standard-in-list',
            'layout_type' => Article::LAYOUT_STANDARD,
            'content' => '<p>Body</p>',
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);

        Article::create([
            'title' => 'Multi Card In List',
            'slug' => 'multi-card-in-list',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'content' => '<p>Summary</p>',
            'card_sections' => [['title' => 'Card 1']],
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);

        $response = $this
            ->withSession($this->managerSession($manager))
            ->get(route('admin.articles'));

        $response->assertOk();
        $response->assertSee('1 รูป');
        $response->assertSee('หลายรูป');
    }
}
