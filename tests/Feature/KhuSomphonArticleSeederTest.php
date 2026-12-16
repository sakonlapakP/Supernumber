<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use App\Models\User;
use Database\Seeders\KhuSomphonArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KhuSomphonArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_khu_somphon_article_is_seeded_as_multi_card_and_renders_all_four_pairs(): void
    {
        $article = Article::query()
            ->where('slug', KhuSomphonArticleSeeder::SLUG)
            ->firstOrFail();

        $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
        $this->assertTrue($article->isMultiCard());
        $this->assertCount(4, $article->card_sections);

        $badges = collect($article->card_sections)->pluck('pair_badge')->all();
        $this->assertSame(['35 / 53', '16 / 61', '28 / 82', '47 / 74'], $badges);

        // Seed 1 active available number per pair to verify live dynamic tabs
        foreach (['0645355324', '0645166146', '0645288214', '0645477415'] as $phone) {
            PhoneNumber::create([
                'phone_number' => $phone,
                'network_code' => PhoneNumber::NETWORK_TRUE_DTAC,
                'service_type' => PhoneNumber::SERVICE_TYPE_PREPAID,
                'plan_name' => 'เบอร์เติมเงิน',
                'sale_price' => 2990,
                'status' => PhoneNumber::STATUS_ACTIVE,
            ]);
        }

        $publicResponse = $this->get(route('articles.show', $article->slug));
        $publicResponse->assertOk();
        $publicResponse->assertSee('35 / 53 คู่สมพลในเรื่องการคุมคน');
        $publicResponse->assertSee('16 / 61 เหมาะกับคนที่เก็บเงินไม่อยู่');
        $publicResponse->assertSee('28 / 82 คู่สมพลเงินก้อนใหญ่');
        $publicResponse->assertSee('47 / 74 คู่สมพลความอดทนและวาจาหนักแน่น');
        $publicResponse->assertSee('เบอร์มงคลคู่สมพลพร้อมจองทั้งหมด');
        $publicResponse->assertSee('0645355324');
        $publicResponse->assertSee('0645166146');
        $publicResponse->assertSee('0645288214');
        $publicResponse->assertSee('0645477415');
        $publicResponse->assertDontSee('class="mc-story-card__pair-tag"', false);
        $publicResponse->assertDontSee('id="mc-more-numbers-link"', false);
        $publicResponse->assertDontSee('data-mc-pair-filter="all"', false);
        $publicResponse->assertSee('data-mc-pair-filter="pair-35-53"', false);
        $this->assertSame(1, substr_count($publicResponse->getContent(), 'class="home-card-grid"'));

        // Verify admin edit page opens in locked multi_card mode
        $manager = User::factory()->create([
            'username' => 'manager-khu-somphon',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $editResponse = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $manager->id,
                'admin_user_name' => $manager->name,
                'admin_user_role' => $manager->role,
            ])
            ->get(route('admin.articles.edit', $article));

        $editResponse->assertOk();
        $editResponse->assertSee('data-locked-layout="multi_card"', false);
        $editResponse->assertSee('id="multi-card-editor"', false);
        $editResponse->assertDontSee('name="layout_type"', false);
    }

    public function test_seeder_syncs_all_five_images_to_public_storage_disk(): void
    {
        Storage::fake('public');

        (new KhuSomphonArticleSeeder())->syncImagesToPublicDisk();

        Storage::disk('public')->assertExists(KhuSomphonArticleSeeder::COVER_LANDSCAPE_PATH);
        Storage::disk('public')->assertExists(KhuSomphonArticleSeeder::CARD_35_53_PATH);
        Storage::disk('public')->assertExists(KhuSomphonArticleSeeder::CARD_16_61_PATH);
        Storage::disk('public')->assertExists(KhuSomphonArticleSeeder::CARD_28_82_PATH);
        Storage::disk('public')->assertExists(KhuSomphonArticleSeeder::CARD_47_74_PATH);
    }
}
