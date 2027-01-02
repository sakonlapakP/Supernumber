<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\LineNotificationLog;
use App\Models\LotteryResult;
use App\Models\PhoneNumber;
use App\Models\User;
use App\Services\FacebookPagePoster;
use App\Services\LineLotteryImageService;
use App\Services\LineLotteryNotifier;
use App\Services\LineNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FetchLatestLotteryCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lottery:fetch-latest {--force : Force sync even if not in window or already complete}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch the latest lottery results from GLO API and sync with database and articles';

    private const TZ = 'Asia/Bangkok';
    private const API_URL = 'https://www.glo.or.th/api/lottery/getLatestLottery';

    public function handle(): int
    {
        $now = Carbon::now(self::TZ);
        $targetDate = $this->resolveTargetDate($now);

        if (!$this->option('force') && !$this->isEligibleScheduleDate($now)) {
            $this->line(sprintf('Skipped: not a lottery date (%s).', $now->toDateString()));
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->isInScheduleWindow($now)) {
            $this->line(sprintf('Skipped: outside schedule window (%s).', $now->format('Y-m-d H:i:s T')));
            return self::SUCCESS;
        }

        $existing = LotteryResult::query()
            ->where('draw_date', $targetDate->toDateString())
            ->first();

        if (!$this->option('force') && $existing?->is_complete) {
            $this->line('Skipped: results for ' . $targetDate->toDateString() . ' are already complete.');
            return self::SUCCESS;
        }

        $this->info('Fetching latest lottery results...');

        try {
            // Bust GLO's 30-minute edge cache (max-age=1800) so newly published draws are fetched immediately.
            $apiUrl = self::API_URL . '?_t=' . $now->timestamp;
            $response = Http::retry(3, 2000)
                ->timeout(12)
                ->withHeaders([
                    'Cache-Control' => 'no-cache',
                    'Pragma' => 'no-cache',
                ])
                ->post($apiUrl);
            $payload = $response->json();

            [$sourceDateText, $sourceDate] = $this->extractDrawDate($payload);
            
            // If API provides a date, and it's close to our target (holiday shift), use API date
            if ($sourceDate && abs($sourceDate->diffInDays($targetDate)) <= 5) {
                // GLO can shift draw dates around holidays; store under the official API date when it is nearby.
                $targetDate = $sourceDate;
                
                // RE-CHECK existing record because targetDate changed
                $existing = LotteryResult::query()
                    ->where('draw_date', $targetDate->toDateString())
                    ->first();
            }

            $result = $existing ?? new LotteryResult(['draw_date' => $targetDate->toDateString()]);

            if ($sourceDate === null || $sourceDate->toDateString() !== $targetDate->toDateString()) {
                if (!$this->option('force')) {
                    // Handle Retry Day End Case (2nd, 17th, or Dec 31 at or after 18:00)
                    if ($this->isRetryDay($now) && $now->format('H:i') >= '18:00') {
                        $result->save(); // Ensure it exists in DB for logging
                        $this->handleRetryDayEnd($result, $targetDate, $now);
                    }

                    Log::info('FetchLatestLotteryCommand skipped: GLO API returned different draw date.', [
                        'target_date' => $targetDate->toDateString(),
                        'source_date_text' => $sourceDateText,
                        'checked_at' => $now->format('Y-m-d H:i:s T'),
                    ]);
                    $this->line('Skipped: API returned different date: ' . ($sourceDateText ?? 'null'));
                    return self::SUCCESS;
                }

                // --force: refuse to store data from a completely different period (> 5 days away)
                // This prevents May 16 data from being saved under June 1 when the API hasn't updated yet.
                // When sourceDate is null (empty API response) we still proceed so retry-day tracking works.
                if ($sourceDate !== null && abs($sourceDate->diffInDays($targetDate)) > 5) {
                    $this->warn(sprintf(
                        'Refused: API returned %s but target is %s — GLO API has not updated yet. Please try again later.',
                        $sourceDateText,
                        $targetDate->toDateString()
                    ));
                    return self::SUCCESS;
                }
            }

            $prizeRows = $this->extractPrizes($payload);
            $wasAlreadyComplete = (bool) ($existing?->is_complete);
            $isPayloadComplete = $this->isCompletePayload($prizeRows, $sourceDate, $targetDate);

            // Logic Protection: Don't downgrade a complete result to partial, EVEN WITH FORCE
            if ($wasAlreadyComplete && !$isPayloadComplete) {
                $this->warn("Skipped: Attempted to overwrite complete result with partial data.");
                return self::SUCCESS;
            }

            // Update Metadata
            $result->source_draw_date = $sourceDate?->toDateString();
            $result->source_draw_date_text = $sourceDateText;
            $result->source_payload = $payload;
            $result->fetched_at = now();
            $result->is_complete = $isPayloadComplete;
            $result->save();
            
            if (!empty($prizeRows)) {
                // Replace prizes atomically so a failure mid-loop can't leave the
                // result with a partially-deleted/half-written prize set on display.
                \Illuminate\Support\Facades\DB::transaction(function () use ($result, $prizeRows): void {
                    $result->prizes()->delete();
                    foreach ($prizeRows as $index => $row) {
                        $result->prizes()->create([
                            'position' => $index,
                            'prize_name' => $row['prize_name'],
                            'prize_number' => $row['prize_number'],
                        ]);
                    }
                });
            }

            $result->save();
            $this->info("Database updated for {$targetDate->toDateString()}");

            $article = $this->syncLotteryArticleCover($result, $now, $wasAlreadyComplete);

            if ($result->is_complete && !$wasAlreadyComplete) {
                try {
                    $lineLog = app(LineLotteryNotifier::class)->sendCompleted($result);

                    if ($lineLog === null) {
                        $lineNotifier = app(\App\Services\LineNotifier::class);
                        $reason = ! $lineNotifier->isConfigured('lottery')
                            ? 'ยังไม่ได้ตั้งค่า LINE_CHANNEL_ACCESS_TOKEN หรือ Group ID'
                            : 'ระบบข้ามการส่งแจ้งเตือน (ตรวจสอบ Log เพิ่มเติม)';
                        $this->warn("LINE: ไม่ได้ส่งแจ้งเตือน — {$reason}");
                    } elseif ($lineLog->status === LineNotificationLog::STATUS_SENT) {
                        $modeLabel = config('services.line.test_mode', false) ? ' [โหมดทดสอบ]' : '';
                        $this->info("LINE: ส่งแจ้งเตือนผลหวยสำเร็จ (ปลายทาง: {$lineLog->destination_id}{$modeLabel})");
                    } elseif ($lineLog->status === LineNotificationLog::STATUS_FAILED) {
                        $errorDetail = $lineLog->error_message ?: 'ไม่ทราบสาเหตุ';
                        $this->warn("LINE: ส่งแจ้งเตือนไม่สำเร็จ — {$errorDetail}");
                    } else {
                        $this->line("LINE: บันทึกคิวแจ้งเตือนแล้ว (สถานะ: {$lineLog->status})");
                    }
                } catch (\Throwable $e) {
                    Log::error("Failed to send lottery completion notifications: " . $e->getMessage());
                    $this->warn("LINE: ส่งแจ้งเตือนไม่สำเร็จ — {$e->getMessage()}");
                }

                $this->autoPostLotteryToFacebook($article);
                $this->autoBroadcastLotteryToLine($article);
            } elseif ($wasAlreadyComplete) {
                $this->line("LINE: ไม่ได้ส่งแจ้งเตือน — งวด {$targetDate->toDateString()} เคยบันทึกผลครบและแจ้งเตือนไปแล้ว (ระบบป้องกันส่งซ้ำ)");
            } else {
                $prizeCount = count($prizeRows);
                $this->line("LINE: ไม่ได้ส่งแจ้งเตือน — ผลรางวัลยังไม่ครบทั้ง 6 รางวัล (พบ {$prizeCount} รางวัล)");
            }

        } catch (\Throwable $e) {
            Log::error('FetchLatestLotteryCommand failed: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function resolveTargetDate(Carbon $now): Carbon
    {
        // Thailand's year-end draw (shifted from Jan 1) is typically held on Dec 30.
        if ($now->month === 12 && $now->day >= 28) {
            return $now->copy()->day(30)->startOfDay();
        }

        return $now->day >= 16
            ? $now->copy()->day(16)->startOfDay()
            : $now->copy()->day(1)->startOfDay();
    }

    private function isInScheduleWindow(Carbon $now): bool
    {
        $windowStart = $now->copy()->setTime(15, 45);
        // Normal draw days poll through 18:00 because GLO API frequently updates late
        // (especially on holiday-shifted draws). Retry days (2nd/17th/Dec 31) get a
        // grace period past 18:00 so the final "no data" alert still fires when the
        // cron tick lands at 18:01-18:10 instead of exactly 18:00.
        $windowEnd = $this->isRetryDay($now)
            ? $now->copy()->setTime(18, 10)
            : $now->copy()->setTime(18, 0);
        return $now->between($windowStart, $windowEnd);
    }

    private function isEligibleScheduleDate(Carbon $now): bool
    {
        if ($now->month === 12 && in_array($now->day, [30, 31], true)) {
            return true;
        }

        return in_array($now->day, [1, 16, 2, 17], true);
    }

    private function isRetryDay(Carbon $now): bool
    {
        return in_array($now->day, [2, 17], true)
            || ($now->month === 12 && $now->day === 31);
    }

    private function handleRetryDayEnd(LotteryResult $result, Carbon $targetDate, Carbon $now): void
    {
        // The grace window lets several 16:20+ runs reach this point — only the
        // first one may alert the group, the rest must stay silent.
        $alreadyNotified = LineNotificationLog::query()
            ->where('event_type', 'lottery_unavailable_after_retry')
            ->where('notifiable_type', $result->getMorphClass())
            ->where('notifiable_id', $result->id)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        try {
            app(LineLotteryNotifier::class)->sendUnavailableAfterRetryWindow($result, $targetDate, $now);
        } catch (\Throwable $e) {
            Log::error("FetchLatestLotteryCommand: Failed to send retry end notification: " . $e->getMessage());
        }
    }

    private function syncLotteryArticleCover(LotteryResult $result, Carbon $now, bool $wasAlreadyComplete = false): ?Article
    {
        $drawDate = Carbon::parse($result->source_draw_date ?? $result->draw_date);
        $monthTh = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        
        $thaiDateLabel = "{$drawDate->day} " . $monthTh[$drawDate->month] . " " . ($drawDate->year + 543);
        $articleName = "ตรวจหวยรัฐบาล งวดประจำวันที่ {$thaiDateLabel} ผลสลากกินแบ่งรัฐบาล";
        
        $targetSlug = LotteryResult::slugForDate($drawDate);

        $article = Article::query()->where('slug', $targetSlug)->first();

        // The lottery article is deterministic per draw so reruns update the same article and cover assets.
        // Build content with prizes for the test
        $content = "รายงานผลสลากกินแบ่งรัฐบาล งวดวันที่ {$drawDate->format('d/m/Y')}<br>";
        foreach ($result->prizes as $prize) {
            $content .= "{$prize->prize_name}: <strong>{$prize->prize_number}</strong><br>";
        }

        if (!$article) {
            $article = Article::create([
                'title' => $articleName,
                'slug' => $targetSlug,
                'content' => $content,
                'is_published' => true,
                'is_auto_post' => false,
                'published_at' => now(),
            ]);
        } else {
            // 🛡️ Protection: only refresh the auto-generated title/content.
            // If an admin (or the auto-gen flow) has customised the body we keep
            // their edits — the live prize table on the page is rendered from the
            // LotteryResult relation, not from this content field, so the displayed
            // results stay correct either way.
            $currentContent = trim((string) $article->content);
            $isAutoGeneratedContent = $currentContent === ''
                || Str::startsWith($currentContent, 'รายงานผลสลากกินแบ่งรัฐบาล');

            if ($isAutoGeneratedContent) {
                $article->title = $articleName;
                $article->content = $content;
            }

            $article->save();
        }

        $service = app(LineLotteryImageService::class);
        $pathBase = "articles/{$drawDate->year}/{$article->slug}";
        $disk = Storage::disk('public');

        // 1. Force-reload prizes to avoid stale relation cache after delete+recreate
        $result->load('prizes');

        $squareSvgFilename = "{$article->slug}_square.svg";
        $landscapeSvgFilename = "{$article->slug}_landscape.svg";
        $landscapeFullPath = "{$pathBase}/{$landscapeSvgFilename}";
        $pregenCoverPngPath = "{$pathBase}/{$article->slug}_cover.png";
        $pregenResultBlankPath = "{$pathBase}/{$article->slug}_result_blank.png";

        $hasPregenCoverPng = $disk->exists($pregenCoverPngPath);
        $hasPregenResultBlank = $disk->exists($pregenResultBlankPath);

        // Keep SVG generation as fallback asset when pre-rendered PNG templates are not present.
        $squareSvg = $service->generateSquareSvg($result);
        $disk->put("{$pathBase}/{$squareSvgFilename}", $squareSvg);

        if (! $hasPregenCoverPng && ! $disk->exists($landscapeFullPath)) {
            $landscapeSvg = $service->generateLandscapeSvg($result);
            $disk->put($landscapeFullPath, $landscapeSvg);
        }

        // 2. Render PNG result card (automatically stamps numbers onto {slug}_result_blank.png when available)
        $canRenderPng = extension_loaded('gd');
        $pngBinary = $canRenderPng ? $service->renderFallbackPng($result) : null;
        $pngPath = null;

        if ($pngBinary) {
            $pngPath = "{$pathBase}/{$article->slug}.png";
            $disk->put($pngPath, $pngBinary);
        }

        // 3. Assign cover paths:
        //    - Prefer pre-rendered Minimal PNG cover ({slug}_cover.png) and stamped PNG result ({slug}.png)
        //    - Protect any existing manual/premium .png path from being overwritten
        if (! Str::endsWith((string) $article->cover_image_square_path, '.png')) {
            $article->cover_image_square_path = ($hasPregenResultBlank && $pngPath !== null)
                ? $pngPath
                : "{$pathBase}/{$squareSvgFilename}";
        }
        if (! Str::endsWith((string) $article->cover_image_path, '.png')) {
            $article->cover_image_path = ($hasPregenResultBlank && $pngPath !== null)
                ? $pngPath
                : "{$pathBase}/{$squareSvgFilename}";
        }
        if (! Str::endsWith((string) $article->cover_image_landscape_path, '.png')) {
            $article->cover_image_landscape_path = $hasPregenCoverPng
                ? $pregenCoverPngPath
                : $landscapeFullPath;
        }

        $article->save();
        return $article;
    }

    private function autoPostLotteryToFacebook(?Article $article): void
    {
        if (! config('services.lottery.auto_post_facebook', true)) {
            $this->line('Facebook: ข้ามการโพสต์อัตโนมัติ (LOTTERY_AUTO_POST_FACEBOOK=false)');
            return;
        }

        if ($article === null) {
            return;
        }

        if ($article->notified_at !== null) {
            $this->line('Facebook: ข้ามการโพสต์ซ้ำ (บทความนี้เคยโพสต์ไปแล้ว)');
            return;
        }

        $landscapePath = (string) ($article->cover_image_landscape_path ?? '');
        $squarePath = (string) ($article->cover_image_square_path ?: $article->cover_image_path ?: '');
        $hasRasterCover = Str::endsWith(strtolower($landscapePath), ['.png', '.jpg', '.jpeg'])
            || Str::endsWith(strtolower($squarePath), ['.png', '.jpg', '.jpeg']);

        if (! $hasRasterCover) {
            $this->line('Facebook: ข้ามการโพสต์อัตโนมัติ (ยังไม่มีรูป PNG สำหรับแชร์ Facebook)');
            return;
        }

        try {
            $fbResult = app(FacebookPagePoster::class)->postArticle($article);

            if (($fbResult['success'] ?? false) === true) {
                $article->forceFill(['notified_at' => now(self::TZ)])->save();
                $postId = (string) ($fbResult['id'] ?? '-');
                $this->info("Facebook: โพสต์ผลหวยลงเพจอัตโนมัติสำเร็จ (Post ID: {$postId})");
            } else {
                $error = (string) ($fbResult['error'] ?? 'ไม่ทราบสาเหตุ');
                Log::warning("FetchLatestLotteryCommand: Auto Facebook post failed for article [{$article->id}]: {$error}");
                $this->warn("Facebook: โพสต์อัตโนมัติไม่สำเร็จ — {$error}");
            }
        } catch (\Throwable $e) {
            Log::error("FetchLatestLotteryCommand: Auto Facebook post exception for article [{$article->id}]: " . $e->getMessage());
            $this->warn("Facebook: โพสต์อัตโนมัติไม่สำเร็จ — {$e->getMessage()}");
        }
    }

    private function autoBroadcastLotteryToLine(?Article $article): void
    {
        if (! config('services.lottery.auto_line_broadcast', true)) {
            $this->line('LINE Broadcast: ข้ามการ Broadcast อัตโนมัติ (LOTTERY_AUTO_LINE_BROADCAST=false)');
            return;
        }

        if ($article === null) {
            return;
        }

        $hasBroadcastColumn = Schema::hasColumn('articles', 'is_line_broadcasted');
        if ($hasBroadcastColumn && (bool) $article->is_line_broadcasted) {
            $this->line('LINE Broadcast: ข้ามการ Broadcast ซ้ำ (บทความนี้เคย Broadcast ไปแล้ว)');
            return;
        }

        try {
            $broadcastResult = app(LineNotifier::class)->broadcastArticle($article);

            if (($broadcastResult['success'] ?? false) === true) {
                if ($hasBroadcastColumn) {
                    $article->forceFill(['is_line_broadcasted' => true])->save();
                }
                $this->info('LINE Broadcast: ส่งผลหวยไปยังผู้ติดตาม LINE OA อัตโนมัติสำเร็จ');
            } else {
                $error = (string) ($broadcastResult['error'] ?? 'ไม่ทราบสาเหตุ');
                Log::warning("FetchLatestLotteryCommand: Auto LINE broadcast failed for article [{$article->id}]: {$error}");
                $this->warn("LINE Broadcast: ส่งอัตโนมัติไม่สำเร็จ — {$error}");
            }
        } catch (\Throwable $e) {
            Log::error("FetchLatestLotteryCommand: Auto LINE broadcast exception for article [{$article->id}]: " . $e->getMessage());
            $this->warn("LINE Broadcast: ส่งอัตโนมัติไม่สำเร็จ — {$e->getMessage()}");
        }
    }

    private function extractDrawDate(array $payload): array
    {
        $candidate = data_get($payload, 'response.date') ?? data_get($payload, 'date');
        if ($candidate) {
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $candidate, $m)) {
                $year = (int) $m[3];
                if ($year > 2400) {
                    $year -= 543;
                }
                return [$candidate, Carbon::create($year, (int)$m[2], (int)$m[1], 0, 0, 0, self::TZ)];
            }
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $candidate, $m)) {
                return [$candidate, Carbon::create((int)$m[1], (int)$m[2], (int)$m[3], 0, 0, 0, self::TZ)];
            }
        }
        return [null, null];
    }

    private function extractPrizes(array $payload): array
    {
        $rows = [];
        $data = data_get($payload, 'response.data') ?? data_get($payload, 'data', []);
        $map = [
            'first' => 'รางวัลที่ 1', 
            'last3f' => 'เลขหน้า 3 ตัว', 
            'last3b' => 'เลขท้าย 3 ตัว', 
            'last2' => 'เลขท้าย 2 ตัว'
        ];

        foreach ($map as $key => $name) {
            $numbers = data_get($data, "{$key}.number", []);
            if (is_scalar($numbers)) $numbers = [$numbers];

            foreach ($numbers as $num) {
                $prizeNumber = is_array($num) ? data_get($num, 'value') : $num;
                if ($prizeNumber === null || $prizeNumber === '') {
                    continue;
                }

                $rows[] = [
                    'prize_name' => $name,
                    'prize_number' => (string) $prizeNumber,
                ];
            }
        }

        if (empty($rows)) {
            foreach ($data as $item) {
                if (is_array($item) && isset($item['name'], $item['number'])) {
                    $rows[] = [
                        'prize_name' => (string) $item['name'],
                        'prize_number' => (string) $item['number'],
                    ];
                }
            }
        }

        return $rows;
    }

    private function isCompletePayload(array $prizes, ?Carbon $source, Carbon $storage): bool
    {
        $counts = [];
        foreach ($prizes as $p) {
            $name = $p['prize_name'];
            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }

        // ">=" instead of "===": a duplicated row from the GLO payload must not
        // leave the draw stuck as incomplete (which would suppress all
        // notifications forever). Fewer rows than expected still means incomplete.
        return ($counts['รางวัลที่ 1'] ?? 0) >= 1
            && ($counts['เลขหน้า 3 ตัว'] ?? 0) >= 2
            && ($counts['เลขท้าย 3 ตัว'] ?? 0) >= 2
            && ($counts['เลขท้าย 2 ตัว'] ?? 0) >= 1;
    }
}
