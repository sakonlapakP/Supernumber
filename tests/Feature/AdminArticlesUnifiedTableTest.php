<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminArticlesUnifiedTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sees_single_unified_table_merging_plans_and_articles_with_undated_section(): void
    {
        $manager = User::factory()->create([
            'username' => 'manager-unified-table',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        // 1. Linked plan + article (scheduled auto-post in future -> should show "รอเผยแพร่")
        $linkedArticle = Article::query()->create([
            'title' => 'บทความผูกแผนวันสำคัญ 2570',
            'slug' => 'linked-holiday-2570',
            'excerpt' => 'สรุปบทความ',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => false,
            'is_auto_post' => true,
            'published_at' => Carbon::create(2027, 7, 28, 9, 0, 0, 'Asia/Bangkok'),
            'cover_image_landscape_path' => 'articles/2027/linked/cover.png',
        ]);

        ArticlePlan::query()->create([
            'publish_date' => '2027-07-28',
            'publish_time' => '09:00',
            'type' => 'วันสำคัญ',
            'topic' => 'แผนวันเฉลิมพระชนมพรรษา',
            'status' => 'done',
            'article_id' => $linkedArticle->id,
        ]);

        // 2. Plan-only row (no article yet)
        ArticlePlan::query()->create([
            'publish_date' => '2027-07-29',
            'publish_time' => '09:00',
            'type' => 'วันสำคัญ',
            'topic' => 'วันอาสาฬหบูชา 2570',
            'status' => 'todo',
            'article_id' => null,
        ]);

        // 3. Standalone dated article in same year (not linked to a plan)
        Article::query()->create([
            'title' => 'บทความนอกแผนกรกฎาคม',
            'slug' => 'standalone-july-2570',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
            'published_at' => Carbon::create(2027, 7, 15, 10, 30, 0, 'Asia/Bangkok'),
        ]);

        // 4. Undated article (published_at = null)
        Article::query()->create([
            'title' => 'บทความร่างยังไม่กำหนดวัน',
            'slug' => 'undated-draft-article',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => false,
            'published_at' => null,
        ]);

        $response = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $manager->id,
                'admin_user_name' => $manager->name,
                'admin_user_role' => $manager->role,
            ])
            ->get(route('admin.articles', ['plan_year' => 2027]));

        $response->assertOk();

        // Single unified table rendered, duplicate bottom table omitted
        $response->assertSee('id="unified-articles-table"', false);
        $response->assertDontSee('class="admin-card article-admin-card"', false);

        // Table view is default (active tab, calendar hidden, timeline removed)
        $response->assertSee('class="view-tab active" data-view="table"', false);
        $response->assertSee('<div class="planning-view" data-view="calendar" hidden>', false);
        $response->assertDontSee('data-view="timeline"', false);

        // Linked plan + article appears once with both title and plan topic next to time (without "แผนงาน:" prefix)
        $response->assertSee('บทความผูกแผนวันสำคัญ 2570');
        $response->assertSee('linked-holiday-2570');
        $response->assertSee('แผนวันเฉลิมพระชนมพรรษา');
        $response->assertDontSee('แผนงาน: แผนวันเฉลิมพระชนมพรรษา');
        $this->assertSame(1, substr_count($response->getContent(), '<div class="admin-muted unified-article-slug">linked-holiday-2570</div>'));

        // Plan-only row appears cleanly with subtle empty cover frame (no duplicate text or "ยังไม่ได้สร้างบทความ")
        $response->assertSee('วันอาสาฬหบูชา 2570');
        $response->assertDontSee('ยังไม่ได้สร้างบทความ');
        $response->assertSee('class="unified-cover-placeholder"', false);

        // Standalone dated article appears in July
        $response->assertSee('บทความนอกแผนกรกฎาคม');
        $response->assertSee('บทความนอกแผน');

        // Undated article appears in top undated section
        $response->assertSee('ยังไม่กำหนดวันเผยแพร่');
        $response->assertSee('บทความร่างยังไม่กำหนดวัน');

        // Actions are consolidated into clean row-action-dropdown menus
        $response->assertSee('class="row-action-dropdown"', false);
        $response->assertSee('แก้ไขบทความ');
        $response->assertSee('ลบบทความ');
        $response->assertSee('เขียนบทความ');
        $response->assertSee('ลบแผนงาน');

        // Future auto-post article shows formal "รอเผยแพร่" status; future plan-only omits "วางแผน" badge
        $response->assertSee('รอเผยแพร่');
        $response->assertDontSee('plan-status-cell--todo', false);

        // Status filter is simplified to core lifecycle states (no legacy clutter)
        $response->assertDontSee('<option value="in_progress">', false);
        $response->assertDontSee('<option value="blocked">', false);
        $response->assertDontSee('<option value="cancelled">', false);
        $response->assertSee('<option value="todo">', false);
        $response->assertSee('<option value="overdue">', false);
    }

    public function test_non_manager_admin_still_sees_standard_articles_table(): void
    {
        Article::query()->delete();

        $admin = User::factory()->create([
            'username' => 'admin-standard-table',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        Article::query()->create([
            'title' => 'บทความสำหรับแอดมินทั่วไป',
            'slug' => 'admin-visible-article',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
        ]);

        $response = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $admin->id,
                'admin_user_name' => $admin->name,
                'admin_user_role' => $admin->role,
            ])
            ->get(route('admin.articles'));

        $response->assertOk();
        $response->assertDontSee('id="unified-articles-table"', false);
        $response->assertSee('class="admin-card article-admin-card"', false);
        $response->assertSee('บทความสำหรับแอดมินทั่วไป');
    }

    public function test_lottery_plan_row_displays_pregenerated_landscape_svg_cover(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $manager = User::factory()->create([
            'username' => 'manager-lottery-cover',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        ArticlePlan::query()->create([
            'publish_date' => '2027-01-02',
            'publish_time' => '09:00',
            'type' => 'หวย',
            'topic' => 'คอนเทนต์หวย',
            'is_lottery' => true,
            'status' => 'todo',
        ]);

        $path = 'articles/2027/thai-goverment-lottery-202701first/thai-goverment-lottery-202701first_landscape.svg';
        \Illuminate\Support\Facades\Storage::disk('public')->put($path, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $response = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $manager->id,
                'admin_user_name' => $manager->name,
                'admin_user_role' => $manager->role,
            ])
            ->get(route('admin.articles', ['plan_year' => 2027]));

        $response->assertOk();
        $response->assertSee($path, false);
    }

    public function test_lottery_plan_row_prefers_pregenerated_cover_png_over_landscape_svg(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $manager = User::factory()->create([
            'username' => 'manager-lottery-png-cover',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        ArticlePlan::query()->create([
            'publish_date' => '2026-12-17',
            'publish_time' => '09:00',
            'type' => 'หวย',
            'topic' => 'คอนเทนต์หวย',
            'is_lottery' => true,
            'status' => 'todo',
        ]);

        $pngPath = 'articles/2026/thai-goverment-lottery-202612second/thai-goverment-lottery-202612second_cover.png';
        $svgPath = 'articles/2026/thai-goverment-lottery-202612second/thai-goverment-lottery-202612second_landscape.svg';
        \Illuminate\Support\Facades\Storage::disk('public')->put($pngPath, 'fake-png-bytes');
        \Illuminate\Support\Facades\Storage::disk('public')->put($svgPath, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $response = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $manager->id,
                'admin_user_name' => $manager->name,
                'admin_user_role' => $manager->role,
            ])
            ->get(route('admin.articles', ['plan_year' => 2026]));

        $response->assertOk();
        $response->assertSee($pngPath, false);
        $response->assertDontSee($svgPath, false);
    }

    public function test_scheduled_and_published_articles_show_auto_share_channel_badges(): void
    {
        $manager = User::factory()->create([
            'username' => 'manager-auto-share-badges',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        // 1. Scheduled with auto-post + auto LINE OA broadcast enabled
        Article::query()->create([
            'title' => 'บทความรอเผยแพร่พร้อมแชร์อัตโนมัติ',
            'slug' => 'scheduled-auto-post-on',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => false,
            'is_auto_post' => true,
            'is_auto_line_broadcast' => true,
            'published_at' => Carbon::create(2027, 8, 10, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        // 2. Scheduled website-only (auto-post disabled)
        Article::query()->create([
            'title' => 'บทความรอเผยแพร่เฉพาะเว็บ',
            'slug' => 'scheduled-auto-post-off',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
            'is_auto_post' => false,
            'is_auto_line_broadcast' => false,
            'published_at' => Carbon::create(2027, 8, 11, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        // 3. Published in the past with notified_at & is_line_broadcasted
        Article::query()->create([
            'title' => 'บทความเผยแพร่แล้วและแจ้งแชร์แล้ว',
            'slug' => 'published-notified-broadcasted',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
            'is_auto_post' => true,
            'is_line_broadcasted' => true,
            'notified_at' => Carbon::create(2026, 8, 1, 9, 1, 0, 'Asia/Bangkok'),
            'published_at' => Carbon::create(2026, 8, 1, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        // 4. Published in the past without broadcast yet
        Article::query()->create([
            'title' => 'บทความเผยแพร่แล้วแต่ยังไม่ Broadcast',
            'slug' => 'published-not-broadcasted',
            'excerpt' => 'สรุป',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
            'is_auto_post' => true,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2026, 8, 2, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        $session = [
            'admin_authenticated' => true,
            'admin_user_id' => $manager->id,
            'admin_user_name' => $manager->name,
            'admin_user_role' => $manager->role,
        ];

        $scheduledResponse = $this
            ->withSession($session)
            ->get(route('admin.articles', ['plan_year' => 2027]));

        $scheduledResponse->assertOk();
        $scheduledResponse->assertSee('FB + LINE กลุ่ม: เปิด');
        $scheduledResponse->assertSee('FB + LINE กลุ่ม: ปิด');
        $scheduledResponse->assertSee('Broadcast OA: เปิด');
        $scheduledResponse->assertSee('Broadcast OA: ปิด');

        $publishedResponse = $this
            ->withSession($session)
            ->get(route('admin.articles', ['plan_year' => 2026]));

        $publishedResponse->assertOk();
        $publishedResponse->assertSee('แจ้งแชร์แล้ว');
        $publishedResponse->assertSee('Broadcast OA: ส่งแล้ว');
        $publishedResponse->assertSee('Broadcast OA: ยังไม่ส่ง');
    }

    public function test_manager_can_toggle_auto_line_broadcast_when_creating_and_updating_article(): void
    {
        $manager = User::factory()->create([
            'username' => 'manager-toggle-broadcast',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $session = [
            'admin_authenticated' => true,
            'admin_user_id' => $manager->id,
            'admin_user_name' => $manager->name,
            'admin_user_role' => $manager->role,
        ];

        $this->withSession($session)
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'บทความทดสอบตั้งค่า Broadcast',
                'slug' => 'article-broadcast-toggle-test',
                'content' => '<p>เนื้อหาทดสอบ</p>',
                'is_published' => '1',
                'is_auto_post' => '1',
                'is_auto_line_broadcast' => '1',
                'published_at' => '2027-09-01T09:00',
            ])
            ->assertRedirect(route('admin.articles'));

        $article = Article::query()->where('slug', 'article-broadcast-toggle-test')->firstOrFail();
        $this->assertTrue((bool) $article->is_auto_line_broadcast);
        $this->assertTrue((bool) $article->is_auto_post);

        $this->withSession($session)
            ->post(route('admin.articles.update', $article), [
                'title' => 'บทความทดสอบตั้งค่า Broadcast',
                'slug' => 'article-broadcast-toggle-test',
                'content' => '<p>เนื้อหาทดสอบอัปเดต</p>',
                'is_published' => '1',
                'is_auto_post' => '1',
                'is_auto_line_broadcast' => '0',
                'published_at' => '2027-09-01T09:00',
            ])
            ->assertRedirect(route('admin.articles'));

        $this->assertFalse((bool) $article->refresh()->is_auto_line_broadcast);
    }
}
