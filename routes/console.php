<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Window extends to 16:30 for the retry-day grace period; the command itself
// re-checks the window per day type and skips runs it doesn't need.
Schedule::command('lottery:fetch-latest')
    ->everyFiveMinutes()
    ->between('15:45', '16:30')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping();

Schedule::command('articles:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping();

// Re-deliver LINE messages whose immediate push failed (LINE API hiccup) so
// lottery/article announcements aren't silently lost.
Schedule::command('line:retry-failed')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Process MLM commissions at 00:05 on the 1st of each month (Bangkok time)
Schedule::command('commissions:process-monthly')
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping()
    ->runInBackground();
