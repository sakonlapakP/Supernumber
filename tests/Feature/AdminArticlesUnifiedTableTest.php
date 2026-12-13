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
}
