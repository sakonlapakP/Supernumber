<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Services\FacebookPagePoster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublishScheduledArticlesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.line.channel_access_token', 'line-token');
        config()->set('services.line.group_id', 'group-default');
        config()->set('services.line.retry_sleep_ms', 0);

        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);
    }

    private function makeArticle(array $overrides = []): Article
    {
        return Article::create(array_merge([
            'title' => 'บทความทดสอบ',
            'slug' => 'test-scheduled-article',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => false,
            'is_auto_post' => true,
            'published_at' => now('Asia/Bangkok')->subMinutes(5),
        ], $overrides));
    }

    public function test_it_publishes_a_due_draft_and_sends_notifications(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->once()->andReturn(['success' => true]);
        });

        $article = $this->makeArticle();

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();

        $this->assertTrue((bool) $article->is_published);
        $this->assertNotNull($article->notified_at);

        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'article_published',
            'status' => 'sent',
            'notifiable_id' => $article->id,
        ]);
    }

    public function test_it_skips_articles_scheduled_in_the_future(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->never();
        });

        $article = $this->makeArticle(['published_at' => now('Asia/Bangkok')->addDay()]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();

        $this->assertFalse((bool) $article->is_published);
        $this->assertNull($article->notified_at);
    }

    public function test_it_skips_articles_without_auto_post(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->never();
        });

        $article = $this->makeArticle(['is_auto_post' => false]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $this->assertNull($article->refresh()->notified_at);
    }

    public function test_it_does_not_reprocess_an_already_notified_article(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->never();
        });

        $article = $this->makeArticle([
            'is_published' => true,
            'notified_at' => now('Asia/Bangkok')->subHour(),
        ]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $this->assertSame(0, \App\Models\LineNotificationLog::query()->count());
    }

    public function test_facebook_failure_still_marks_article_as_notified(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->once()->andReturn([
                'success' => false,
                'error' => 'token expired',
            ]);
        });

        $article = $this->makeArticle();

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();

        $this->assertTrue((bool) $article->is_published);
        $this->assertNotNull($article->notified_at, 'A FB failure must not leave the article re-claimable forever');

        $log = \App\Models\LineNotificationLog::query()->firstOrFail();
        $this->assertStringContainsString('ไม่สำเร็จ', (string) $log->message_preview);
        $this->assertStringContainsString('token expired', (string) $log->message_preview);
    }

    public function test_it_auto_broadcasts_to_line_oa_only_when_is_auto_line_broadcast_is_enabled(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->once()->andReturn(['success' => true]);
        });

        $article = $this->makeArticle([
            'slug' => 'scheduled-with-broadcast',
            'is_auto_post' => true,
            'is_auto_line_broadcast' => true,
            'cover_image_square_path' => 'articles/2026/sample/cover.png',
        ]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();

        $this->assertTrue((bool) $article->is_published);
        $this->assertNotNull($article->notified_at);
        $this->assertTrue((bool) $article->is_line_broadcasted);

        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'article_broadcast',
            'destination_id' => 'broadcast',
            'status' => 'sent',
            'notifiable_id' => $article->id,
        ]);

        $adminLog = \App\Models\LineNotificationLog::query()
            ->where('event_type', 'article_published')
            ->firstOrFail();
        $this->assertStringContainsString('Broadcast LINE OA: สำเร็จ', (string) $adminLog->message_preview);

        // Running scheduler again must not broadcast a second time
        $this->artisan('articles:publish-scheduled')->assertExitCode(0);
        $this->assertSame(
            1,
            \App\Models\LineNotificationLog::query()->where('event_type', 'article_broadcast')->count()
        );
    }

    public function test_it_does_not_broadcast_when_is_auto_line_broadcast_is_false(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->once()->andReturn(['success' => true]);
        });

        $article = $this->makeArticle([
            'slug' => 'scheduled-without-broadcast',
            'is_auto_post' => true,
            'is_auto_line_broadcast' => false,
        ]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();

        $this->assertTrue((bool) $article->is_published);
        $this->assertFalse((bool) $article->is_line_broadcasted);
        $this->assertDatabaseMissing('line_notification_logs', [
            'event_type' => 'article_broadcast',
            'notifiable_id' => $article->id,
        ]);
    }

    public function test_it_publishes_and_broadcasts_when_only_is_auto_line_broadcast_is_enabled(): void
    {
        $this->mock(FacebookPagePoster::class, function ($mock) {
            $mock->shouldReceive('postArticle')->never();
        });

        $article = $this->makeArticle([
            'slug' => 'scheduled-broadcast-only',
            'is_auto_post' => false,
            'is_auto_line_broadcast' => true,
        ]);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        $article->refresh();

        $this->assertTrue((bool) $article->is_published);
        $this->assertTrue((bool) $article->is_line_broadcasted);
        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'article_broadcast',
            'destination_id' => 'broadcast',
            'status' => 'sent',
            'notifiable_id' => $article->id,
        ]);
    }
}
