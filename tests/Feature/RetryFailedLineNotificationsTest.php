<?php

namespace Tests\Feature;

use App\Models\LineNotificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RetryFailedLineNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.line.channel_access_token', 'line-token');
        config()->set('services.line.group_id', 'group-default');
        config()->set('services.line.retry_times', 1);
        config()->set('services.line.retry_sleep_ms', 0);
    }

    private function makeFailedLog(array $overrides = []): LineNotificationLog
    {
        $log = new LineNotificationLog();
        $log->forceFill(array_merge([
            'event_type' => 'lottery_completed',
            'destination_key' => 'lottery',
            'destination_id' => 'group-default',
            'status' => LineNotificationLog::STATUS_FAILED,
            'attempts' => 1,
            'message_preview' => 'ผลสลาก...',
            'request_payload' => [
                'to' => 'group-default',
                'messages' => [['type' => 'text', 'text' => 'ผลสลาก...']],
            ],
            'failed_at' => now(),
        ], $overrides));
        $log->save();

        return $log;
    }

    public function test_it_redelivers_a_failed_log_and_marks_it_sent(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
        ]);

        $log = $this->makeFailedLog();

        $this->artisan('line:retry-failed')->assertExitCode(0);

        $log->refresh();

        $this->assertSame(LineNotificationLog::STATUS_SENT, $log->status);
        $this->assertSame(2, (int) $log->attempts);
        Http::assertSentCount(1);
    }

    public function test_it_gives_up_after_max_attempts(): void
    {
        Http::fake();

        $log = $this->makeFailedLog(['attempts' => 3]);

        $this->artisan('line:retry-failed')->assertExitCode(0);

        $this->assertSame(LineNotificationLog::STATUS_FAILED, $log->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_it_ignores_logs_older_than_the_retry_window(): void
    {
        Http::fake();

        $log = $this->makeFailedLog();
        $log->timestamps = false;
        $log->forceFill(['created_at' => now()->subDays(2)])->save();

        $this->artisan('line:retry-failed')->assertExitCode(0);

        $this->assertSame(LineNotificationLog::STATUS_FAILED, $log->refresh()->status);
        Http::assertNothingSent();
    }

    public function test_a_failed_retry_keeps_the_log_failed_and_counts_the_attempt(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response(['message' => 'rate limited'], 429),
        ]);

        $log = $this->makeFailedLog();

        $this->artisan('line:retry-failed')->assertExitCode(0);

        $log->refresh();

        $this->assertSame(LineNotificationLog::STATUS_FAILED, $log->status);
        $this->assertSame(2, (int) $log->attempts);
    }
}
