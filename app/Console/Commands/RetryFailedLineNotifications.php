<?php

namespace App\Console\Commands;

use App\Models\LineNotificationLog;
use App\Services\LineNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class RetryFailedLineNotifications extends Command
{
    protected $signature = 'line:retry-failed
        {--hours=24 : Only retry logs created within this many hours}
        {--max-attempts=3 : Give up once a log has been attempted this many times}';

    protected $description = 'Retry LINE notification logs whose delivery failed';

    public function handle(LineNotifier $notifier): int
    {
        if (! Schema::hasTable('line_notification_logs')) {
            return self::SUCCESS;
        }

        $hours = max(1, (int) $this->option('hours'));
        $maxAttempts = max(1, (int) $this->option('max-attempts'));

        $logs = LineNotificationLog::query()
            ->where('status', LineNotificationLog::STATUS_FAILED)
            ->where('attempts', '<', $maxAttempts)
            ->where('created_at', '>=', now()->subHours($hours))
            ->orderBy('id')
            ->get();

        if ($logs->isEmpty()) {
            $this->info('No failed LINE notifications to retry.');
            return self::SUCCESS;
        }

        $delivered = 0;

        foreach ($logs as $log) {
            try {
                $notifier->deliverLog($log->id, (int) $log->attempts + 1);
                $delivered++;
            } catch (\Throwable $e) {
                // deliverLog already recorded the failure on the log row; the next
                // scheduled run retries it until max-attempts is reached.
                Log::warning('line:retry-failed delivery attempt failed.', [
                    'line_notification_log_id' => $log->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Retried {$logs->count()} failed LINE notification(s), {$delivered} delivered.");

        return self::SUCCESS;
    }
}
