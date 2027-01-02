<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\LineNotificationLog;
use App\Models\LotteryResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CronScheduleRunEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function fakeCompleteGloAndLine(string $drawDate = '2026-12-01'): void
    {
        Storage::fake('public');

        config()->set('services.line.channel_access_token', 'line-token');
        config()->set('services.line.group_id', 'group-default');
        config()->set('services.line.groups.admin', 'U-admin-line-official');
        config()->set('services.line.retry_times', 1);
        config()->set('services.line.retry_sleep_ms', 0);

        Http::fake([
            'https://www.glo.or.th/api/lottery/getLatestLottery*' => Http::response([
                'statusCode' => 200,
                'status' => true,
                'response' => [
                    'date' => $drawDate,
                    'data' => [
                        'first' => ['number' => [['round' => 1, 'value' => '272375']]],
                        'last3f' => ['number' => [['round' => 1, 'value' => '276'], ['round' => 2, 'value' => '866']]],
                        'last3b' => ['number' => [['round' => 1, 'value' => '417'], ['round' => 2, 'value' => '792']]],
                        'last2' => ['number' => [['round' => 1, 'value' => '83']]],
                    ],
                ],
            ], 200),
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);
    }

    public function test_it_rejects_an_invalid_secret(): void
    {
        config(['app.cron_secret' => 'top-secret']);

        $this->get('/cron/schedule-run/wrong-secret')->assertStatus(403);
    }

    public function test_it_rejects_when_no_secret_is_configured(): void
    {
        config(['app.cron_secret' => '']);

        $this->get('/cron/schedule-run/anything')->assertStatus(403);
    }

    public function test_it_runs_the_scheduler_with_a_valid_secret(): void
    {
        Http::fake();
        config(['app.cron_secret' => 'top-secret']);

        $this->get('/cron/schedule-run/top-secret')
            ->assertOk()
            ->assertJson(['status' => 'success'])
            ->assertJsonStructure(['status', 'output', 'storage_link_ok', 'server_time']);
    }

    public function test_schedule_run_executes_lottery_fetch_in_process_and_notifies(): void
    {
        config(['app.cron_secret' => 'top-secret']);
        $this->fakeCompleteGloAndLine('2026-12-01');

        // Retry day at 17:30 Bangkok time — due for lottery:fetch-latest (everyFiveMinutes between 15:45-18:10)
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 17, 30, 0, 'Asia/Bangkok'));

        $this->get('/cron/schedule-run/top-secret')
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('lottery_results', [
            'draw_date' => '2026-12-01',
            'is_complete' => true,
        ]);
        $this->assertDatabaseHas('articles', [
            'slug' => 'thai-goverment-lottery-202612first',
            'is_published' => true,
            'is_line_broadcasted' => true,
        ]);
        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'lottery_completed',
            'destination_id' => 'group-default',
            'status' => LineNotificationLog::STATUS_SENT,
        ]);
        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'article_broadcast',
            'destination_id' => 'broadcast',
            'status' => LineNotificationLog::STATUS_SENT,
        ]);
        $this->assertDatabaseMissing('line_notification_logs', [
            'event_type' => 'admin_article_ready',
        ]);
    }

    public function test_cron_publish_endpoint_also_runs_scheduler_for_lottery_and_keeps_legacy_payload(): void
    {
        config(['app.cron_secret' => 'top-secret']);
        $this->fakeCompleteGloAndLine('2026-12-01');

        Carbon::setTestNow(Carbon::create(2026, 12, 2, 15, 45, 0, 'Asia/Bangkok'));

        $this->get('/cron/publish/top-secret')
            ->assertOk()
            ->assertJson(['status' => 'success'])
            ->assertJsonStructure([
                'status',
                'output',
                'line_configured',
                'line_token_set',
                'line_group_id_set',
                'pending_articles',
                'scheduled_future',
                'already_notified',
                'server_time',
            ]);

        $this->assertSame(1, LotteryResult::query()->where('draw_date', '2026-12-01')->where('is_complete', true)->count());
        $this->assertSame(1, Article::query()->where('slug', 'thai-goverment-lottery-202612first')->where('is_published', true)->count());
        $this->assertSame(1, LineNotificationLog::query()->where('event_type', 'lottery_completed')->where('destination_id', 'group-default')->where('status', LineNotificationLog::STATUS_SENT)->count());
        $this->assertSame(0, LineNotificationLog::query()->where('event_type', 'admin_article_ready')->count());
    }
}
