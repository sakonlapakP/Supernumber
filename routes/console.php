<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run scheduled commands in-process via Schedule::call() + Artisan::call() so
// shared-hosting web cron (/cron/schedule-run & /cron/publish) never depends on
// proc_open() or PHP_BINARY pointing to CLI php instead of php-fpm/lsphp.

// Window extends to 16:30 for the retry-day grace period; the command itself
// re-checks the window per day type and skips runs it doesn't need.
Schedule::call(function (): void {
    Artisan::call('lottery:fetch-latest');
})
    ->name('lottery:fetch-latest')
    ->timezone('Asia/Bangkok')
    ->everyFiveMinutes()
    ->when(function (): bool {
        $now = \Illuminate\Support\Carbon::now('Asia/Bangkok');

        return $now->between(
            $now->copy()->setTime(15, 45, 0),
            $now->copy()->setTime(16, 30, 59)
        );
    })
    ->withoutOverlapping();

Schedule::call(function (): void {
    Artisan::call('articles:publish-scheduled');
})
    ->name('articles:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping();

// Re-deliver LINE messages whose immediate push failed (LINE API hiccup) so
// lottery/article announcements aren't silently lost.
Schedule::call(function (): void {
    Artisan::call('line:retry-failed');
})
    ->name('line:retry-failed')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Process MLM commissions at 00:05 on the 1st of each month (Bangkok time)
Schedule::call(function (): void {
    Artisan::call('commissions:process-monthly');
})
    ->name('commissions:process-monthly')
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping();
