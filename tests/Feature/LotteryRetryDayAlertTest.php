<?php

namespace Tests\Feature;

use App\Models\LineNotificationLog;
use App\Models\LotteryResult;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Covers the retry-day (2nd/17th) "no lottery data" alert: it must fire even
 * when the cron tick lands after 16:20 (grace window) and must never be sent
 * twice for the same draw.
 */
class LotteryRetryDayAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.line.channel_access_token', 'line-token');
        config()->set('services.line.group_id', 'group-default');
        config()->set('services.line.retry_times', 1);
        config()->set('services.line.retry_sleep_ms', 0);

        Http::fake([
            'https://www.glo.or.th/api/lottery/getLatestLottery' => Http::response([], 200),
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
        ]);
    }

    public function test_it_sends_the_unavailable_alert_when_cron_lands_after_1620_on_a_retry_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 4, 17, 16, 25, 0, 'Asia/Bangkok'));

        $this->artisan('lottery:fetch-latest')->assertExitCode(0);

        $this->assertDatabaseHas('lottery_results', ['draw_date' => '2026-04-16']);
        $this->assertSame(1, LineNotificationLog::query()
            ->where('event_type', 'lottery_unavailable_after_retry')
            ->count());
    }

    public function test_it_does_not_send_the_unavailable_alert_twice_for_the_same_draw(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 4, 17, 16, 21, 0, 'Asia/Bangkok'));
        $this->artisan('lottery:fetch-latest')->assertExitCode(0);

        Carbon::setTestNow(Carbon::create(2026, 4, 17, 16, 26, 0, 'Asia/Bangkok'));
        $this->artisan('lottery:fetch-latest')->assertExitCode(0);

        $this->assertSame(1, LineNotificationLog::query()
            ->where('event_type', 'lottery_unavailable_after_retry')
            ->count());
    }

    public function test_it_does_not_alert_before_1620_on_a_retry_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 4, 17, 16, 10, 0, 'Asia/Bangkok'));

        $this->artisan('lottery:fetch-latest')->assertExitCode(0);

        $this->assertSame(0, LineNotificationLog::query()
            ->where('event_type', 'lottery_unavailable_after_retry')
            ->count());
    }

    public function test_the_grace_window_does_not_extend_polling_on_normal_draw_days(): void
    {
        // Day 1 (not a retry day) at 16:25 must stay outside the window.
        Carbon::setTestNow(Carbon::create(2026, 4, 1, 16, 25, 0, 'Asia/Bangkok'));

        $this->artisan('lottery:fetch-latest')->assertExitCode(0);

        Http::assertNothingSent();
        $this->assertDatabaseMissing('lottery_results', ['draw_date' => '2026-04-01']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }
}
