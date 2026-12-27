<?php

namespace App\Services;

use App\Models\Article;
use App\Models\LotteryResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class InstagramPoster
{
    private const GRAPH_API_BASE = 'https://graph.facebook.com/v19.0';
    private const MAX_CAROUSEL_ITEMS = 10;
    private const CONTAINER_POLL_ATTEMPTS = 5;
    private const CONTAINER_POLL_SLEEP_SECONDS = 2;

    private const THAI_MONTHS = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];

    /**
     * โพสต์บทความไปยังบัญชี Instagram Business ผ่าน Instagram Graph API
     * รองรับทั้งโพสต์รูปเดี่ยว (1:1) และ Carousel หลายรูป (multi_card สูงสุด 10 รูป)
     *
     * @return array{success: bool, id?: ?string, error?: string, post_type?: string, photo_count?: int, testing?: bool}
     */
    public function postArticle(Article $article, ?string $manualImageUrl = null): array
    {
        $igUserId = trim((string) config('services.instagram.business_account_id', ''));
        $accessToken = trim((string) config('services.instagram.access_token', ''));
        if ($accessToken === '') {
            $accessToken = trim((string) config('services.facebook.page_access_token', ''));
        }

        // ป้องกันการโพสต์ Instagram จริงจากเครื่อง Local
        if (app()->isLocal() && ! app()->runningUnitTests()) {
            Log::info('IG Post: Bypassing real post because environment is local development.');

            return ['success' => true, 'id' => 'local-ig-test-id', 'testing' => true];
        }

        if ($igUserId === '' || $accessToken === '') {
            Log::error('IG Post: Missing config - IG Business Account ID: ' . ($igUserId !== '' ? 'OK' : 'MISSING') . ', Token: ' . ($accessToken !== '' ? 'OK' : 'MISSING'));

            return [
                'success' => false,
                'error' => 'ยังไม่ได้ตั้งค่า IG_BUSINESS_ACCOUNT_ID หรือ Access Token ในระบบ (กรุณาตรวจสอบที่หน้าตั้งค่าการเชื่อมต่อ API)',
            ];
        }

        $lockKey = 'ig_post_article_' . ($article->id ?? md5((string) $article->slug));
        $lock = Cache::lock($lockKey, 60);

        if (! $lock->get()) {
            Log::warning("IG Post skipped because another publish process holds lock [{$lockKey}] for article [{$article->id}].");

            return [
                'success' => false,
                'error' => 'บทความนี้กำลังถูกแชร์ไป Instagram อยู่แล้ว กรุณารอสักครู่แล้วตรวจสอบหน้าโปรไฟล์ก่อนลองใหม่',
            ];
        }

        try {
            return $this->publishArticleToInstagram($article, $igUserId, $accessToken, $manualImageUrl);
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{success: bool, id?: ?string, error?: string, post_type?: string, photo_count?: int}
     */
    private function publishArticleToInstagram(
        Article $article,
        string $igUserId,
        string $accessToken,
        ?string $manualImageUrl = null
    ): array {
        $articleUrl = route('articles.show', ['slug' => $article->slug]);
        $isLottery = $this->isLotteryArticle($article);
        $caption = $this->buildCaption($article, $articleUrl);

        // Multi-card articles with 2+ images are published as an Instagram Carousel (up to 10 slides).
        if (! $isLottery && $article->isMultiCard()) {
            $carouselUrls = $this->collectCarouselImageUrls($article, $manualImageUrl);
            if (count($carouselUrls) >= 2) {
                Log::info("IG Post Debug: Article {$article->id} - Type: carousel (" . count($carouselUrls) . " photos)");

                return $this->postCarousel($article, $igUserId, $accessToken, $caption, $carouselUrls);
            }
        }

        $imageUrl = $this->resolveSingleImageUrl($article, $manualImageUrl);
        if ($imageUrl === null) {
            Log::warning("IG Post aborted because no usable image was found for article [{$article->id}].");

            return [
                'success' => false,
                'error' => 'ไม่พบรูปภาพสำหรับโพสต์ลง Instagram (Instagram บังคับต้องมีรูปภาพอย่างน้อย 1 รูป)',
            ];
        }

        Log::info("IG Post Debug: Article {$article->id} - Type: image - URL: {$imageUrl}");

        return $this->postSingleImage($article, $igUserId, $accessToken, $caption, $imageUrl);
    }

    /**
     * @return array{success: bool, id?: ?string, error?: string, post_type?: string}
     */
    private function postSingleImage(
        Article $article,
        string $igUserId,
        string $accessToken,
        string $caption,
        string $imageUrl
    ): array {
        $mediaUrl = self::GRAPH_API_BASE . "/{$igUserId}/media";
        $publishUrl = self::GRAPH_API_BASE . "/{$igUserId}/media_publish";

        try {
            $containerResponse = Http::asForm()->post($mediaUrl, [
                'image_url' => $imageUrl,
                'caption' => $caption,
                'access_token' => $accessToken,
            ]);

            $creationId = trim((string) $containerResponse->json('id', ''));
            if (! $containerResponse->successful() || $creationId === '') {
                $igError = $containerResponse->json('error.message') ?? 'Unknown Instagram Media Container Error';
                Log::error("IG Single Container API error for article [{$article->id}]: {$igError}");

                return ['success' => false, 'error' => 'Instagram API Error: ' . $igError];
            }

            $readyCheck = $this->waitForContainerReady($creationId, $accessToken);
            if (! $readyCheck['ready']) {
                return ['success' => false, 'error' => 'Instagram Media Error: ' . ($readyCheck['error'] ?? 'Container not ready')];
            }

            $publishResponse = Http::asForm()->post($publishUrl, [
                'creation_id' => $creationId,
                'access_token' => $accessToken,
            ]);

            $mediaId = trim((string) $publishResponse->json('id', ''));
            if ($publishResponse->successful() && $mediaId !== '') {
                Log::info("Successfully posted image to Instagram for article [{$article->id}]. IG Media ID: {$mediaId}");

                return [
                    'success' => true,
                    'id' => $mediaId,
                    'post_type' => 'image',
                ];
            }

            $igError = $publishResponse->json('error.message') ?? 'Unknown Instagram Publish Error';
            Log::error("IG Single Publish API error for article [{$article->id}]: {$igError}");

            return ['success' => false, 'error' => 'Instagram API Error: ' . $igError];
        } catch (\Throwable $e) {
            Log::error("IG Single Post exception for article [{$article->id}]: " . $e->getMessage());

            return ['success' => false, 'error' => 'System Exception: ' . $e->getMessage()];
        }
    }

    /**
     * @param  array<int, string>  $imageUrls
     * @return array{success: bool, id?: ?string, error?: string, post_type?: string, photo_count?: int}
     */
    private function postCarousel(
        Article $article,
        string $igUserId,
        string $accessToken,
        string $caption,
        array $imageUrls
    ): array {
        $mediaUrl = self::GRAPH_API_BASE . "/{$igUserId}/media";
        $publishUrl = self::GRAPH_API_BASE . "/{$igUserId}/media_publish";

        try {
            $childIds = [];

            foreach ($imageUrls as $index => $imageUrl) {
                $childResponse = Http::asForm()->post($mediaUrl, [
                    'image_url' => $imageUrl,
                    'is_carousel_item' => 'true',
                    'access_token' => $accessToken,
                ]);

                $childId = trim((string) $childResponse->json('id', ''));
                if (! $childResponse->successful() || $childId === '') {
                    $igError = $childResponse->json('error.message') ?? 'Unknown Instagram Carousel Item Error';
                    Log::error('IG Carousel child #' . ($index + 1) . " error for article [{$article->id}]: {$igError}");

                    return ['success' => false, 'error' => 'Instagram Carousel Upload Error: ' . $igError];
                }

                $childIds[] = $childId;
            }

            $parentResponse = Http::asForm()->post($mediaUrl, [
                'media_type' => 'CAROUSEL',
                'children' => implode(',', $childIds),
                'caption' => $caption,
                'access_token' => $accessToken,
            ]);

            $carouselContainerId = trim((string) $parentResponse->json('id', ''));
            if (! $parentResponse->successful() || $carouselContainerId === '') {
                $igError = $parentResponse->json('error.message') ?? 'Unknown Instagram Carousel Container Error';
                Log::error("IG Carousel parent container error for article [{$article->id}]: {$igError}");

                return ['success' => false, 'error' => 'Instagram API Error: ' . $igError];
            }

            $readyCheck = $this->waitForContainerReady($carouselContainerId, $accessToken);
            if (! $readyCheck['ready']) {
                return ['success' => false, 'error' => 'Instagram Media Error: ' . ($readyCheck['error'] ?? 'Carousel container not ready')];
            }

            $publishResponse = Http::asForm()->post($publishUrl, [
                'creation_id' => $carouselContainerId,
                'access_token' => $accessToken,
            ]);

            $mediaId = trim((string) $publishResponse->json('id', ''));
            if ($publishResponse->successful() && $mediaId !== '') {
                Log::info("Successfully posted carousel ({$article->id}, " . count($childIds) . " photos) to Instagram. IG Media ID: {$mediaId}");

                return [
                    'success' => true,
                    'id' => $mediaId,
                    'post_type' => 'carousel',
                    'photo_count' => count($childIds),
                ];
            }

            $igError = $publishResponse->json('error.message') ?? 'Unknown Instagram Carousel Publish Error';
            Log::error("IG Carousel publish error for article [{$article->id}]: {$igError}");

            return ['success' => false, 'error' => 'Instagram API Error: ' . $igError];
        } catch (\Throwable $e) {
            Log::error("IG Carousel Post exception for article [{$article->id}]: " . $e->getMessage());

            return ['success' => false, 'error' => 'System Exception: ' . $e->getMessage()];
        }
    }

    /**
     * Poll Instagram container status until FINISHED (or fail on ERROR/EXPIRED).
     *
     * @return array{ready: bool, error?: string}
     */
    private function waitForContainerReady(string $creationId, string $accessToken): array
    {
        $statusUrl = self::GRAPH_API_BASE . "/{$creationId}";

        for ($attempt = 0; $attempt < self::CONTAINER_POLL_ATTEMPTS; $attempt++) {
            $response = Http::get($statusUrl, [
                'fields' => 'status_code,status',
                'access_token' => $accessToken,
            ]);

            if (! $response->successful()) {
                // If the status check endpoint fails transiently, still let media_publish report any definitive error.
                return ['ready' => true];
            }

            $statusCode = strtoupper(trim((string) $response->json('status_code', '')));
            if ($statusCode === '' || $statusCode === 'FINISHED' || $statusCode === 'PUBLISHED') {
                return ['ready' => true];
            }

            if (in_array($statusCode, ['ERROR', 'EXPIRED'], true)) {
                $detail = trim((string) $response->json('status', $statusCode));
                Log::error("IG Container [{$creationId}] failed with status [{$statusCode}]: {$detail}");

                return ['ready' => false, 'error' => $detail !== '' ? $detail : $statusCode];
            }

            if ($attempt < self::CONTAINER_POLL_ATTEMPTS - 1 && ! app()->runningUnitTests()) {
                sleep(self::CONTAINER_POLL_SLEEP_SECONDS);
            }
        }

        return ['ready' => true];
    }

    /**
     * Resolve best JPEG public URL for a single Instagram image post (prefers 1:1 square cover).
     */
    private function resolveSingleImageUrl(Article $article, ?string $manualImageUrl = null): ?string
    {
        $candidates = [
            $manualImageUrl,
            $article->cover_image_square_path,
            $article->cover_image_path,
            $article->cover_image_landscape_path,
        ];

        foreach ($candidates as $candidate) {
            $url = $this->resolveJpegPublicUrl($candidate);
            if ($url !== null) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Collect ordered JPEG public URLs for an Instagram Carousel (square cover first so all slides stay 1:1).
     *
     * @return array<int, string>
     */
    private function collectCarouselImageUrls(Article $article, ?string $manualImageUrl = null): array
    {
        $urls = [];
        $seen = [];

        $append = function (?string $raw) use (&$urls, &$seen): void {
            if (count($urls) >= self::MAX_CAROUSEL_ITEMS) {
                return;
            }

            $resolved = $this->resolveJpegPublicUrl($raw);
            if ($resolved === null || isset($seen[$resolved])) {
                return;
            }

            $seen[$resolved] = true;
            $urls[] = $resolved;
        };

        // 1. Hero cover (prefer square 1:1 so Instagram keeps uniform 1:1 framing across all carousel slides)
        $heroSource = trim((string) $manualImageUrl) !== ''
            ? $manualImageUrl
            : ($article->cover_image_square_path ?: ($article->cover_image_path ?: $article->cover_image_landscape_path));
        $append($heroSource);

        // 2. Card section images in order
        $cards = Article::normalizeCardSections($article->card_sections) ?? [];
        foreach ($cards as $card) {
            $append((string) ($card['image_path'] ?? ''));
        }

        return $urls;
    }

    /**
     * Resolve a storage path or URL to a public JPEG URL suitable for Instagram Graph API.
     * Local PNG/WebP files are automatically transcoded to JPEG in public storage (articles/ig-cache/).
     */
    public function resolveJpegPublicUrl(?string $rawPathOrUrl): ?string
    {
        $raw = trim((string) $rawPathOrUrl);
        if ($raw === '') {
            return null;
        }

        $disk = Storage::disk('public');
        $isAbsoluteUrl = str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://');
        $pathOnly = parse_url($raw, PHP_URL_PATH) ?: $raw;
        $ext = strtolower(pathinfo($pathOnly, PATHINFO_EXTENSION));

        // Extract local public storage relative path when URL points to our own /storage/...
        $localStoragePath = null;
        if (! $isAbsoluteUrl) {
            $localStoragePath = ltrim($raw, '/');
        } elseif (str_contains($pathOnly, '/storage/')) {
            $candidateLocal = ltrim((string) substr($pathOnly, strpos($pathOnly, '/storage/') + strlen('/storage/')), '/');
            if ($candidateLocal !== '' && $disk->exists($candidateLocal)) {
                $localStoragePath = $candidateLocal;
            }
        }

        if ($ext === 'svg') {
            $relative = $localStoragePath ?? ltrim($raw, '/');
            $pngCandidate = preg_replace('/\.svg$/i', '.png', $relative);
            if ($pngCandidate && $disk->exists($pngCandidate)) {
                $localStoragePath = $pngCandidate;
                $ext = 'png';
            } else {
                return null;
            }
        }

        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        // Local file exists on public disk
        if ($localStoragePath !== null && $disk->exists($localStoragePath)) {
            if (in_array($ext, ['jpg', 'jpeg'], true)) {
                return asset('storage/' . $localStoragePath);
            }

            $convertedPath = $this->convertLocalImageToJpeg($localStoragePath);
            if ($convertedPath !== null) {
                return asset('storage/' . $convertedPath);
            }

            return asset('storage/' . $localStoragePath);
        }

        if ($isAbsoluteUrl) {
            return $raw;
        }

        return asset('storage/' . ltrim($raw, '/'));
    }

    /**
     * Transcode a local PNG/WebP image on the public disk into a cached sRGB JPEG file.
     */
    private function convertLocalImageToJpeg(string $storagePath): ?string
    {
        if (! function_exists('imagejpeg')) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($storagePath)) {
            return null;
        }

        $sourceFullPath = $disk->path($storagePath);
        if (! is_file($sourceFullPath)) {
            return null;
        }

        $sourceMtime = (int) (@filemtime($sourceFullPath) ?: 0);
        $cacheKey = substr(sha1($storagePath . '|' . $sourceMtime), 0, 24);
        $targetRelativePath = 'articles/ig-cache/' . $cacheKey . '.jpg';

        if ($disk->exists($targetRelativePath)) {
            return $targetRelativePath;
        }

        $binary = @file_get_contents($sourceFullPath);
        if ($binary === false || $binary === '') {
            return null;
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        if ($width <= 0 || $height <= 0) {
            imagedestroy($image);

            return null;
        }

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            imagedestroy($image);

            return null;
        }

        // Fill background before flattening alpha channel so transparent PNGs don't turn black.
        $bg = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $bg);
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        ob_start();
        $encoded = imagejpeg($canvas, null, 92);
        $jpegBytes = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($image);

        if (! $encoded || ! is_string($jpegBytes) || $jpegBytes === '') {
            return null;
        }

        $disk->put($targetRelativePath, $jpegBytes);

        return $targetRelativePath;
    }

    public function buildDefaultCaption(Article $article): string
    {
        $slug = trim((string) ($article->slug ?? ''));
        $articleUrl = $slug !== ''
            ? route('articles.show', ['slug' => $slug])
            : rtrim((string) config('app.url', url('/')), '/') . '/articles/article-slug';

        if ($this->isLotteryArticle($article)) {
            return $this->truncateCaption($this->renderLotteryTemplate($article, $articleUrl));
        }

        if ($article->isMultiCard()) {
            return $this->truncateCaption($this->renderDefaultMultiCardCaption($article, $articleUrl));
        }

        return $this->truncateCaption($this->renderRegularTemplate($article, $articleUrl));
    }

    private function buildCaption(Article $article, string $articleUrl): string
    {
        $custom = $this->buildCustomCaption($article, $articleUrl);
        if ($custom !== null) {
            return $this->truncateCaption($custom);
        }

        return $this->buildDefaultCaption($article);
    }

    private function buildCustomCaption(Article $article, string $articleUrl): ?string
    {
        $custom = trim((string) ($article->ig_post_message ?? ''));
        if ($custom === '') {
            return null;
        }

        $excerpt = trim(strip_tags((string) ($article->excerpt ?? '')));
        $thaiDate = $this->resolveLotteryThaiDate($article);
        $rendered = str_replace(
            ['{title}', '{excerpt}', '{article_url}', '{thai_draw_date}'],
            [trim((string) $article->title), $excerpt, $articleUrl, $thaiDate],
            $custom
        );

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $rendered));
    }

    private function renderLotteryTemplate(Article $article, string $articleUrl): string
    {
        $thaiDate = $this->resolveLotteryThaiDate($article);
        $template = (string) config(
            'services.lottery.ig_template_lottery',
            "ตรวจสลากกินแบ่งรัฐบาล\nงวดประจำวันที่ {thai_draw_date}\n\nขอให้ทุกคนโชคดี ร่ำรวย รับทรัพย์กันทุกท่านครับ\n\nสนใจเปลี่ยนเบอร์เสริมด้านการเงิน\nTel : 0963232656, 0963232665\nLine : @supernumber\nwww.supernumber.co.th\n\n#ตรวจหวย #สลากกินแบ่งรัฐบาล #เบอร์มงคล #Supernumber"
        );

        return trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(
            ['{thai_draw_date}', '{article_url}'],
            [$thaiDate, $articleUrl],
            $template
        )));
    }

    private function renderRegularTemplate(Article $article, string $articleUrl): string
    {
        $template = (string) config(
            'services.lottery.ig_template_regular',
            "{title}\n\n{excerpt}\n\nอ่านบทความเต็มและเลือกดูเบอร์มงคลได้ที่ www.supernumber.co.th\nLine : @supernumber\n\n#เบอร์มงคล #Supernumber #ดูดวงตัวเลข"
        );
        $excerpt = $article->excerpt ? trim(strip_tags((string) $article->excerpt)) : '';

        return trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(
            ['{title}', '{excerpt}', '{article_url}'],
            [trim((string) $article->title), $excerpt, $articleUrl],
            $template
        )));
    }

    private function renderDefaultMultiCardCaption(Article $article, string $articleUrl): string
    {
        $parts = [];
        $title = trim((string) $article->title);
        if ($title !== '') {
            $parts[] = $title;
        }

        $excerpt = trim(strip_tags((string) ($article->excerpt ?? '')));
        if ($excerpt !== '') {
            $parts[] = $excerpt;
        }

        $cards = Article::normalizeCardSections($article->card_sections) ?? [];
        $cardLines = [];
        foreach (array_slice($cards, 0, self::MAX_CAROUSEL_ITEMS) as $card) {
            $cardTitle = trim((string) ($card['title'] ?? ''));
            if ($cardTitle !== '') {
                $cardLines[] = '- ' . $cardTitle;
            }
        }
        if ($cardLines !== []) {
            $parts[] = implode("\n", $cardLines);
        }

        $parts[] = "ปัดซ้ายเพื่ออ่านรายละเอียดแต่ละหัวข้อได้เลยครับ\nดูเบอร์ว่างพร้อมจองได้ที่ www.supernumber.co.th\nLine : @supernumber";
        $parts[] = '#เบอร์มงคล #Supernumber #เลขมงคล #ดูดวงตัวเลข';

        return implode("\n\n", $parts);
    }

    private function truncateCaption(string $caption): string
    {
        $caption = trim($caption);
        if (mb_strlen($caption, 'UTF-8') <= Article::IG_CAPTION_MAX_LENGTH) {
            return $caption;
        }

        return rtrim(mb_substr($caption, 0, Article::IG_CAPTION_MAX_LENGTH - 3, 'UTF-8')) . '...';
    }

    private function isLotteryArticle(Article $article): bool
    {
        return LotteryResult::isLotterySlug((string) $article->slug);
    }

    private function resolveLotteryThaiDate(Article $article): string
    {
        $date = null;

        $result = LotteryResult::findForSlug((string) $article->slug, withPrizes: false);
        if ($result) {
            $rawDate = $result->source_draw_date ?? $result->draw_date;
            if ($rawDate) {
                $date = $rawDate instanceof Carbon ? $rawDate : Carbon::parse($rawDate);
            }
        }

        if (! $date && $article->published_at) {
            $result = LotteryResult::where('draw_date', $article->published_at->copy()->timezone('Asia/Bangkok')->toDateString())->first();
            if ($result) {
                $rawDate = $result->source_draw_date ?? $result->draw_date;
                if ($rawDate) {
                    $date = $rawDate instanceof Carbon ? $rawDate : Carbon::parse($rawDate);
                }
            }
        }

        if (! $date && $article->published_at) {
            $date = $article->published_at->copy()->timezone('Asia/Bangkok');
        }

        if (! $date) {
            return '-';
        }

        $day = $date->format('j');
        $month = self::THAI_MONTHS[(int) $date->format('n')] ?? '';
        $year = (int) $date->format('Y') + 543;

        return "{$day} {$month} {$year}";
    }
}
