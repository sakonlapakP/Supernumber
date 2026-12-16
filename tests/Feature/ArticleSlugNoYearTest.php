<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleSlugNoYearTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->create([
            'username' => 'manager-slug-test',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);
    }

    private function managerSession(): array
    {
        return [
            'admin_authenticated' => true,
            'admin_user_id' => $this->manager->id,
            'admin_user_name' => $this->manager->name,
            'admin_user_role' => User::ROLE_MANAGER,
        ];
    }

    public function test_strip_year_from_slug_removes_years_from_regular_articles_but_preserves_pair_numbers_and_lottery_slugs(): void
    {
        $this->assertSame('makha-bucha-day', Article::stripYearFromSlug('makha-bucha-day-2570'));
        $this->assertSame('christmas-stop-overthinking', Article::stripYearFromSlug('christmas-stop-overthinking-2026'));
        $this->assertSame('chinese-new-year-wealth-numbers-16-28-56', Article::stripYearFromSlug('chinese-new-year-wealth-numbers-16-28-56-2570'));
        $this->assertSame('new-year-blessings', Article::stripYearFromSlug('2570-new-year-blessings'));
        $this->assertSame('thai-goverment-lottery-202702second', Article::stripYearFromSlug('thai-goverment-lottery-202702second'));
    }

    public function test_admin_check_slug_and_store_strip_year_from_non_lottery_slug(): void
    {
        $checkResponse = $this->withSession($this->managerSession())
            ->postJson(route('admin.articles.check-slug'), [
                'slug' => 'february-love-charm-lucky-numbers-2570',
            ]);

        $checkResponse->assertOk()
            ->assertJson([
                'exists' => false,
                'slug' => 'february-love-charm-lucky-numbers',
            ]);

        $storeResponse = $this->withSession($this->managerSession())
            ->post(route('admin.articles.store'), [
                'title' => 'วันมาฆบูชา 2570 ทำบุญเสริมสิริมงคล',
                'slug' => 'makha-bucha-day-2570',
                'layout_type' => Article::LAYOUT_STANDARD,
                'content' => '<p>เนื้อหาทดสอบบทความวันมาฆบูชา</p>',
                'is_published' => false,
            ]);

        $storeResponse->assertRedirect();

        $this->assertDatabaseHas('articles', [
            'slug' => 'makha-bucha-day',
        ]);
        $this->assertDatabaseMissing('articles', [
            'slug' => 'makha-bucha-day-2570',
        ]);
    }

    public function test_cleanup_migration_removes_year_from_existing_non_lottery_articles_only(): void
    {
        $holiday = Article::create([
            'title' => 'วันเทศกาลทดสอบ 2570',
            'slug' => 'evergreen-holiday-test-2570',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => false,
        ]);

        $lottery = Article::create([
            'title' => 'ผลสลากกินแบ่งรัฐบาล งวด 16 กุมภาพันธ์ 2570',
            'slug' => 'thai-goverment-lottery-202702second',
            'content' => '<p>ผลสลาก</p>',
            'is_published' => true,
        ]);

        $migration = require database_path('migrations/2026_12_14_190000_remove_year_from_article_slugs.php');
        $migration->up();

        $this->assertSame('evergreen-holiday-test', $holiday->fresh()->slug);
        $this->assertSame('thai-goverment-lottery-202702second', $lottery->fresh()->slug);
    }
}
