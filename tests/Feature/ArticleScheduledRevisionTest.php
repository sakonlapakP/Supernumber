<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\ArticleRevision;
use App\Models\User;
use App\Services\FacebookPagePoster;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ArticleScheduledRevisionTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.line.channel_access_token', 'line-token');
        config()->set('services.line.group_id', 'group-default');
        config()->set('services.line.retry_sleep_ms', 0);

        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
        ]);

        $this->manager = User::factory()->create([
            'username' => 'manager-revisions-test',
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
            'admin_user_role' => $this->manager->role,
        ];
    }

    public function test_manager_can_schedule_revision_preview_it_and_see_it_in_unified_table_and_edit_page(): void
    {
        $article = Article::query()->create([
            'title' => 'บทความวาเลนไทน์ฉบับเดิม 2027',
            'slug' => 'valentine-lucky-numbers',
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'สรุปเดิม',
            'content' => '<p>เนื้อหาเดิมปี 2027</p>',
            'is_published' => true,
            'published_at' => Carbon::create(2027, 2, 14, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        ArticlePlan::query()->create([
            'publish_date' => '2028-02-14',
            'publish_time' => '09:00',
            'type' => 'วันสำคัญ',
            'topic' => 'วันวาเลนไทน์',
            'status' => 'todo',
            'article_id' => null,
        ]);

        $storeResponse = $this->withSession($this->managerSession())
            ->post(route('admin.articles.revisions.store', $article), [
                'scheduled_at' => '2028-02-14T09:00',
                'change_note' => 'ฉบับอัปเดตวันวาเลนไทน์ 2028 • 5 การ์ดคู่เลขความรัก',
                'is_auto_post' => '1',
                'layout_type' => Article::LAYOUT_MULTI_CARD,
                'title' => 'เคล็ด(ไม่ลับ) รักรุ่งพุ่งกระฉูด 2028',
                'excerpt' => 'สรุปใหม่ปี 2028',
                'content_multi' => '<p>บทสรุปเพิ่มเติม</p>',
                'card_sections' => [
                    [
                        'id' => 'pair-24-42',
                        'pair_badge' => '24 / 42',
                        'title' => '24 / 42 หมั่นเติมความรักอยู่เสมอ',
                        'tagline' => 'วาจาอ่อนหวาน',
                        'summary' => 'คำอธิบายคู่เลข 24/42',
                        'highlights_text' => "วาจาอ่อนหวาน\nเมตตามหานิยม",
                        'suitable_for' => 'คู่รักและคนโสด',
                        'numbers' => '24, 42',
                        'excluded_numbers' => '0, 7',
                    ],
                ],
            ]);

        $storeResponse->assertRedirect(route('admin.articles.edit', $article));

        $revision = ArticleRevision::query()->firstOrFail();
        $this->assertSame($article->id, $revision->article_id);
        $this->assertSame(ArticleRevision::STATUS_PENDING, $revision->status);
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $revision->layout_type);

        // Live article remains untouched before scheduled time
        $article->refresh();
        $this->assertSame('บทความวาเลนไทน์ฉบับเดิม 2027', $article->title);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->layout_type);

        // Edit page displays pending revision alert banner and history table
        $editResponse = $this->withSession($this->managerSession())
            ->get(route('admin.articles.edit', $article));
        $editResponse->assertOk();
        $editResponse->assertSee('มีคิวอัปเดตบทความรอเขียนทับ URL เดิม');
        $editResponse->assertSee('เคล็ด(ไม่ลับ) รักรุ่งพุ่งกระฉูด 2028');
        $editResponse->assertSee('คิวและประวัติการอัปเดตลง URL เดิม');

        // Unified Admin Table for 2028 merges the revision into the Feb 14 Valentine plan row cleanly
        $listResponse = $this->withSession($this->managerSession())
            ->get(route('admin.articles', ['plan_year' => 2028]));
        $listResponse->assertOk();
        $listResponse->assertSee('รออัปเดต URL เดิม');
        $listResponse->assertSee('ทับ URL เดิม: /articles/valentine-lucky-numbers');
        $listResponse->assertSee('เคล็ด(ไม่ลับ) รักรุ่งพุ่งกระฉูด 2028');

        // Preview route shows how the updated URL will look without mutating DB
        $previewResponse = $this->withSession($this->managerSession())
            ->get(route('admin.article-revisions.preview', $revision));
        $previewResponse->assertOk();
        $previewResponse->assertSee('ตัวอย่างฉบับอัปเดตล่วงหน้า');
        $previewResponse->assertSee('เคล็ด(ไม่ลับ) รักรุ่งพุ่งกระฉูด 2028');
        $previewResponse->assertSee('ฉบับอัปเดตวันวาเลนไทน์ 2028 • 5 การ์ดคู่เลขความรัก');
    }

    public function test_scheduler_applies_due_revision_onto_same_url_upgrades_layout_and_notifies(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->once()->andReturn(['success' => true]);
        });

        $article = Article::query()->create([
            'title' => 'บทความวาเลนไทน์เดิม',
            'slug' => 'valentine-lucky-numbers',
            'layout_type' => Article::LAYOUT_STANDARD,
            'content' => '<p>เนื้อหาเดิม</p>',
            'is_published' => true,
            'is_auto_post' => true,
            'published_at' => now('Asia/Bangkok')->subYear(),
            'notified_at' => now('Asia/Bangkok')->subYear(),
        ]);

        $revision = ArticleRevision::query()->create([
            'article_id' => $article->id,
            'status' => ArticleRevision::STATUS_PENDING,
            'scheduled_at' => now('Asia/Bangkok')->subMinutes(3),
            'is_auto_post' => true,
            'change_note' => 'ฉบับอัปเดต 2028',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'title' => 'บทความวาเลนไทน์โฉมใหม่ 2028',
            'excerpt' => 'สรุปโฉมใหม่',
            'content' => '<p>เนื้อหาโฉมใหม่</p>',
            'card_sections' => [
                [
                    'id' => 'pair-24-42',
                    'pair_badge' => '24 / 42',
                    'title' => '24 / 42 หมั่นเติมความรัก',
                    'tagline' => 'อ่อนหวาน',
                    'summary' => 'คำอธิบาย',
                    'highlights' => ['วาจาอ่อนหวาน'],
                    'suitable_for' => 'ทุกคน',
                    'numbers' => ['24', '42'],
                    'excluded_numbers' => ['0', '7'],
                ],
            ],
        ]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();
        $revision->refresh();

        // Same URL preserved, layout upgraded to multi_card, content updated
        $this->assertSame('valentine-lucky-numbers', $article->slug);
        $this->assertSame('บทความวาเลนไทน์โฉมใหม่ 2028', $article->title);
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
        $this->assertCount(1, $article->card_sections ?? []);
        $this->assertNotNull($article->content_updated_at);

        // Revision marked applied with rollback snapshot stored
        $this->assertSame(ArticleRevision::STATUS_APPLIED, $revision->status);
        $this->assertNotNull($revision->applied_at);
        $this->assertNotNull($revision->notified_at);
        $this->assertSame('บทความวาเลนไทน์เดิม', $revision->snapshot_before['title'] ?? null);
        $this->assertSame(Article::LAYOUT_STANDARD, $revision->snapshot_before['layout_type'] ?? null);

        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'article_updated',
            'status' => 'sent',
            'notifiable_id' => $article->id,
        ]);

        // Public page displays updated content & change note on the SAME URL
        $publicRes = $this->get(route('articles.show', 'valentine-lucky-numbers'));
        $publicRes->assertOk();
        $publicRes->assertSee('บทความวาเลนไทน์โฉมใหม่ 2028');
        $publicRes->assertSee('อัปเดตล่าสุด');
        $publicRes->assertSee('ฉบับอัปเดต 2028');

        // Rollback restores original standard article & keeps same URL
        $rollbackRes = $this->withSession($this->managerSession())
            ->post(route('admin.article-revisions.rollback', $revision));
        $rollbackRes->assertRedirect(route('admin.articles.edit', $article));

        $article->refresh();
        $revision->refresh();
        $this->assertSame('valentine-lucky-numbers', $article->slug);
        $this->assertSame('บทความวาเลนไทน์เดิม', $article->title);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->layout_type);
        $this->assertSame(ArticleRevision::STATUS_CANCELLED, $revision->status);
    }

    public function test_scheduler_skips_future_revisions(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->never();
        });

        $article = Article::query()->create([
            'title' => 'บทความเดิมยังไม่ถึงเวลาอัปเดต',
            'slug' => 'evergreen-future-test',
            'layout_type' => Article::LAYOUT_STANDARD,
            'content' => '<p>เดิม</p>',
            'is_published' => true,
            'published_at' => now('Asia/Bangkok')->subMonth(),
            'notified_at' => now('Asia/Bangkok')->subMonth(),
        ]);

        $revision = ArticleRevision::query()->create([
            'article_id' => $article->id,
            'status' => ArticleRevision::STATUS_PENDING,
            'scheduled_at' => now('Asia/Bangkok')->addDays(10),
            'is_auto_post' => true,
            'layout_type' => Article::LAYOUT_STANDARD,
            'title' => 'บทความอนาคต',
            'content' => '<p>อนาคต</p>',
        ]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $this->assertSame('บทความเดิมยังไม่ถึงเวลาอัปเดต', $article->refresh()->title);
        $this->assertSame(ArticleRevision::STATUS_PENDING, $revision->refresh()->status);
    }
}
