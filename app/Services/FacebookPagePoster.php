<?php

namespace App\Services;

use App\Models\Article;
use App\Models\LotteryResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FacebookPagePoster
{
    private const MAX_MULTI_PHOTO_COUNT = 10;
    private const LOTTERY_SLUG_PATTERN = '/thai-goverment-lottery-\d{6}(first|second|third)/';

    private const THAI_MONTHS = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];

    /**
     * โพสต์บทความลง Facebook Page เป็น link post เพื่อให้ขึ้นบน feed ของเพจ
     */
    public function postArticle(Article $article, ?string $manualImageUrl = null): array
    {
        $pageId = config('services.facebook.page_id');
        $accessToken = config('services.facebook.page_access_token');

        // ป้องกันการโพสต์ Facebook จากเครื่อง Local
        if (app()->isLocal() && !app()->runningUnitTests()) {
            Log::info("FB Post: Bypassing real post because environment is local development.");
            return ['success' => true, 'id' => 'local-test-id', 'testing' => true];
        }

        if (empty($pageId) || empty($accessToken)) {
            Log::error("FB Post: Missing config - ID: " . ($pageId ? 'OK' : 'MISSING') . ", Token: " . ($accessToken ? 'OK' : 'MISSING'));
            return ['success' => false, 'error' => 'Missing Facebook Page ID or Access Token in configuration.'];
        }

        $lockKey = 'fb_post_article_' . ($article->id ?? md5((string) $article->slug));
        $lock = Cache::lock($lockKey, 60);

        if (! $lock->get()) {
            Log::warning("FB Post skipped because another publish process holds lock [{$lockKey}] for article [{$article->id}].");

            return ['success' => false, 'error' => 'บทความนี้กำลังถูกแชร์ไป Facebook อยู่แล้ว กรุณารอสักครู่แล้วตรวจสอบหน้าเพจก่อนลองใหม่'];
        }

        try {
            return $this->publishArticleToFacebook($article, $pageId, $accessToken, $manualImageUrl);
        } finally {
            $lock->release();
        }
    }

    private function publishArticleToFacebook(Article $article, string $pageId, string $accessToken, ?string $manualImageUrl = null): array
    {
        $articleUrl = route('articles.show', ['slug' => $article->slug]);
        $isLottery = $this->isLotteryArticle($article);

        // Multi-card articles with 2+ images are published as a single Facebook Multi-Photo post
        // (Hero landscape image first, followed by each card image with its own caption).
        if (! $isLottery && $article->isMultiCard()) {
            $multiPhotos = $this->collectMultiCardPhotos($article, $articleUrl, $manualImageUrl);
            if (count($multiPhotos) >= 2) {
                Log::info("FB Post Debug: Article {$article->id} - Type: multi_photo (" . count($multiPhotos) . " photos) - URL: {$articleUrl}");

                return $this->postMultiPhotoArticle($article, $pageId, $accessToken, $articleUrl, $multiPhotos);
            }
        }

        $message = $isLottery
            ? $this->buildLotteryMessage($article, $articleUrl)
            : $this->buildRegularMessage($article, $articleUrl);

        if ($article->getResolvedFbPostType() === Article::FB_POST_TYPE_PHOTO) {
            $photoSource = $this->resolveSinglePhotoSource($article, $manualImageUrl);
            if ($photoSource !== null) {
                Log::info("FB Post Debug: Article {$article->id} - Type: photo - URL: {$articleUrl}");

                return $this->postSinglePhotoArticle($article, $pageId, $accessToken, $message, $photoSource);
            }

            Log::warning("FB Photo Post fallback to link post because no raster image was found for article [{$article->id}].");
        }

        Log::info("FB Post Debug: Article {$article->id} - Type: " . ($isLottery ? 'lottery' : 'regular') . " - URL: {$articleUrl}");

        $feedUrl = "https://graph.facebook.com/v19.0/{$pageId}/feed";

        try {
            $this->refreshLinkPreview($articleUrl, $accessToken);

            $feedResponse = Http::asForm()->post($feedUrl, [
                'message' => $this->normalizeMessageForLinkPost($message, $articleUrl),
                'link' => $articleUrl,
                'access_token' => $accessToken,
            ]);

            if ($feedResponse->successful()) {
                Log::info("Successfully posted link story to Facebook Page for article [{$article->id}]. FB Post ID: " . $feedResponse->json('id'));
                return ['success' => true, 'id' => $feedResponse->json('id')];
            }

            $fbError = $feedResponse->json('error')['message'] ?? 'Unknown FB API Error';
            Log::error("FB Feed Publish API error: " . $fbError);
            return ['success' => false, 'error' => 'Facebook API Error: ' . $fbError];
        } catch (\Throwable $e) {
            Log::error("FB Post exception: " . $e->getMessage());
            return ['success' => false, 'error' => 'System Exception: ' . $e->getMessage()];
        }
    }

    /**
     * Resolve best raster image source for a Facebook Photo Post (prefers 1:1 square so it isn't cropped).
     *
     * @return array{storage_path: ?string, url: string}|null
     */
    private function resolveSinglePhotoSource(Article $article, ?string $manualImageUrl = null): ?array
    {
        $candidates = [
            $manualImageUrl,
            $article->cover_image_square_path,
            $article->cover_image_path,
            $article->cover_image_landscape_path,
        ];

        $disk = Storage::disk('public');

        foreach ($candidates as $candidate) {
            $raw = trim((string) $candidate);
            if ($raw === '') {
                continue;
            }

            $isAbsoluteUrl = str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://');
            $pathOnly = parse_url($raw, PHP_URL_PATH) ?: $raw;
            $ext = strtolower(pathinfo($pathOnly, PATHINFO_EXTENSION));

            if ($ext === 'svg') {
                $relative = $isAbsoluteUrl
                    ? ltrim(str_replace('/storage/', '', $pathOnly), '/')
                    : ltrim($raw, '/');
                $pngCandidate = preg_replace('/\.svg$/i', '.png', $relative);
                if ($pngCandidate && $disk->exists($pngCandidate)) {
                    return [
                        'storage_path' => $pngCandidate,
                        'url' => asset('storage/' . $pngCandidate),
                    ];
                }
                continue;
            }

            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                continue;
            }

            $storagePath = $isAbsoluteUrl ? null : ltrim($raw, '/');
            $publicUrl = $isAbsoluteUrl ? $raw : asset('storage/' . $storagePath);

            return [
                'storage_path' => $storagePath,
                'url' => $publicUrl,
            ];
        }

        return null;
    }

    /**
     * Publish a single native Photo Post to /{page_id}/photos (full 1:1 image without link-card cropping).
     *
     * @param  array{storage_path: ?string, url: string}  $photoSource
     */
    private function postSinglePhotoArticle(
        Article $article,
        string $pageId,
        string $accessToken,
        string $caption,
        array $photoSource
    ): array {
        $photosUrl = "https://graph.facebook.com/v19.0/{$pageId}/photos";
        $disk = Storage::disk('public');
        $storagePath = $photoSource['storage_path'];

        try {
            if ($storagePath !== null && $disk->exists($storagePath)) {
                $binary = $disk->get($storagePath);
                $filename = basename($storagePath) ?: 'article_cover.png';

                $photoResponse = Http::attach('source', $binary, $filename)->post($photosUrl, [
                    'caption' => $caption,
                    'access_token' => $accessToken,
                ]);
            } else {
                $photoResponse = Http::asForm()->post($photosUrl, [
                    'url' => $photoSource['url'],
                    'caption' => $caption,
                    'access_token' => $accessToken,
                ]);
            }

            if ($photoResponse->successful()) {
                $postId = $photoResponse->json('post_id') ?: $photoResponse->json('id');
                Log::info("Successfully posted photo story to Facebook Page for article [{$article->id}]. FB Post ID: {$postId}");

                return [
                    'success' => true,
                    'id' => $postId,
                    'post_type' => 'photo',
                ];
            }

            $fbError = $photoResponse->json('error')['message'] ?? 'Unknown FB Photo API Error';
            Log::error("FB Photo Publish API error: " . $fbError);

            return ['success' => false, 'error' => 'Facebook API Error: ' . $fbError];
        } catch (\Throwable $e) {
            Log::error("FB Photo Post exception: " . $e->getMessage());

            return ['success' => false, 'error' => 'System Exception: ' . $e->getMessage()];
        }
    }

    /**
     * Collect ordered photos for a multi-card Facebook Multi-Photo post:
     * Hero landscape image first, followed by each card image.
     *
     * @return array<int, array{storage_path: ?string, url: string, caption: string}>
     */
    private function collectMultiCardPhotos(Article $article, string $articleUrl, ?string $manualImageUrl = null): array
    {
        $photos = [];
        $seenKeys = [];

        $appendPhoto = static function (?string $rawPathOrUrl, string $caption) use (&$photos, &$seenKeys): void {
            $raw = trim((string) $rawPathOrUrl);
            if ($raw === '' || count($photos) >= self::MAX_MULTI_PHOTO_COUNT) {
                return;
            }

            $isAbsoluteUrl = str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://');
            $storagePath = $isAbsoluteUrl ? null : ltrim($raw, '/');
            $publicUrl = $isAbsoluteUrl ? $raw : asset('storage/' . $storagePath);
            $dedupeKey = $storagePath ?? $publicUrl;

            if (isset($seenKeys[$dedupeKey])) {
                return;
            }
            $seenKeys[$dedupeKey] = true;

            $photos[] = [
                'storage_path' => $storagePath,
                'url' => $publicUrl,
                'caption' => trim($caption),
            ];
        };

        // 1. Hero cover image (landscape preferred so Facebook displays it prominently at top)
        $heroSource = trim((string) $manualImageUrl) !== ''
            ? $manualImageUrl
            : ($article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path));

        if ($heroSource) {
            $heroCaptionParts = array_filter([
                trim((string) $article->title),
                trim(strip_tags((string) ($article->excerpt ?? ''))),
                'อ่านบทความเต็มและเลือกดูเบอร์ว่าง: ' . $articleUrl,
            ]);
            $appendPhoto($heroSource, implode("\n\n", $heroCaptionParts));
        }

        // 2. Card section images in order, each with its own caption
        $cards = Article::normalizeCardSections($article->card_sections) ?? [];
        foreach ($cards as $card) {
            $imagePath = trim((string) ($card['image_path'] ?? ''));
            if ($imagePath === '') {
                continue;
            }

            $cardCaptionParts = [];
            $title = trim((string) ($card['title'] ?? ''));
            $pairBadge = trim((string) ($card['pair_badge'] ?? ''));
            if ($title !== '') {
                $cardCaptionParts[] = $title;
            } elseif ($pairBadge !== '') {
                $cardCaptionParts[] = $pairBadge;
            }

            $tagline = trim((string) ($card['tagline'] ?? ''));
            if ($tagline !== '') {
                $cardCaptionParts[] = $tagline;
            }

            $summary = trim((string) ($card['summary'] ?? ''));
            if ($summary !== '') {
                $cardCaptionParts[] = $summary;
            }

            $suitableFor = trim((string) ($card['suitable_for'] ?? ''));
            if ($suitableFor !== '') {
                $cardCaptionParts[] = 'เหมาะสำหรับ: ' . $suitableFor;
            }

            $cardCaptionParts[] = 'ดูเบอร์ว่างพร้อมจองในบทความนี้: ' . $articleUrl;

            $appendPhoto($imagePath, implode("\n\n", $cardCaptionParts));
        }

        return $photos;
    }

    /**
     * Upload unpublished photos to /{page_id}/photos then publish a single multi-photo post to /{page_id}/feed.
     *
     * @param  array<int, array{storage_path: ?string, url: string, caption: string}>  $photos
     */
    private function postMultiPhotoArticle(
        Article $article,
        string $pageId,
        string $accessToken,
        string $articleUrl,
        array $photos
    ): array {
        $photosUrl = "https://graph.facebook.com/v19.0/{$pageId}/photos";
        $feedUrl = "https://graph.facebook.com/v19.0/{$pageId}/feed";
        $disk = Storage::disk('public');

        try {
            $uploadedMediaIds = [];

            foreach ($photos as $index => $photo) {
                $storagePath = $photo['storage_path'];
                $caption = $photo['caption'];

                if ($storagePath !== null && $disk->exists($storagePath)) {
                    $binary = $disk->get($storagePath);
                    $filename = basename($storagePath) ?: ('photo_' . ($index + 1) . '.jpg');

                    $photoResponse = Http::attach('source', $binary, $filename)->post($photosUrl, [
                        'published' => 'false',
                        'caption' => $caption,
                        'access_token' => $accessToken,
                    ]);
                } else {
                    $photoResponse = Http::asForm()->post($photosUrl, [
                        'url' => $photo['url'],
                        'published' => 'false',
                        'caption' => $caption,
                        'access_token' => $accessToken,
                    ]);
                }

                $photoId = trim((string) $photoResponse->json('id', ''));
                if (! $photoResponse->successful() || $photoId === '') {
                    $fbError = $photoResponse->json('error')['message'] ?? 'Unknown FB Photo Upload Error';
                    Log::error("FB Multi-Photo upload error on photo #" . ($index + 1) . " for article [{$article->id}]: {$fbError}");

                    return ['success' => false, 'error' => 'Facebook Photo Upload Error: ' . $fbError];
                }

                $uploadedMediaIds[] = $photoId;
            }

            $feedPayload = [
                'message' => $this->buildMultiCardMessage($article, $articleUrl),
                'access_token' => $accessToken,
            ];

            foreach ($uploadedMediaIds as $index => $mediaId) {
                $feedPayload["attached_media[{$index}]"] = json_encode(['media_fbid' => $mediaId]);
            }

            $feedResponse = Http::asForm()->post($feedUrl, $feedPayload);

            if ($feedResponse->successful()) {
                Log::info("Successfully posted multi-photo story ({$article->id}, " . count($uploadedMediaIds) . " photos) to Facebook Page. FB Post ID: " . $feedResponse->json('id'));

                return [
                    'success' => true,
                    'id' => $feedResponse->json('id'),
                    'post_type' => 'multi_photo',
                    'photo_count' => count($uploadedMediaIds),
                ];
            }

            $fbError = $feedResponse->json('error')['message'] ?? 'Unknown FB API Error';
            Log::error("FB Multi-Photo Feed Publish API error: " . $fbError);

            return ['success' => false, 'error' => 'Facebook API Error: ' . $fbError];
        } catch (\Throwable $e) {
            Log::error("FB Multi-Photo Post exception: " . $e->getMessage());

            return ['success' => false, 'error' => 'System Exception: ' . $e->getMessage()];
        }
    }

    public function buildDefaultMessage(Article $article): string
    {
        $slug = trim((string) ($article->slug ?? ''));
        $articleUrl = $slug !== ''
            ? route('articles.show', ['slug' => $slug])
            : rtrim((string) config('app.url', url('/')), '/') . '/articles/article-slug';

        if ($this->isLotteryArticle($article)) {
            return $this->renderLotteryTemplate($article, $articleUrl);
        }

        if ($article->isMultiCard()) {
            return $this->renderDefaultMultiCardMessage($article, $articleUrl);
        }

        return $this->renderRegularTemplate($article, $articleUrl);
    }

    private function buildMultiCardMessage(Article $article, string $articleUrl): string
    {
        $customMessage = $this->buildCustomMessage($article, $articleUrl, appendUrlIfMissing: true);
        if ($customMessage !== null) {
            return $customMessage;
        }

        return $this->renderDefaultMultiCardMessage($article, $articleUrl);
    }

    private function renderDefaultMultiCardMessage(Article $article, string $articleUrl): string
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
        foreach (array_slice($cards, 0, self::MAX_MULTI_PHOTO_COUNT) as $card) {
            $cardTitle = trim((string) ($card['title'] ?? ''));
            if ($cardTitle !== '') {
                $cardLines[] = '- ' . $cardTitle;
            }
        }
        if ($cardLines !== []) {
            $parts[] = implode("\n", $cardLines);
        }

        $parts[] = "อ่านบทความเต็มและเลือกดูเบอร์ว่างพร้อมจองได้ที่:\n" . $articleUrl;

        return implode("\n\n", $parts);
    }

    private function isLotteryArticle(Article $article): bool
    {
        return LotteryResult::isLotterySlug((string) $article->slug);
    }

    private function buildLotteryMessage(Article $article, string $articleUrl): string
    {
        $customMessage = $this->buildCustomMessage($article, $articleUrl, appendUrlIfMissing: false);
        if ($customMessage !== null) {
            return $customMessage;
        }

        return $this->renderLotteryTemplate($article, $articleUrl);
    }

    private function renderLotteryTemplate(Article $article, string $articleUrl): string
    {
        $thaiDate = $this->resolveLotteryThaiDate($article);
        $template = (string) config('services.lottery.fb_template_lottery', '');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(
            ['{thai_draw_date}', '{article_url}'],
            [$thaiDate, $articleUrl],
            $template
        )));
    }

    private function buildRegularMessage(Article $article, string $articleUrl): string
    {
        $customMessage = $this->buildCustomMessage($article, $articleUrl, appendUrlIfMissing: false);
        if ($customMessage !== null) {
            return $customMessage;
        }

        return $this->renderRegularTemplate($article, $articleUrl);
    }

    private function renderRegularTemplate(Article $article, string $articleUrl): string
    {
        $template = (string) config('services.lottery.fb_template_regular', "{title}\n\n{excerpt}\n\n{article_url}");
        $excerpt = $article->excerpt ? trim(strip_tags((string) $article->excerpt)) : '';

        return trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(
            ['{title}', '{excerpt}', '{article_url}'],
            [trim((string) $article->title), $excerpt, $articleUrl],
            $template
        )));
    }

    private function buildCustomMessage(Article $article, string $articleUrl, bool $appendUrlIfMissing = false): ?string
    {
        $custom = trim((string) ($article->fb_post_message ?? ''));
        if ($custom === '') {
            return null;
        }

        $excerpt = trim(strip_tags((string) ($article->excerpt ?? '')));
        $rendered = str_replace(
            ['{title}', '{excerpt}', '{article_url}'],
            [trim((string) $article->title), $excerpt, $articleUrl],
            $custom
        );
        $rendered = trim((string) preg_replace("/\n{3,}/", "\n\n", $rendered));

        if ($appendUrlIfMissing && ! str_contains($rendered, $articleUrl)) {
            $rendered .= "\n\n" . $articleUrl;
        }

        return $rendered;
    }

    private function refreshLinkPreview(string $articleUrl, string $accessToken): void
    {
        $response = Http::asForm()->post('https://graph.facebook.com', [
            'id' => $articleUrl,
            'scrape' => 'true',
            'access_token' => $accessToken,
        ]);

        if (! $response->successful()) {
            $fbError = $response->json('error')['message'] ?? 'Unknown FB scrape error';
            Log::warning("FB Scrape warning for [{$articleUrl}]: " . $fbError);
        }
    }

    private function normalizeMessageForLinkPost(string $message, string $articleUrl): string
    {
        $normalized = trim(str_replace($articleUrl, '', $message));
        $normalized = preg_replace("/\n{3,}/", "\n\n", $normalized);

        return trim((string) $normalized);
    }

    private function resolveLotteryThaiDate(Article $article): string
    {
        $date = null;

        // Match exact year, month, and round (first/second/third) from the lottery slug first.
        $result = LotteryResult::findForSlug($article->slug, withPrizes: false);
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
                $date = $rawDate instanceof Carbon ? $rawDate : Carbon::parse($rawDate);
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
