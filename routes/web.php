<?php

use App\Models\PhoneNumberStatusLog;
use App\Models\PhoneNumber;
use App\Models\PhonePackage;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\ArticleRevision;
use App\Models\ContactMessage;
use App\Models\BillingCustomer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderActivityLog;
use App\Models\CustomerSubmission;
use App\Models\EstimateLead;
use App\Models\FacebookImportedPost;
use App\Models\LotteryResult;
use App\Models\LineWebhookEvent;
use App\Models\SalesDocument;
use App\Models\User;
use App\Services\ContactSpamFilter;
use App\Services\CustomerSubmissionRecorder;
use App\Services\EnvironmentEditor;
use App\Services\AdminLogViewer;
use App\Services\ArticleContentSanitizer;
use App\Services\FacebookContentRefreshService;
use App\Services\FacebookImportsRebuildService;
use App\Services\EstimateRecommendationService;
use App\Services\Ga4AnalyticsService;
use App\Services\LineEstimateLeadNotifier;
use App\Services\LineLotteryImageService;
use App\Services\LineOrderNotifier;
use App\Services\InvoiceService;
use App\Services\QuotationInvoiceConversionService;
use App\Services\QuotationService;
use App\Services\SalesDocumentPdfService;
use App\Services\TurnstileVerifier;
use Database\Seeders\ArticlePlanSeeder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// Image pre-upload endpoint — neutral URL path to avoid WAF pattern matching.
// This is called via AJAX before the article form is submitted.
// The article save route then only receives a stored path string, not file data.
Route::post('/p/img', function (Request $request) {
    if (! session('admin_authenticated')) {
        return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
    }
    $userId = session('admin_user_id');
    $user = is_numeric($userId) ? User::find((int) $userId) : null;
    if (! $user || ! $user->canAccessAdminPanel()) {
        return response()->json(['ok' => false, 'error' => 'Unauthorized'], 403);
    }

    $file = $request->file('img');
    if (! $file || ! $file->isValid()) {
        return response()->json(['ok' => false, 'error' => 'No file received'], 400);
    }

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (! in_array($file->getMimeType(), $allowedMimes, true)) {
        return response()->json(['ok' => false, 'error' => 'Invalid file type'], 400);
    }

    if ($file->getSize() > 5 * 1024 * 1024) {
        return response()->json(['ok' => false, 'error' => 'File too large (max 5 MB)'], 400);
    }

    try {
        $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
        $name = 'img_' . uniqid('', true) . '.' . $ext;
        $path = 'articles/tmp';
        
        Storage::disk('public')->putFileAs($path, $file, $name);
        $storedPath = $path . '/' . $name;

        return response()->json(['ok' => true, 'path' => $storedPath]);
    } catch (\Throwable $e) {
        return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
    }
})->name('img.store');



$currentAdmin = function (): ?User {
    $userId = session('admin_user_id');

    if (! is_numeric($userId)) {
        return null;
    }

    $user = User::find((int) $userId);

    if (! $user || ! $user->canAccessAdminPanel()) {
        return null;
    }

    return $user;
};

$ensureAdmin = function (?string $requiredRole = null) use ($currentAdmin) {
    $user = $currentAdmin();

    if (! $user || !session('admin_authenticated')) {
        return redirect()->route('admin.login');
    }

    if ($requiredRole !== null) {
        $hasRequiredRole = $user->role === User::ROLE_MANAGER
            || ($requiredRole === User::ROLE_ADMIN && $user->role === User::ROLE_ADMIN);

        if (! $hasRequiredRole) {
            abort(403);
        }
    }

    return null;
};

$ensureDocumentOfficer = function () use ($currentAdmin) {
    $user = $currentAdmin();

    if (! $user || !session('admin_authenticated')) {
        return redirect()->route('admin.login');
    }

    // Allow Manager, Admin, and Document Officer
    $allowedRoles = [User::ROLE_MANAGER, User::ROLE_ADMIN, User::ROLE_DOCUMENT_OFFICER];
    if (! in_array($user->role, $allowedRoles, true)) {
        abort(403);
    }

    return null;
};

$sanitizeArticleContent = function (string $content): string {
    return app(ArticleContentSanitizer::class)->sanitize($content);
};

$articleColumnExists = function (string $column): bool {
    static $columns = null;

    if ($columns === null) {
        $columns = array_flip(Schema::getColumnListing('articles'));
    }

    return isset($columns[$column]);
};

$ensurePublicStorageLink = function (): void {
    $linkPath = public_path('storage');

    if (is_link($linkPath) || file_exists($linkPath)) {
        return;
    }

    Artisan::call('storage:link');
};


/**
 * Decode a Base64 data-URI string into a temporary UploadedFile.
 * Returns null when the input is empty or invalid.
 *
 * Accepted format: "data:image/jpeg;base64,/9j/4AAQ..."
 */
$decodeBase64Image = function (?string $base64String): ?UploadedFile {
    if ($base64String === null || $base64String === '') {
        return null;
    }

    // Strip the data-URI prefix: "data:image/png;base64,"
    if (! preg_match('#^data:image/(jpe?g|png|webp);base64,(.+)$#i', $base64String, $matches)) {
        return null;
    }

    $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
    $decoded = base64_decode($matches[2], true);

    if ($decoded === false || strlen($decoded) < 100) {
        return null;
    }

    $tmpPath = tempnam(sys_get_temp_dir(), 'b64img_');
    file_put_contents($tmpPath, $decoded);

    $mimeMap = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    return new UploadedFile(
        $tmpPath,
        'upload.' . $extension,
        $mimeMap[$extension] ?? 'image/jpeg',
        null,
        true // mark as "test" so it skips the is_uploaded_file() check
    );
};

$moveTmpImagesToPermanent = function (string $content, string $articleSlug, int $year): string {
    $permanentDir = "articles/{$year}/{$articleSlug}";
    $disk = Storage::disk('public');
    
    if (! $disk->exists($permanentDir)) {
        $disk->makeDirectory($permanentDir);
    }

    // Pattern to find images in content that are in articles/tmp
    $pattern = '/articles\/tmp\/([a-zA-Z0-9._-]+)/';
    
    return preg_replace_callback($pattern, function ($matches) use ($permanentDir, $disk) {
        $filename = $matches[1];
        $tmpPath = "articles/tmp/{$filename}";
        $newPath = "{$permanentDir}/{$filename}";

        if ($disk->exists($tmpPath)) {
            // Check if destination already exists (to avoid collision)
            if (! $disk->exists($newPath)) {
                $disk->copy($tmpPath, $newPath);
                $disk->delete($tmpPath);
            }
            return $newPath;
        }

        return $matches[0];
    }, $content);
};

$prepareCardSectionsForStorage = function (?array $rawSections, string $permDir, array $previousImagePaths = [], array $protectedImagePaths = []): array {
    $normalized = Article::normalizeCardSections($rawSections) ?? [];
    $disk = Storage::disk('public');

    if (! $disk->exists($permDir)) {
        $disk->makeDirectory($permDir);
    }

    $keptImagePaths = [];

    foreach ($normalized as $index => $section) {
        $imagePath = trim((string) ($section['image_path'] ?? ''));
        if ($imagePath !== '' && $disk->exists($imagePath)) {
            if (str_contains($imagePath, 'articles/tmp/')) {
                $newCardPath = $permDir . '/card_' . ($index + 1) . '_' . basename($imagePath);
                $disk->copy($imagePath, $newCardPath);
                $imagePath = $newCardPath;
            }
            $normalized[$index]['image_path'] = $imagePath;
            $keptImagePaths[] = $imagePath;
        } elseif ($imagePath !== '' && ! str_contains($imagePath, 'articles/tmp/')) {
            // Preserve existing relative path reference if file lives outside fake disk during metadata-only edits
            $normalized[$index]['image_path'] = $imagePath;
            $keptImagePaths[] = $imagePath;
        } else {
            $normalized[$index]['image_path'] = '';
        }
    }

    $protectedLookup = array_flip(array_filter(array_merge($keptImagePaths, $protectedImagePaths)));
    foreach (array_unique(array_filter($previousImagePaths)) as $oldPath) {
        if (! isset($protectedLookup[$oldPath]) && $disk->exists($oldPath)) {
            $disk->delete($oldPath);
        }
    }

    return $normalized;
};

$prepareLineBroadcastBubblesForStorage = function (?array $rawBubbles, string $permDir): ?array {
    $normalized = Article::normalizeLineBroadcastBubbles($rawBubbles);
    if ($normalized === null) {
        return null;
    }

    $disk = Storage::disk('public');
    if (! $disk->exists($permDir)) {
        $disk->makeDirectory($permDir);
    }

    foreach ($normalized as $index => $bubble) {
        if (($bubble['type'] ?? '') !== 'image' || ($bubble['source'] ?? '') !== 'custom') {
            continue;
        }

        $imagePath = trim((string) ($bubble['image_path'] ?? ''));
        if ($imagePath !== '' && str_contains($imagePath, 'articles/tmp/') && $disk->exists($imagePath)) {
            $newBubblePath = $permDir . '/line_bubble_' . ($index + 1) . '_' . basename($imagePath);
            $disk->copy($imagePath, $newBubblePath);
            $normalized[$index]['image_path'] = $newBubblePath;
        }
    }

    return $normalized !== [] ? $normalized : null;
};

$rejectAdminLogin = function (Request $request) {
    return back()
        ->withInput($request->except('password'))
        ->withErrors(['username' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง']);
};

$safelyRunLineNotification = function (callable $callback, string $message, array $context = []): bool {
    try {
        $callback();

        return true;
    } catch (\Throwable $e) {
        Log::warning($message, $context + [
            'error' => $e->getMessage(),
        ]);

        return false;
    }
};

$storeOrderPaymentSlip = function (CustomerOrder $order, UploadedFile $file): string {
    $timestamp = $order->created_at?->copy()?->timezone('Asia/Bangkok') ?? now('Asia/Bangkok');
    $directory = $timestamp->format('Ym');
    $disk = Storage::disk('public');
    $contents = (string) file_get_contents($file->getRealPath());

    if ($contents === '') {
        throw new RuntimeException('Unable to read uploaded payment slip.');
    }

    $image = null;

    if (class_exists(\Imagick::class)) {
        try {
            $imagick = new \Imagick();
            $imagick->readImageBlob($contents);
            $imagick->setImageFormat('png');
            $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
            $image = $imagick->getImagesBlob();
            $imagick->clear();
            $imagick->destroy();
        } catch (\Throwable) {
            $image = null;
        }
    }

    if ($image === null && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
        $gdImage = @imagecreatefromstring($contents);

        if ($gdImage !== false) {
            ob_start();
            imagepng($gdImage);
            $image = (string) ob_get_clean();
            imagedestroy($gdImage);
        }
    }

    $originalExtension = strtolower(trim((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin')));
    $originalExtension = match ($originalExtension) {
        'jpeg' => 'jpg',
        default => $originalExtension !== '' ? $originalExtension : 'bin',
    };

    $path = $directory . '/' . $order->id . '_' . time() . '.' . ($image !== null ? 'png' : $originalExtension);

    $disk->put($path, $image ?? $contents);

    return $path;
};

$guessFileMimeType = function (string $path): ?string {
    if (! is_file($path) || ! is_readable($path)) {
        return null;
    }

    $mimeType = null;

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo !== false) {
            $detected = finfo_file($finfo, $path);
            finfo_close($finfo);

            if (is_string($detected) && $detected !== '') {
                $mimeType = $detected;
            }
        }
    }

    return $mimeType ?: File::mimeType($path);
};

$resolveOrderPaymentSlip = function (CustomerOrder $order) use ($guessFileMimeType): array {
    $storedPath = trim((string) $order->payment_slip_path);

    if ($storedPath === '') {
        return [
            'stored_path' => '',
            'relative_path' => null,
            'absolute_path' => null,
            'external_url' => null,
            'exists' => false,
            'mime_type' => null,
            'is_image' => false,
            'is_pdf' => false,
        ];
    }

    if (Str::startsWith($storedPath, ['http://', 'https://'])) {
        $extension = strtolower(pathinfo(parse_url($storedPath, PHP_URL_PATH) ?: $storedPath, PATHINFO_EXTENSION));

        return [
            'stored_path' => $storedPath,
            'relative_path' => null,
            'absolute_path' => null,
            'external_url' => $storedPath,
            'exists' => true,
            'mime_type' => null,
            'is_image' => in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif'], true),
            'is_pdf' => $extension === 'pdf',
        ];
    }

    $normalizedPath = ltrim($storedPath, '/');
    $relativeCandidates = array_values(array_unique(array_filter([
        $normalizedPath,
        Str::startsWith($normalizedPath, 'storage/') ? Str::after($normalizedPath, 'storage/') : null,
        Str::startsWith($normalizedPath, 'public/') ? Str::after($normalizedPath, 'public/') : null,
        ! Str::startsWith($normalizedPath, 'payment-slips/') ? 'payment-slips/' . $normalizedPath : null,
    ])));

    foreach ($relativeCandidates as $candidate) {
        if (! Storage::disk('public')->exists($candidate)) {
            continue;
        }

        $absolutePath = Storage::disk('public')->path($candidate);
        $mimeType = $guessFileMimeType($absolutePath);

        return [
            'stored_path' => $storedPath,
            'relative_path' => $candidate,
            'absolute_path' => $absolutePath,
            'external_url' => null,
            'exists' => true,
            'mime_type' => $mimeType,
            'is_image' => is_string($mimeType) && str_starts_with($mimeType, 'image/'),
            'is_pdf' => $mimeType === 'application/pdf',
        ];
    }

    return [
        'stored_path' => $storedPath,
        'relative_path' => null,
        'absolute_path' => null,
        'external_url' => null,
        'exists' => false,
        'mime_type' => null,
        'is_image' => false,
        'is_pdf' => false,
    ];
};

$resolveEnvironmentEditor = function () {
    if (class_exists(EnvironmentEditor::class)) {
        return app(EnvironmentEditor::class);
    }

    return new class
    {
        /**
         * @param  array<int, string>  $keys
         * @return array<string, string>
         */
        public function getMany(array $keys): array
        {
            $values = $this->parseFile();
            $result = [];

            foreach ($keys as $key) {
                $result[$key] = (string) ($values[$key] ?? '');
            }

            return $result;
        }

        /**
         * @param  array<string, string>  $values
         */
        public function setMany(array $values): void
        {
            $path = $this->resolvePath();
            $contents = file_exists($path) ? (string) file_get_contents($path) : '';

            if ($contents === '' && ! file_exists($path)) {
                throw new RuntimeException('.env file was not found.');
            }

            foreach ($values as $key => $value) {
                $line = $key . '=' . $this->formatValue($value);
                $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

                if (preg_match($pattern, $contents) === 1) {
                    $contents = (string) preg_replace($pattern, $line, $contents, 1);
                    continue;
                }

                $contents = rtrim($contents, "\r\n") . PHP_EOL . $line . PHP_EOL;
            }

            if (file_put_contents($path, $contents) === false) {
                throw new RuntimeException('Unable to write updated values to .env.');
            }
        }

        /**
         * @return array<string, string>
         */
        private function parseFile(): array
        {
            $path = $this->resolvePath();

            if (! file_exists($path)) {
                return [];
            }

            $lines = file($path, FILE_IGNORE_NEW_LINES);

            if ($lines === false) {
                return [];
            }

            $values = [];

            foreach ($lines as $line) {
                $trimmed = trim($line);

                if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($line, '=')) {
                    continue;
                }

                [$key, $rawValue] = explode('=', $line, 2);
                $values[trim($key)] = $this->parseValue($rawValue);
            }

            return $values;
        }

        private function parseValue(string $value): string
        {
            $value = trim($value);

            if ($value === '') {
                return '';
            }

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"'))
                || (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $quote = $value[0];
                $inner = substr($value, 1, -1);

                if ($quote === '"') {
                    return stripcslashes($inner);
                }

                return str_replace(["\\'", '\\\\'], ["'", '\\'], $inner);
            }

            return $value;
        }

        private function formatValue(string $value): string
        {
            if ($value === '') {
                return '';
            }

            if (preg_match('/\s|#|=|["\']/', $value) === 1) {
                return '"' . addcslashes($value, "\\\"") . '"';
            }

            return $value;
        }

        private function resolvePath(): string
        {
            return base_path('.env');
        }
    };
};

$resolveAdminLogViewer = function () {
    return app(AdminLogViewer::class);
};

$storeLineWebhookEvent = function (array $attributes): void {
    if (! Schema::hasTable('line_webhook_events')) {
        return;
    }

    if (class_exists(LineWebhookEvent::class)) {
        LineWebhookEvent::query()->create($attributes);
        return;
    }

    DB::table('line_webhook_events')->insert([
        'event_type' => $attributes['event_type'] ?? null,
        'source_type' => $attributes['source_type'] ?? null,
        'group_id' => $attributes['group_id'] ?? null,
        'room_id' => $attributes['room_id'] ?? null,
        'user_id' => $attributes['user_id'] ?? null,
        'message_type' => $attributes['message_type'] ?? null,
        'destination' => $attributes['destination'] ?? null,
        'signature_valid' => $attributes['signature_valid'] ?? null,
        'headers' => isset($attributes['headers']) ? json_encode($attributes['headers'], JSON_UNESCAPED_UNICODE) : null,
        'payload' => isset($attributes['payload']) ? json_encode($attributes['payload'], JSON_UNESCAPED_UNICODE) : null,
        'raw_body' => $attributes['raw_body'] ?? null,
        'received_at' => $attributes['received_at'] ?? now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
};

$latestLineWebhookEvents = function (int $limit = 20) {
    if (! Schema::hasTable('line_webhook_events')) {
        return collect();
    }

    if (class_exists(LineWebhookEvent::class)) {
        return LineWebhookEvent::query()
            ->latest('received_at')
            ->limit($limit)
            ->get();
    }

    return DB::table('line_webhook_events')
        ->orderByDesc('received_at')
        ->limit($limit)
        ->get();
};

$buildArticleSlug = function (string $title, ?int $ignoreId = null): string {
    return Article::buildUniqueSlug($title, $ignoreId);
};

$resolvePlannedArticlePublishedAt = function (?string $slug, ?string $title): ?Carbon {
    return null;
};

$resolveArticleImageMeta = function (string $slug, ?Carbon $date = null): array {
    $resolvedDate = ($date?->copy() ?? Carbon::now('Asia/Bangkok'))->timezone('Asia/Bangkok');
    $year = $resolvedDate->format('Y');
    $month = $resolvedDate->format('m');
    $day = (int) $resolvedDate->format('j');
    $normalizedSlug = Str::lower(trim($slug));

    if (str_contains($normalizedSlug, 'lottery')) {
        $articleName = LotteryResult::slugForDate($resolvedDate);
    } else {
        $articleName = $normalizedSlug !== '' ? $normalizedSlug : 'article';
    }

    $directory = sprintf('articles/%s/%s', $year, $articleName);

    return [
        'directory' => $directory,
        'article_name' => $articleName,
        'square_path' => sprintf('%s/%s.png', $directory, $articleName),
        'cover_path' => sprintf('%s/%s_cover.png', $directory, $articleName),
    ];
};

$resolveLotteryResultForArticle = function (Article $article): ?LotteryResult {
    return LotteryResult::findForSlug($article->slug);
};

$resolveAnalysisPhone = function (Request $request) {
    $phone = preg_replace('/\D+/', '', (string) $request->query('phone', '')) ?? '';

    if (strlen($phone) !== PhoneNumber::PHONE_NUMBER_LENGTH) {
        return [
            redirect()
                ->route('home')
                ->withInput(['phone' => $phone])
                ->withErrors(['phone' => 'กรุณากรอกเบอร์มือถือให้ครบ 10 หลัก']),
            null,
        ];
    }

    return [null, $phone];
};

$normalizeServiceType = function (?string $serviceType): string {
    return trim(strtolower((string) $serviceType)) === PhoneNumber::SERVICE_TYPE_PREPAID
        ? PhoneNumber::SERVICE_TYPE_PREPAID
        : PhoneNumber::SERVICE_TYPE_POSTPAID;
};

$defaultOrderStatus = function (string $serviceType): string {
    return CustomerOrder::defaultStatusForServiceType($serviceType);
};

$logPhoneNumberStatusChange = function (PhoneNumber $phoneNumber, ?string $fromStatus, ?int $userId = null, ?int $orderId = null) {
    $toStatus = (string) $phoneNumber->status;
    $fromStatus = $fromStatus !== null ? (string) $fromStatus : null;

    if ($fromStatus === $toStatus) {
        return;
    }

    $action = match ($toStatus) {
        PhoneNumber::STATUS_SOLD => 'sell',
        PhoneNumber::STATUS_ACTIVE => 'release',
        PhoneNumber::STATUS_UNACTIVE => 'deactivate',
        default => 'hold',
    };

    PhoneNumberStatusLog::query()->create([
        'phone_number_id' => $phoneNumber->id,
        'user_id' => $userId,
        'order_id' => $orderId,
        'action' => $action,
        'from_status' => $fromStatus,
        'to_status' => $toStatus,
    ]);
};

$syncPhoneNumberStatusFromOrder = function (CustomerOrder $order, ?int $userId = null) use ($logPhoneNumberStatusChange) {
    $phoneNumber = $order->phone_number_id !== null
        ? $order->phoneNumber()->first()
        : null;

    if (! $phoneNumber) {
        $orderedNumber = preg_replace('/\D+/', '', (string) $order->ordered_number) ?? '';
        if ($orderedNumber === '') {
            return;
        }

        $phoneNumber = PhoneNumber::query()
            ->where('phone_number', $orderedNumber)
            ->first();
    }

    if (! $phoneNumber) {
        return;
    }

    $targetStatus = CustomerOrder::resolvePhoneNumberStatus($order->status);
    if ($targetStatus === null) {
        return;
    }

    if ($phoneNumber->status === $targetStatus) {
        return;
    }

    $fromStatus = $phoneNumber->status;

    $phoneNumber->update([
        'status' => $targetStatus,
    ]);

    $logPhoneNumberStatusChange($phoneNumber, $fromStatus, $userId, $order->id);
};

Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/robots.txt', function () {
    $robots = implode("\n", [
        'User-agent: facebookexternalhit',
        'Disallow:',
        '',
        'User-agent: Facebot',
        'Disallow:',
        '',
        'User-agent: *',
        'Disallow:',
        '',
        'Sitemap: https://supernumber.co.th/sitemap.xml',
        '',
    ]);

    return response($robots, 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->name('robots');
Route::get('/fb-crawler-test', function () {
    return response()->view('fb-crawler-test')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache');
})->name('fb-crawler-test');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::view('/under-construction', 'under-construction')->name('under-construction');
Route::redirect('/underconsturter', '/under-construction');

Route::get('/numbers', [PublicController::class, 'numbers'])->name('numbers.index');

Route::get('/articles', [PublicController::class, 'articles'])->name('articles.index');

Route::get('/articles/preview/love-number-pairs', [PublicController::class, 'previewLoveNumberPairs'])
    ->name('articles.preview.love-number-pairs');

Route::get('/articles/preview/{article}', function (Request $request, Article $article) use ($resolveLotteryResultForArticle) {
    if (! $request->hasValidSignature()) {
        abort(403);
    }

    $article->load([
        'approvedComments' => fn ($query) => $query->latest('id'),
    ]);

    $lotteryResult = $resolveLotteryResultForArticle($article);

    return view('articles.show', compact('article', 'lotteryResult'));
})->name('articles.signed-preview');

Route::get('/articles/{slug}', [PublicController::class, 'showArticle'])->name('articles.show');
Route::post('/lottery/check', [PublicController::class, 'checkLottery'])->name('lottery.check');

Route::post('/articles/{slug}/comments', [PublicController::class, 'storeArticleComment'])
    ->middleware('throttle:article-comments')
    ->name('articles.comments.store');

Route::post('/articles/{slug}/track-share', function (Request $request, string $slug) {
    $validated = $request->validate(['platform' => 'required|in:facebook,twitter,line,whatsapp,copy']);
    $article = \App\Models\Article::where('slug', $slug)->firstOrFail();
    \App\Models\ArticleShare::create(['article_id' => $article->id, 'platform' => $validated['platform']]);
    return response()->json(['success' => true]);
})->middleware('throttle:60,1')->name('articles.track-share');

Route::get('/evaluate', [PublicController::class, 'evaluate'])->name('evaluate');

Route::get('/evaluateBadNumber', [PublicController::class, 'evaluateBad'])->name('evaluate.bad');

Route::get('/tiers', [PublicController::class, 'tiers'])->name('tiers');
Route::get('/videos', fn () => view('videos'))->name('videos');

Route::get('/estimate', function () {
    return view('estimate');
})->name('estimate');

Route::get('/estimate/results/{estimateLead}', function (EstimateLead $estimateLead) {
    $result = app(EstimateRecommendationService::class)->buildResult($estimateLead);

    return view('estimate-results', $result);
})->middleware('signed')->name('estimate.results');

Route::get('/estimate/processing/{estimateLead}', function (EstimateLead $estimateLead) {
    return view('estimate-processing', [
        'lead' => $estimateLead,
        'resultsUrl' => URL::signedRoute('estimate.results', $estimateLead),
    ]);
})->middleware('signed')->name('estimate.processing');

Route::get('/sales-documents', function () {
    return redirect()->route('admin.sales-documents');
})->name('sales-documents');

Route::get('/contact-us', [PublicController::class, 'contact'])->name('contact');
Route::post('/contact-us', [PublicController::class, 'storeContact'])->middleware('throttle:contact-messages')->name('contact.store');

Route::get('/privacy-policy', [PublicController::class, 'privacy'])->name('privacy');

Route::post('/estimate', function (Request $request) use ($safelyRunLineNotification) {
    // 1. Honeypot Validation
    if (trim((string) $request->input('website', '')) !== '') {
        Log::info('Blocked estimate form submission via honeypot.', [
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('estimate')
            ->with('estimate_status_message', 'วิเคราะห์ข้อมูลเสร็จเรียบร้อยแล้ว กำลังนำส่งผลลัพธ์...');
    }

    // 2. Turnstile Site Key & Verifier Check
    $turnstileVerifier = app(TurnstileVerifier::class);
    $rules = [
        'first_name' => ['required', 'string', 'max:120'],
        'last_name' => ['required', 'string', 'max:120'],
        'gender' => ['nullable', Rule::in(['male', 'female'])],
        'birthday' => ['nullable', 'date'],
        'work_type' => ['required', Rule::in(array_keys(EstimateLead::workTypeLabels()))],
        'current_phone' => ['nullable', 'string', 'max:20'],
        'main_phone' => ['required', 'string', 'max:20'],
        'email' => ['required', 'email', 'max:255'],
        'goal' => ['required', Rule::in(array_keys(EstimateLead::goalLabels()))],
    ];

    if ($turnstileVerifier->isEnabled()) {
        $rules['cf-turnstile-response'] = ['required'];
    }

    $data = $request->validate($rules);

    if ($turnstileVerifier->isEnabled()) {
        $token = (string) $request->input('cf-turnstile-response', '');
        $isVerified = $turnstileVerifier->verify($token, $request->ip());

        if (! $isVerified) {
            return redirect()
                ->route('estimate')
                ->withInput($request->except('_token'))
                ->withErrors(['cf-turnstile-response' => 'การยืนยันตัวตนไม่สำเร็จ กรุณาลองใหม่อีกครั้ง']);
        }
    }

    // 3. Heuristic Filtering: Gibberish Name Check
    $firstName = trim((string) $data['first_name']);
    $lastName = trim((string) $data['last_name']);
    $isGibberish = false;

    foreach ([$firstName, $lastName] as $name) {
        if (preg_match('/^[A-Za-z]{15,}$/', $name)) {
            $upperCount = preg_match_all('/[A-Z]/', $name);
            $lowerCount = preg_match_all('/[a-z]/', $name);
            if ($upperCount >= 3 && $lowerCount >= 3) {
                $isGibberish = true;
            }
        }
    }

    if ($isGibberish) {
        Log::info('Blocked estimate lead submission due to gibberish name.', [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('estimate')
            ->with('estimate_status_message', 'วิเคราะห์ข้อมูลเสร็จเรียบร้อยแล้ว กำลังนำส่งผลลัพธ์...');
    }

    // 4. Heuristic Filtering: Gmail Dot Count Check
    $email = trim((string) $data['email']);
    $emailParts = explode('@', $email);
    if (count($emailParts) === 2 && strtolower($emailParts[1]) === 'gmail.com') {
        $username = $emailParts[0];
        $dotCount = substr_count($username, '.');
        if ($dotCount >= 4) {
            Log::info('Blocked estimate lead submission due to excessive dots in Gmail address.', [
                'email' => $email,
                'ip_address' => $request->ip(),
            ]);

            return redirect()
                ->route('estimate')
                ->with('estimate_status_message', 'วิเคราะห์ข้อมูลเสร็จเรียบร้อยแล้ว กำลังนำส่งผลลัพธ์...');
        }
    }

    $digitsOnly = static fn (?string $value): string => preg_replace('/\D+/', '', (string) $value) ?? '';
    $currentPhone = $digitsOnly($data['current_phone'] ?? null);
    $mainPhone = $digitsOnly($data['main_phone'] ?? null);

    if ($mainPhone === '' || strlen($mainPhone) !== PhoneNumber::PHONE_NUMBER_LENGTH) {
        return redirect()
            ->route('estimate')
            ->withInput($request->except('_token'))
            ->withErrors(['main_phone' => 'กรุณากรอกเบอร์ที่ใช้งานมากที่สุดให้ครบ 10 หลัก']);
    }

    $lead = EstimateLead::query()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'gender' => $data['gender'] ?? null,
        'birthday' => $data['birthday'] ?? null,
        'work_type' => $data['work_type'] ?? null,
        'current_phone' => $currentPhone !== '' ? $currentPhone : null,
        'main_phone' => $mainPhone,
        'email' => $email,
        'goal' => $data['goal'] ?? null,
        'ip_address' => $request->ip(),
        'user_agent' => substr((string) $request->userAgent(), 0, 65535),
        'submitted_at' => Carbon::now(),
    ]);

    app(CustomerSubmissionRecorder::class)->record($request, CustomerSubmission::FORM_ESTIMATE, [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'gender' => $data['gender'] ?? null,
        'birthday' => $data['birthday'] ?? null,
        'work_type' => $data['work_type'] ?? null,
        'current_phone' => $currentPhone !== '' ? $currentPhone : null,
        'main_phone' => $mainPhone,
        'email' => $email,
        'goal' => $data['goal'] ?? null,
        'estimate_lead_id' => $lead->id,
    ]);

    $safelyRunLineNotification(
        fn () => app(LineEstimateLeadNotifier::class)->sendSubmitted($lead),
        'Estimate lead LINE notification failed.',
        ['estimate_lead_id' => $lead->id]
    );

    return redirect()
        ->to(URL::signedRoute('estimate.processing', $lead));
})->middleware('throttle:estimate-leads')->name('estimate.store');

Route::redirect('/good-number', '/numbers');

Route::get('/book', function () {
    $orderedNumber = preg_replace('/\D+/', '', (string) request('number', '')) ?? '';
    if ($orderedNumber === '') {
        abort(404);
    }

    $currentNumber = PhoneNumber::query()
        ->with('package')
        ->where('phone_number', $orderedNumber)
        ->firstOrFail();

    if (! in_array($currentNumber->status, [PhoneNumber::STATUS_ACTIVE, PhoneNumber::STATUS_HOLD], true)) {
        abort(404);
    }

    $packagePlanName = trim((string) $currentNumber->plan_name) ?: PhoneNumber::PACKAGE_NAME;
    $serviceType = $currentNumber->service_type;

    return view('book', compact('currentNumber', 'packagePlanName', 'serviceType'));
})->name('book');

$normalizeOrderCustomerDetails = static function (array $data, string $currentPhone, string $zipcode): array {
    return [
        'title_prefix' => trim((string) ($data['title_prefix'] ?? '')),
        'first_name' => trim((string) ($data['first_name'] ?? '')),
        'last_name' => trim((string) ($data['last_name'] ?? '')),
        'email' => trim((string) ($data['email'] ?? '')),
        'current_phone' => $currentPhone,
        'shipping_address_line' => trim((string) ($data['shipping_address_line'] ?? '')),
        'district' => trim((string) ($data['district'] ?? '')),
        'amphoe' => trim((string) ($data['amphoe'] ?? '')),
        'province' => trim((string) ($data['province'] ?? '')),
        'zipcode' => $zipcode,
    ];
};

$applyReferralAndDiscount = function (CustomerOrder $order, array $packageSnapshot): void {
    $refCode = session('captured_referral_code') ?? request()->cookie('captured_referral_code');
    $initialPrice = (float) ($packageSnapshot['initial_payment_price'] ?? 0);

    if ($refCode && ! $order->referral_code_used) {
        $seller = User::where('role', User::ROLE_SALE)
            ->where('sale_status', User::SALE_STATUS_APPROVED)
            ->where('referral_code', $refCode)
            ->first();

        if ($seller) {
            $order->referral_code_used = $refCode;
            $order->seller_user_id = $seller->id;
            $order->discount_applied = 100.00;
            $order->net_amount = max(0.00, $initialPrice - 100.00);
            return;
        }
    }

    if (! $order->referral_code_used) {
        $order->net_amount = $initialPrice;
        $order->discount_applied = 0.00;
    }
};

$validatePrepaidOrderCustomerDetails = static function (array $customerDetails): void {
    validator($customerDetails, [
        'title_prefix' => ['required', 'string', 'max:50'],
        'first_name' => ['required', 'string', 'max:120'],
        'last_name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:255'],
        'current_phone' => ['required', 'digits:10'],
        'shipping_address_line' => ['required', 'string', 'max:255'],
        'district' => ['required', 'string', 'max:120'],
        'amphoe' => ['required', 'string', 'max:120'],
        'province' => ['required', 'string', 'max:120'],
        'zipcode' => ['required', 'digits:5'],
    ], [
        'title_prefix.required' => 'กรุณาเลือกคำนำหน้าชื่อ',
        'first_name.required' => 'กรุณากรอกชื่อ',
        'last_name.required' => 'กรุณากรอกนามสกุล',
        'email.required' => 'กรุณากรอกอีเมลล์',
        'email.email' => 'กรุณากรอกอีเมลล์ให้ถูกต้อง',
        'current_phone.required' => 'กรุณากรอกเบอร์มือถือปัจจุบัน',
        'current_phone.digits' => 'กรุณากรอกเบอร์มือถือปัจจุบันให้ครบ 10 หลัก',
        'shipping_address_line.required' => 'กรุณากรอกที่อยู่ที่จัดส่ง',
        'district.required' => 'กรุณากรอกตำบล / แขวง',
        'amphoe.required' => 'กรุณากรอกอำเภอ / เขต',
        'province.required' => 'กรุณากรอกจังหวัด',
        'zipcode.required' => 'กรุณากรอกรหัสไปรษณีย์',
        'zipcode.digits' => 'กรุณากรอกรหัสไปรษณีย์ให้ครบ 5 หลัก',
    ])->validate();
};

$buildOrderPackageSnapshot = static function (PhoneNumber $phoneNumber, string $serviceType): array {
    $initialPayment = $phoneNumber->initial_payment_amount;

    if ($initialPayment === null || $initialPayment < 1) {
        throw ValidationException::withMessages([
            'selected_package' => $serviceType === PhoneNumber::SERVICE_TYPE_PREPAID
                ? 'ไม่พบราคาขายของเบอร์เติมเงิน'
                : 'ไม่พบยอดจ่ายก้อนแรกของเบอร์รายเดือน',
        ]);
    }

    if ($serviceType === PhoneNumber::SERVICE_TYPE_PREPAID) {
        return [
            'selected_package' => $initialPayment,
            'package_id' => null,
            'package_code' => null,
            'package_name' => null,
            'monthly_price' => null,
            'initial_payment_price' => $initialPayment,
        ];
    }

    $package = $phoneNumber->package;
    $monthlyPrice = $package?->monthly_price ?? $phoneNumber->monthly_package_price;
    if ($monthlyPrice === null || $monthlyPrice < 1) {
        throw ValidationException::withMessages([
            'selected_package' => 'ไม่พบแพ็กเกจรายเดือนของเบอร์นี้',
        ]);
    }

    return [
        'selected_package' => $initialPayment,
        'package_id' => $package?->id,
        'package_code' => $package?->code,
        'package_name' => $package?->name ?: (trim((string) $phoneNumber->plan_name) ?: PhoneNumber::PACKAGE_NAME),
        'monthly_price' => $monthlyPrice,
        'initial_payment_price' => $initialPayment,
    ];
};

Route::post('/book/save-step2', function (Request $request) use ($defaultOrderStatus, $normalizeServiceType, $storeOrderPaymentSlip, $safelyRunLineNotification, $syncPhoneNumberStatusFromOrder, $normalizeOrderCustomerDetails, $validatePrepaidOrderCustomerDetails, $buildOrderPackageSnapshot, $applyReferralAndDiscount) {
    $data = $request->validate([
        'saved_order_id' => ['nullable', 'integer'],
        'ordered_number' => ['required', 'string', 'max:20'],
        'selected_package' => ['required', 'integer', 'min:1'],
        'title_prefix' => ['nullable', 'string', 'max:50'],
        'first_name' => ['nullable', 'string', 'max:120'],
        'last_name' => ['nullable', 'string', 'max:120'],
        'email' => ['nullable', 'email', 'max:255'],
        'current_phone' => ['nullable', 'string', 'max:20'],
        'shipping_address_line' => ['nullable', 'string', 'max:255'],
        'district' => ['nullable', 'string', 'max:120'],
        'amphoe' => ['nullable', 'string', 'max:120'],
        'province' => ['nullable', 'string', 'max:120'],
        'zipcode' => ['nullable', 'string', 'max:10'],
        'appointment_date' => ['nullable', 'date'],
        'appointment_time_slot' => ['nullable', 'string', 'max:40'],
        'payment_slip' => ['required', 'file', 'mimes:jpg,jpeg,png,heic,heif,pdf', 'max:10240'],
    ]);

    $digitsOnly = static fn (?string $value): string => preg_replace('/\D+/', '', (string) $value) ?? '';
    $orderedNumber = $digitsOnly($data['ordered_number']);
    $currentPhone = $digitsOnly($data['current_phone'] ?? null);
    $zipcode = $digitsOnly($data['zipcode'] ?? null);
    $customerDetails = $normalizeOrderCustomerDetails($data, $currentPhone, $zipcode);

    $orderId = isset($data['saved_order_id']) ? (int) $data['saved_order_id'] : 0;
    $order = $orderId > 0 ? CustomerOrder::query()->find($orderId) : null;
    if (! $order) {
        $order = new CustomerOrder();
    }
    $isNewOrder = ! $order->exists;

    $currentNumber = PhoneNumber::query()
        ->with('package')
        ->where('phone_number', $orderedNumber)
        ->first();

    if (! $currentNumber) {
        throw ValidationException::withMessages([
            'ordered_number' => 'ไม่พบเบอร์ในระบบ',
        ]);
    }

    $serviceType = $normalizeServiceType($currentNumber->service_type);

    if ($serviceType === PhoneNumber::SERVICE_TYPE_PREPAID) {
        $validatePrepaidOrderCustomerDetails($customerDetails);
    }

    $isSameSavedOrder = $order->exists
        && $orderedNumber !== ''
        && $orderedNumber === (preg_replace('/\D+/', '', (string) $order->ordered_number) ?? '');

    if (! $isSameSavedOrder && $currentNumber->status !== PhoneNumber::STATUS_ACTIVE) {
        throw ValidationException::withMessages([
            'ordered_number' => 'เบอร์นี้ไม่พร้อมสั่งซื้อแล้ว',
        ]);
    }

    $packageSnapshot = $buildOrderPackageSnapshot($currentNumber, $serviceType);

    $order->fill([
        'phone_number_id' => $currentNumber->id,
        'ordered_number' => $orderedNumber !== '' ? $orderedNumber : trim((string) $data['ordered_number']),
        'service_type' => $serviceType,
        ...$packageSnapshot,
        'title_prefix' => $customerDetails['title_prefix'] !== '' ? $customerDetails['title_prefix'] : null,
        'first_name' => $customerDetails['first_name'] !== '' ? $customerDetails['first_name'] : null,
        'last_name' => $customerDetails['last_name'] !== '' ? $customerDetails['last_name'] : null,
        'email' => $customerDetails['email'] !== '' ? $customerDetails['email'] : null,
        'current_phone' => $customerDetails['current_phone'] !== '' ? $customerDetails['current_phone'] : null,
        'shipping_address_line' => $customerDetails['shipping_address_line'] !== '' ? $customerDetails['shipping_address_line'] : null,
        'district' => $customerDetails['district'] !== '' ? $customerDetails['district'] : null,
        'amphoe' => $customerDetails['amphoe'] !== '' ? $customerDetails['amphoe'] : null,
        'province' => $customerDetails['province'] !== '' ? $customerDetails['province'] : null,
        'zipcode' => $customerDetails['zipcode'] !== '' ? $customerDetails['zipcode'] : null,
        'appointment_date' => $serviceType === PhoneNumber::SERVICE_TYPE_PREPAID ? null : ($data['appointment_date'] ?? null),
        'appointment_time_slot' => $serviceType === PhoneNumber::SERVICE_TYPE_PREPAID
            ? null
            : (trim((string) ($data['appointment_time_slot'] ?? '')) ?: null),
        'payment_slip_path' => trim((string) $order->payment_slip_path) !== '' ? $order->payment_slip_path : '__pending__',
        'status' => $defaultOrderStatus($serviceType),
    ]);
    $applyReferralAndDiscount($order, $packageSnapshot);
    $order->save();
    $order->payment_slip_path = $storeOrderPaymentSlip($order, $request->file('payment_slip'));
    $order->save();

    $syncPhoneNumberStatusFromOrder($order);

    if ($isNewOrder) {
        $safelyRunLineNotification(
            fn () => app(LineOrderNotifier::class)->sendOrderSubmitted($order),
            'Order LINE notification failed during step 2 save.',
            ['order_id' => $order->id]
        );
    }

    return response()->json([
        'ok' => true,
        'order_id' => $order->id,
        'message' => 'บันทึกคำสั่งซื้อเรียบร้อยแล้ว',
    ]);
})->name('book.save-step2');

Route::post('/book', function (Request $request) use ($defaultOrderStatus, $normalizeServiceType, $storeOrderPaymentSlip, $safelyRunLineNotification, $syncPhoneNumberStatusFromOrder, $normalizeOrderCustomerDetails, $validatePrepaidOrderCustomerDetails, $buildOrderPackageSnapshot, $applyReferralAndDiscount) {
    $data = $request->validate([
        'saved_order_id' => ['nullable', 'integer'],
        'ordered_number' => ['required', 'string', 'max:20'],
        'selected_package' => ['required', 'integer', 'min:1'],
        'title_prefix' => ['nullable', 'string', 'max:50'],
        'first_name' => ['nullable', 'string', 'max:120'],
        'last_name' => ['nullable', 'string', 'max:120'],
        'email' => ['nullable', 'email', 'max:255'],
        'current_phone' => ['nullable', 'string', 'max:20'],
        'shipping_address_line' => ['nullable', 'string', 'max:255'],
        'district' => ['nullable', 'string', 'max:120'],
        'amphoe' => ['nullable', 'string', 'max:120'],
        'province' => ['nullable', 'string', 'max:120'],
        'zipcode' => ['nullable', 'string', 'max:10'],
        'appointment_date' => ['nullable', 'date'],
        'appointment_time_slot' => ['nullable', 'string', 'max:40'],
        'payment_slip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,heic,heif,pdf', 'max:10240', 'required_without:saved_order_id'],
    ]);

    $digitsOnly = static fn (?string $value): string => preg_replace('/\D+/', '', (string) $value) ?? '';
    $orderedNumber = $digitsOnly($data['ordered_number']);
    $currentPhone = $digitsOnly($data['current_phone'] ?? null);
    $zipcode = $digitsOnly($data['zipcode'] ?? null);
    $customerDetails = $normalizeOrderCustomerDetails($data, $currentPhone, $zipcode);

    $orderId = isset($data['saved_order_id']) ? (int) $data['saved_order_id'] : 0;
    $order = $orderId > 0 ? CustomerOrder::query()->find($orderId) : null;
    if (! $order) {
        $order = new CustomerOrder();
    }
    $isNewOrder = ! $order->exists;

    $currentNumber = PhoneNumber::query()
        ->with('package')
        ->where('phone_number', $orderedNumber)
        ->first();

    if (! $currentNumber) {
        throw ValidationException::withMessages([
            'ordered_number' => 'ไม่พบเบอร์ในระบบ',
        ]);
    }

    $serviceType = $normalizeServiceType($currentNumber->service_type);

    if ($serviceType === PhoneNumber::SERVICE_TYPE_PREPAID) {
        $validatePrepaidOrderCustomerDetails($customerDetails);
    }

    $isSameSavedOrder = $order->exists
        && $orderedNumber !== ''
        && $orderedNumber === (preg_replace('/\D+/', '', (string) $order->ordered_number) ?? '');

    if (! $isSameSavedOrder && $currentNumber->status !== PhoneNumber::STATUS_ACTIVE) {
        throw ValidationException::withMessages([
            'ordered_number' => 'เบอร์นี้ไม่พร้อมสั่งซื้อแล้ว',
        ]);
    }

    $packageSnapshot = $buildOrderPackageSnapshot($currentNumber, $serviceType);

    $slipPath = $order->payment_slip_path;
    if (! $slipPath && ! $request->hasFile('payment_slip')) {
        return back()
            ->withErrors(['payment_slip' => 'โปรดแนบหลักฐานการโอนเงินเพื่อสั่งซื้อเบอร์'])
            ->withInput();
    }

    $order->fill([
        'phone_number_id' => $currentNumber->id,
        'ordered_number' => $orderedNumber !== '' ? $orderedNumber : trim((string) $data['ordered_number']),
        'service_type' => $serviceType,
        ...$packageSnapshot,
        'title_prefix' => $customerDetails['title_prefix'] !== '' ? $customerDetails['title_prefix'] : null,
        'first_name' => $customerDetails['first_name'] !== '' ? $customerDetails['first_name'] : null,
        'last_name' => $customerDetails['last_name'] !== '' ? $customerDetails['last_name'] : null,
        'email' => $customerDetails['email'] !== '' ? $customerDetails['email'] : null,
        'current_phone' => $customerDetails['current_phone'] !== '' ? $customerDetails['current_phone'] : null,
        'shipping_address_line' => $customerDetails['shipping_address_line'] !== '' ? $customerDetails['shipping_address_line'] : null,
        'district' => $customerDetails['district'] !== '' ? $customerDetails['district'] : null,
        'amphoe' => $customerDetails['amphoe'] !== '' ? $customerDetails['amphoe'] : null,
        'province' => $customerDetails['province'] !== '' ? $customerDetails['province'] : null,
        'zipcode' => $customerDetails['zipcode'] !== '' ? $customerDetails['zipcode'] : null,
        'appointment_date' => $serviceType === PhoneNumber::SERVICE_TYPE_PREPAID ? null : ($data['appointment_date'] ?? null),
        'appointment_time_slot' => $serviceType === PhoneNumber::SERVICE_TYPE_PREPAID
            ? null
            : (trim((string) ($data['appointment_time_slot'] ?? '')) ?: null),
        'payment_slip_path' => $slipPath ?: '__pending__',
        'status' => $defaultOrderStatus($serviceType),
    ]);
    $applyReferralAndDiscount($order, $packageSnapshot);
    $order->save();

    if ($request->hasFile('payment_slip')) {
        $order->payment_slip_path = $storeOrderPaymentSlip($order, $request->file('payment_slip'));
        $order->save();
    }

    $syncPhoneNumberStatusFromOrder($order);

    if ($isNewOrder) {
        $safelyRunLineNotification(
            fn () => app(LineOrderNotifier::class)->sendOrderSubmitted($order),
            'Order LINE notification failed during final submit.',
            ['order_id' => $order->id]
        );
    }

    return redirect()
        ->route('book', [
            'number' => $data['ordered_number'],
            'package' => $packageSnapshot['monthly_price'] ?? $packageSnapshot['initial_payment_price'],
        ])
        ->with('status_message', 'บันทึกคำสั่งซื้อเรียบร้อยแล้ว เจ้าหน้าที่จะติดต่อกลับโดยเร็วที่สุด');
})->name('book.submit');

Route::post('/line/webhook', function (Request $request) use ($storeLineWebhookEvent) {
    $rawBody = (string) $request->getContent();
    $headers = $request->headers->all();
    $channelSecret = trim((string) config('services.line.channel_secret', ''));
    $signature = (string) $request->header('x-line-signature', '');
    $signatureValid = null;

    if ($channelSecret !== '') {
        $expectedSignature = base64_encode(hash_hmac('sha256', $rawBody, $channelSecret, true));
        $signatureValid = hash_equals($expectedSignature, $signature);
    }

    $payload = json_decode($rawBody, true);
    $payload = is_array($payload) ? $payload : [];

    if (Schema::hasTable('line_webhook_events')) {
        $events = is_array($payload['events'] ?? null) && $payload['events'] !== []
            ? $payload['events']
            : [null];

        foreach ($events as $event) {
            $eventPayload = is_array($event) ? $event : [];
            $source = is_array($eventPayload['source'] ?? null) ? $eventPayload['source'] : [];
            $message = is_array($eventPayload['message'] ?? null) ? $eventPayload['message'] : [];

            $storeLineWebhookEvent([
                'event_type' => is_string($eventPayload['type'] ?? null) ? $eventPayload['type'] : ($signatureValid === false ? 'invalid_signature' : 'webhook_call'),
                'source_type' => is_string($source['type'] ?? null) ? $source['type'] : null,
                'group_id' => is_string($source['groupId'] ?? null) ? $source['groupId'] : null,
                'room_id' => is_string($source['roomId'] ?? null) ? $source['roomId'] : null,
                'user_id' => is_string($source['userId'] ?? null) ? $source['userId'] : null,
                'message_type' => is_string($message['type'] ?? null) ? $message['type'] : null,
                'destination' => is_string($payload['destination'] ?? null) ? $payload['destination'] : null,
                'signature_valid' => $signatureValid,
                'headers' => $headers,
                'payload' => $eventPayload !== [] ? $eventPayload : $payload,
                'raw_body' => $rawBody,
                'received_at' => now(),
            ]);
        }
    }

    if ($channelSecret !== '' && $signatureValid === false) {
        return response()->json(['ok' => false, 'message' => 'Invalid signature.'], 403);
    }

    return response()->json(['ok' => true]);
})->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->name('line.webhook');

Route::get('/line/payment-slips/{order}', function (Request $request, CustomerOrder $order) use ($resolveOrderPaymentSlip) {
    if (! $request->hasValidSignature(false)) {
        abort(403);
    }

    $paymentSlip = $resolveOrderPaymentSlip($order);

    if ($paymentSlip['external_url']) {
        return redirect()->away($paymentSlip['external_url']);
    }

    if (! $paymentSlip['exists'] || ! $paymentSlip['absolute_path']) {
        abort(404);
    }

    $headers = [];

    if ($paymentSlip['mime_type']) {
        $headers['Content-Type'] = $paymentSlip['mime_type'];
    }

    return response()->file($paymentSlip['absolute_path'], $headers);
})->name('line.payment-slip');

Route::get('/line/lottery-results/{lotteryResult}/image', function (Request $request, LotteryResult $lotteryResult) {
    if (! $request->hasValidSignature(false)) {
        abort(403);
    }

    return app(LineLotteryImageService::class)->toResponse($lotteryResult->loadMissing('prizes'));
})->name('line.lottery-result-image');

$resolveTestDiscovery = function () {
    return app(\App\Services\TestDiscoveryService::class);
};

Route::prefix('admin')->name('admin.')->group(function () use (

    $currentAdmin,
    $ensureAdmin,
    $ensureDocumentOfficer,
    $buildArticleSlug,
    $resolveLotteryResultForArticle,
    $resolvePlannedArticlePublishedAt,
    $resolveArticleImageMeta,
    $resolveOrderPaymentSlip,
    $rejectAdminLogin,
    $safelyRunLineNotification,
    $resolveEnvironmentEditor,
    $resolveAdminLogViewer,
    $latestLineWebhookEvents,
    $storeOrderPaymentSlip,
    $logPhoneNumberStatusChange,
    $normalizeServiceType,
    $syncPhoneNumberStatusFromOrder,
    $sanitizeArticleContent,
    $articleColumnExists,
    $ensurePublicStorageLink,
    $decodeBase64Image,
    $moveTmpImagesToPermanent,
    $prepareCardSectionsForStorage,
    $prepareLineBroadcastBubblesForStorage,
    $resolveTestDiscovery
) {
    Route::get('/mobile-handoff/{token}', function (Request $request, string $token) {
        $payload = Cache::pull('mobile_admin_handoff:' . $token);

        if (! is_array($payload)) {
            abort(403);
        }

        $userId = $payload['user_id'] ?? null;
        $user = is_numeric($userId) ? User::find((int) $userId) : null;

        if (! $user || ! $user->canAccessAdminPanel()) {
            abort(403);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'admin_authenticated' => true,
            'admin_user_id' => $user->id,
            'admin_user_name' => $user->name,
            'admin_user_role' => $user->role,
        ]);

        $target = (string) ($payload['target'] ?? 'saved-sales-documents');
        $documentType = ($payload['document_type'] ?? null) === 'invoice' ? 'invoice' : 'quotation';

        return match ($target) {
            'sales-documents-quick' => redirect()->route('admin.sales-documents-quick', [
                'document_type' => $documentType,
            ]),
            'sales-documents' => redirect()->route('admin.sales-documents', [
                'document_type' => $documentType,
            ]),
            default => redirect()->route('admin.saved-sales-documents.index'),
        };
    })->name('mobile-handoff');

    Route::get('/login', function (Request $request) use ($currentAdmin) {
        if ($currentAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return response()
            ->view('admin.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Fri, 01 Jan 1990 00:00:00 GMT');
    })->name('login');

    Route::post('/login', function (Request $request) use ($rejectAdminLogin) {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $username = trim($credentials['username']);
        $user = User::query()
            ->where('username', $username)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return $rejectAdminLogin($request);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['username' => 'บัญชีของคุณยังรอการอนุมัติ หรือถูกปิดการใช้งาน กรุณาติดต่อ Manager']);
        }

        if (! $user->canAccessAdminPanel()) {
            return $rejectAdminLogin($request);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'admin_authenticated' => true,
            'admin_user_id' => $user->id,
            'admin_user_name' => $user->name,
            'admin_user_role' => $user->role,
        ]);

        if ($user->isDocumentOfficer()) {
            return redirect()->route('admin.saved-sales-documents.index');
        }

        return redirect()->route('admin.dashboard');
    })->name('login.attempt');

    Route::match(['get', 'post'], '/logout', function (Request $request) {
        $request->session()->forget([
            'admin_authenticated',
            'admin_user_id',
            'admin_user_name',
            'admin_user_role',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    })->name('logout');

    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    })->name('home');

    Route::get('/dashboard', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (session('admin_user_role') === User::ROLE_DOCUMENT_OFFICER) {
            return redirect()->route('admin.saved-sales-documents.index');
        }

        $stats = [
            'numbers_total' => PhoneNumber::query()->count(),
            'numbers_active' => PhoneNumber::query()->where('status', PhoneNumber::STATUS_ACTIVE)->count(),
            'numbers_hold' => PhoneNumber::query()->where('status', PhoneNumber::STATUS_HOLD)->count(),
            'orders_processing' => CustomerOrder::query()->where('status', CustomerOrder::STATUS_PROCESSING)->count(),
            'comments_pending' => ArticleComment::query()->where('status', ArticleComment::STATUS_PENDING)->count(),
            'estimate_leads_total' => EstimateLead::query()->count(),
            'contact_messages_total' => ContactMessage::query()->count(),
        ];

        $recentOrders = CustomerOrder::query()
            ->latest('id')
            ->limit(5)
            ->get();

        $recentEstimateLeads = EstimateLead::query()
            ->latest('id')
            ->limit(5)
            ->get();

        $pendingComments = ArticleComment::query()
            ->with('article:id,title,slug')
            ->where('status', ArticleComment::STATUS_PENDING)
            ->latest('id')
            ->limit(5)
            ->get();

        $recentContactMessages = ContactMessage::query()
            ->latest('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'recentOrders',
            'recentEstimateLeads',
            'pendingComments',
            'recentContactMessages'
        ));
    })->name('dashboard');

    Route::get('/register', [\App\Http\Controllers\Admin\RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Admin\RegisterController::class, 'register'])->name('register.store');

    Route::get('/pending', function () {
        return view('admin.pending');
    })->name('pending');

    Route::get('/import-numbers', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin('manager')) return $redirect;
        return (new \App\Http\Controllers\Admin\PhoneNumberImportController())->index();
    })->name('import-numbers');

    Route::get('/import-numbers/sample', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin('manager')) return $redirect;
        return (new \App\Http\Controllers\Admin\PhoneNumberImportController())->downloadSample();
    })->name('import-numbers.sample');

    Route::post('/import-numbers', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin('manager')) return $redirect;
        return (new \App\Http\Controllers\Admin\PhoneNumberImportController())->store($request);
    })->name('import-numbers.store');

    Route::get('/phone-packages', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_ADMIN)) {
            return $redirect;
        }

        $search = trim((string) $request->query('q', ''));
        $packages = PhonePackage::query()
            ->when($search !== '', function ($query) use ($search) {
                $term = mb_strtolower($search);
                $query->where(function ($innerQuery) use ($search, $term) {
                    $innerQuery->whereRaw('LOWER(code) like ?', ['%' . $term . '%'])
                        ->orWhereRaw('LOWER(name) like ?', ['%' . $term . '%'])
                        ->orWhereRaw('LOWER(network_code) like ?', ['%' . $term . '%'])
                        ->orWhereRaw('CAST(monthly_price AS CHAR) like ?', ['%' . $search . '%']);
                });
            })
            ->orderBy('network_code')
            ->orderBy('monthly_price')
            ->paginate(20);

        return view('admin.phone-packages', compact('packages', 'search'));
    })->name('phone-packages');

    Route::get('/phone-packages/create', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_ADMIN)) {
            return $redirect;
        }

        return view('admin.phone-packages-form', [
            'package' => new PhonePackage(),
            'action' => route('admin.phone-packages.store'),
            'method' => 'post',
        ]);
    })->name('phone-packages.create');

    Route::post('/phone-packages', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_ADMIN)) {
            return $redirect;
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', Rule::unique('phone_packages', 'code')],
            'service_type' => ['required', 'string', Rule::in([PhoneNumber::SERVICE_TYPE_POSTPAID])],
            'network_code' => ['required', 'string', Rule::in(PhoneNumber::supportedNetworkCodes())],
            'name' => ['required', 'string', 'max:255'],
            'monthly_price' => ['required', 'integer', 'min:1'],
            'data_quota' => ['nullable', 'string', 'max:255'],
            'speed_after_quota' => ['nullable', 'string', 'max:255'],
            'voice_minutes' => ['nullable', 'string', 'max:255'],
            'benefits' => ['nullable', 'string', 'max:4000'],
            'conditions' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');
        PhonePackage::query()->create($data);

        return redirect()->route('admin.phone-packages')->with('status_message', 'สร้างแพ็กเกจเรียบร้อยแล้ว');
    })->name('phone-packages.store');

    Route::get('/phone-packages/{phonePackage}/edit', function (PhonePackage $phonePackage) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_ADMIN)) {
            return $redirect;
        }

        return view('admin.phone-packages-form', [
            'package' => $phonePackage,
            'action' => route('admin.phone-packages.update', $phonePackage),
            'method' => 'put',
        ]);
    })->name('phone-packages.edit');

    Route::put('/phone-packages/{phonePackage}', function (Request $request, PhonePackage $phonePackage) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_ADMIN)) {
            return $redirect;
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', Rule::unique('phone_packages', 'code')->ignore($phonePackage->id)],
            'service_type' => ['required', 'string', Rule::in([PhoneNumber::SERVICE_TYPE_POSTPAID])],
            'network_code' => ['required', 'string', Rule::in(PhoneNumber::supportedNetworkCodes())],
            'name' => ['required', 'string', 'max:255'],
            'monthly_price' => ['required', 'integer', 'min:1'],
            'data_quota' => ['nullable', 'string', 'max:255'],
            'speed_after_quota' => ['nullable', 'string', 'max:255'],
            'voice_minutes' => ['nullable', 'string', 'max:255'],
            'benefits' => ['nullable', 'string', 'max:4000'],
            'conditions' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');
        $phonePackage->update($data);

        return redirect()->route('admin.phone-packages.edit', $phonePackage)->with('status_message', 'อัปเดตแพ็กเกจเรียบร้อยแล้ว');
    })->name('phone-packages.update');

    Route::get('/tests', function (Request $request) use ($ensureAdmin, $resolveTestDiscovery) {
        abort_if(app()->isProduction(), 404);

        if ($redirect = $ensureAdmin('manager')) {
            return $redirect;
        }
        $tests = $resolveTestDiscovery()->discoverTests();
        return view('admin.tests', compact('tests'));
    })->name('tests');

    Route::post('/tests/run', function (Request $request) use ($ensureAdmin, $resolveTestDiscovery) {
        abort_if(app()->isProduction(), 404);

        if ($redirect = $ensureAdmin('manager')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        set_time_limit(0);
        $filter = $request->input('filter');
        if (!$filter) {
            return response()->json(['error' => 'No filter provided'], 400);
        }
        $result = $resolveTestDiscovery()->runTest($filter);
        return response()->json($result);
    })->name('tests.run');


    Route::get('/numbers', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $search = trim((string) $request->query('q', ''));
        $selectedServiceType = trim((string) $request->query('service_type', ''));
        $searchDigits = preg_replace('/\D+/', '', $search) ?? '';
        $searchTerm = mb_strtolower($search);

        if (! in_array($selectedServiceType, PhoneNumber::serviceTypeOptions(), true)) {
            $selectedServiceType = null;
        }

        $numbers = PhoneNumber::query()
            ->with('package')
            ->when($selectedServiceType !== null, function ($query) use ($selectedServiceType) {
                $query->where('service_type', $selectedServiceType);
            })
            ->when($search !== '', function ($query) use ($search, $searchDigits, $searchTerm) {
                $query->where(function ($innerQuery) use ($search, $searchDigits, $searchTerm) {
                    if ($searchDigits !== '') {
                        $innerQuery->where('phone_number', 'like', '%' . $searchDigits . '%');
                    }

                    $innerQuery->orWhereRaw('LOWER(network_code) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('CAST(number_sum AS CHAR) like ?', ['%' . $search . '%'])
                        ->orWhereRaw('LOWER(service_type) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('LOWER(plan_name) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('LOWER(status) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('CAST(sale_price AS CHAR) like ?', ['%' . $search . '%'])
                        ->orWhereRaw('CAST(initial_payment_price AS CHAR) like ?', ['%' . $search . '%'])
                        ->orWhereHas('package', function ($packageQuery) use ($search, $searchTerm) {
                            $packageQuery->whereRaw('LOWER(code) like ?', ['%' . $searchTerm . '%'])
                                ->orWhereRaw('LOWER(name) like ?', ['%' . $searchTerm . '%'])
                                ->orWhereRaw('CAST(monthly_price AS CHAR) like ?', ['%' . $search . '%']);
                        });
                });
            })
            ->orderBy('phone_number')
            ->paginate(20);

        $pageTitle = match ($selectedServiceType) {
            PhoneNumber::SERVICE_TYPE_POSTPAID => 'เบอร์รายเดือน',
            PhoneNumber::SERVICE_TYPE_PREPAID => 'เบอร์เติมเงิน',
            default => 'All Numbers',
        };

        $pageSubtitle = match ($selectedServiceType) {
            PhoneNumber::SERVICE_TYPE_POSTPAID => 'แสดงเฉพาะเบอร์รายเดือนในระบบ พร้อมสถานะของแต่ละเบอร์',
            PhoneNumber::SERVICE_TYPE_PREPAID => 'แสดงเฉพาะเบอร์เติมเงินในระบบ พร้อมสถานะของแต่ละเบอร์',
            default => 'แสดงเบอร์ทั้งหมดในระบบ พร้อมสถานะของแต่ละเบอร์',
        };

        return view('admin.numbers', compact('numbers', 'search', 'selectedServiceType', 'pageTitle', 'pageSubtitle'));
    })->name('numbers');

    Route::get('/numbers/{phoneNumber}/edit', function (PhoneNumber $phoneNumber) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        return view('admin.numbers-edit', compact('phoneNumber'));
    })->name('numbers.edit');

    Route::put('/numbers/{phoneNumber}', function (Request $request, PhoneNumber $phoneNumber) use ($ensureAdmin, $normalizeServiceType, $logPhoneNumberStatusChange) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(PhoneNumber::adminStatusOptions())],
        ]);

        $adminUserId = session('admin_user_id');
        $previousStatus = (string) $phoneNumber->status;
        $serviceTypeFilter = trim((string) $request->query('service_type_filter', ''));

        if (! in_array($serviceTypeFilter, PhoneNumber::serviceTypeOptions(), true)) {
            $serviceTypeFilter = null;
        }

        DB::transaction(function () use (
            $phoneNumber,
            $data,
            $previousStatus,
            $adminUserId,
            $logPhoneNumberStatusChange
        ) {
            $phoneNumber->status = trim((string) $data['status']);
            $phoneNumber->save();

            $logPhoneNumberStatusChange(
                $phoneNumber,
                $previousStatus,
                is_numeric($adminUserId) ? (int) $adminUserId : null
            );
        });

        return redirect()
            ->route('admin.numbers.edit', array_filter([
                'phoneNumber' => $phoneNumber,
                'service_type_filter' => $serviceTypeFilter,
            ], static fn ($value) => $value !== null && $value !== ''))
            ->with('status_message', 'อัปเดตสถานะเบอร์เรียบร้อยแล้ว');
    })->name('numbers.update');

    Route::get('/orders', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $orders = CustomerOrder::query()
            ->with('package')
            ->latest()
            ->paginate(50);

        return view('admin.orders', compact('orders'));
    })->name('orders');

    Route::get('/sales-documents', function (Request $request) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        $customers = BillingCustomer::query()
            ->where('is_active', true)
            ->orderByRaw('LOWER(COALESCE(company_name, first_name, last_name, ""))')
            ->get();
        $prefillPayload = null;

        $savedDocumentId = (int) $request->integer('document');
        $type = 'quotation';

        if ($savedDocumentId > 0) {
            $savedDocument = SalesDocument::query()->find($savedDocumentId);
            $prefillPayload = $savedDocument?->payload;
            if ($savedDocument) {
                $type = $savedDocument->document_type;
            }
        } else {
            $requestType = trim((string) $request->query('type'));
            $type = in_array($requestType, ['quotation', 'invoice'], true) ? $requestType : 'quotation';
        }

        return view('sales-documents', compact('customers', 'prefillPayload', 'type'));
    })->name('sales-documents');

    Route::post('/sales-documents/save-download', function (Request $request) use ($ensureDocumentOfficer, $currentAdmin) {
        if ($redirect = $ensureDocumentOfficer()) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        $data = $request->validate([
            'document_type' => ['required', 'string', Rule::in(['quotation', 'invoice'])],
            'document_number' => ['required', 'string', 'max:255'],
            'document_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'customer_id' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'payload' => ['required', 'array'],
        ]);

        $currentAdminUser = $currentAdmin();
        $payload = $data['payload'];
        $payload['document_type'] = $data['document_type'];
        $payload['document_number'] = $data['document_number'];
        $payload['document_date'] = $data['document_date'] ?? null;
        $payload['due_date'] = $data['due_date'] ?? null;
        $payload['customer_id'] = $data['customer_id'] ?? null;
        $payload['customer_name'] = $data['customer_name'] ?? null;

        try {
            $document = $data['document_type'] === SalesDocument::TYPE_INVOICE
                ? app(InvoiceService::class)->save($payload, $currentAdminUser?->id)
                : app(QuotationService::class)->save($payload, $currentAdminUser?->id);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => ($document->document_type === 'invoice' ? 'บันทึก Invoice' : 'บันทึก Quotation') . ' เรียบร้อยแล้ว กำลังเปิดหน้าพิมพ์สำหรับบันทึก PDF',
            'document_id' => $document->id,
            'download_url' => route('admin.saved-sales-documents.download', $document),
            'show_url' => route('admin.saved-sales-documents.show', $document),
            'file_name' => $document->file_name . '.pdf',
            'pdf_path' => $document->pdf_path,
        ]);
    })->name('sales-documents.save-download');

    Route::get('/saved-sales-documents', function (\Illuminate\Http\Request $request) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        $type = $request->query('type');
        $query = SalesDocument::query()
            ->with(['savedByUser', 'convertedInvoice'])
            ->where('is_active', true);
            
        if ($type === 'quotation') {
            $query->where('document_type', 'quotation');
        } elseif ($type === 'invoice') {
            $query->where('document_type', 'invoice');
        }

        $documents = $query->latest('updated_at')->paginate(30);

        $customers = BillingCustomer::query()
            ->where('is_active', true)
            ->orderByRaw('LOWER(COALESCE(company_name, first_name, last_name, ""))')
            ->get();

        $allQuotations = SalesDocument::query()
            ->where('document_type', 'quotation')
            ->where('is_active', true)
            ->latest('updated_at')
            ->get();

        return view('admin.sales-documents-index', compact('documents', 'customers', 'type', 'allQuotations'));
    })->name('saved-sales-documents.index');

    Route::get('/saved-sales-documents/{salesDocument}', function (SalesDocument $salesDocument) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        return view('admin.sales-document-show', [
            'document' => $salesDocument,
        ]);
    })->name('saved-sales-documents.show');

    Route::get('/saved-sales-documents/{salesDocument}/preview', function (SalesDocument $salesDocument) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        $service = app(SalesDocumentPdfService::class);

        return response($service->renderDocumentHtml($salesDocument))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    })->name('saved-sales-documents.preview');

    Route::get('/saved-sales-documents/{salesDocument}/download', function (SalesDocument $salesDocument) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        $disk = Storage::disk($salesDocument->pdf_disk ?: 'local');
        $pdfPath = trim((string) $salesDocument->pdf_path);

        if ($pdfPath !== '' && $disk->exists($pdfPath)) {
            return $disk->download($pdfPath, $salesDocument->file_name . '.pdf');
        }

        $service = app(SalesDocumentPdfService::class);

        return response($service->renderDocumentHtml($salesDocument, [
            'showPrintToolbar' => true,
            'autoPrint' => true,
            'printButtonLabel' => 'พิมพ์ / บันทึก PDF',
        ]))->header('Content-Type', 'text/html; charset=UTF-8');
    })->name('saved-sales-documents.download');

    Route::delete('/saved-sales-documents/{salesDocument}', function (SalesDocument $salesDocument) use ($ensureAdmin, $currentAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $user = $currentAdmin();
        if (!$user) {
            abort(403);
        }

        if ($user->role === User::ROLE_ADMIN) {
            $salesDocument->update(['is_active' => false]);
            return redirect()
                ->route('admin.saved-sales-documents.index')
                ->with('status_message', 'ซ่อนเอกสารเรียบร้อยแล้ว (แอดมินไม่มีสิทธิ์ลบถาวร)');
        }

        if ($user->role !== User::ROLE_MANAGER) {
            abort(403);
        }

        $disk = Storage::disk($salesDocument->pdf_disk ?: 'local');
        $pdfPath = trim((string) $salesDocument->pdf_path);

        if ($pdfPath !== '' && $disk->exists($pdfPath)) {
            $disk->delete($pdfPath);
        }

        $salesDocument->delete();

        return redirect()
            ->route('admin.saved-sales-documents.index')
            ->with('status_message', 'ลบเอกสารออกจากระบบถาวรเรียบร้อยแล้ว');
    })->name('saved-sales-documents.delete');

    Route::post('/saved-sales-documents/{salesDocument}/quotation/{action}', function (
        SalesDocument $salesDocument,
        string $action
    ) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        try {
            $service = app(QuotationService::class);
            $updatedDocument = match ($action) {
                'send' => $service->send($salesDocument),
                'accept' => $service->accept($salesDocument),
                'reject' => $service->reject($salesDocument),
                'expire' => $service->expire($salesDocument),
                'cancel' => $service->cancel($salesDocument),
                default => abort(404),
            };
        } catch (RuntimeException $exception) {
            return back()->with('status_error', $exception->getMessage());
        }

        return back()->with('status_message', 'อัปเดตสถานะ ' . $updatedDocument->status_label . ' เรียบร้อยแล้ว');
    })->whereIn('action', ['send', 'accept', 'reject', 'expire', 'cancel'])
        ->name('saved-sales-documents.quotation-status');

    Route::post('/saved-sales-documents/{salesDocument}/invoice/{action}', function (
        SalesDocument $salesDocument,
        string $action
    ) use ($ensureDocumentOfficer) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        try {
            $service = app(InvoiceService::class);
            $updatedDocument = match ($action) {
                'issue' => $service->issue($salesDocument),
                'partial-paid' => $service->markPartiallyPaid($salesDocument),
                'paid' => $service->markPaid($salesDocument),
                'overdue' => $service->markOverdue($salesDocument),
                'void' => $service->void($salesDocument),
                default => abort(404),
            };
        } catch (RuntimeException $exception) {
            return back()->with('status_error', $exception->getMessage());
        }

        return back()->with('status_message', 'อัปเดตสถานะ ' . $updatedDocument->status_label . ' เรียบร้อยแล้ว');
    })->whereIn('action', ['issue', 'partial-paid', 'paid', 'overdue', 'void'])
        ->name('saved-sales-documents.invoice-status');

    Route::post('/saved-sales-documents/{salesDocument}/convert-to-invoice', function (
        SalesDocument $salesDocument
    ) use ($ensureDocumentOfficer, $currentAdmin) {
        if ($redirect = $ensureDocumentOfficer()) {
            return $redirect;
        }

        try {
            $invoice = app(QuotationInvoiceConversionService::class)->convertToInvoice(
                $salesDocument,
                $currentAdmin()?->id
            );
        } catch (RuntimeException $exception) {
            return back()->with('status_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.saved-sales-documents.show', $invoice)
            ->with('status_message', 'แปลงใบเสนอราคาเป็นใบแจ้งหนี้ ' . $invoice->document_number . ' เรียบร้อยแล้ว');
    })->name('saved-sales-documents.convert-to-invoice');

    Route::get('/sales-documents-quick', function (Request $request) use ($ensureAdmin, $currentAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $customers = BillingCustomer::query()
            ->where('is_active', true)
            ->orderByRaw('LOWER(COALESCE(company_name, first_name, last_name, ""))')
            ->get();

        $drafts = SalesDocument::query()
            ->where('is_draft', true)
            ->where('is_active', true)
            ->latest('updated_at')
            ->limit(20)
            ->get();

        $prefillPayload = null;
        $currentDraftId = null;
        $draftId = (int) $request->integer('draft');

        if ($draftId > 0) {
            $draft = SalesDocument::query()->where('id', $draftId)->where('is_draft', true)->first();
            $prefillPayload = $draft?->payload;
            $currentDraftId = $draft?->id;
        }

        return view('sales-documents-quick', compact('customers', 'drafts', 'prefillPayload', 'currentDraftId'));
    })->name('sales-documents-quick');

    Route::post('/sales-documents-quick/draft', function (Request $request) use ($ensureAdmin, $currentAdmin) {
        if ($redirect = $ensureAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'draft_id' => ['nullable', 'integer'],
            'document_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'customer_id' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'payload' => ['required', 'array'],
        ]);

        $currentAdminUser = $currentAdmin();
        $payload = $data['payload'];
        $draftId = (int) ($data['draft_id'] ?? 0);

        $document = $draftId > 0
            ? SalesDocument::query()->where('id', $draftId)->where('is_draft', true)->first()
            : null;

        if (! $document) {
            $document = new SalesDocument();
            $document->document_type = $payload['document_type'] ?? 'quotation';
            $prefix = $document->document_type === 'invoice' ? 'IV' : 'QT';
            $document->document_number = $prefix . '-' . now('Asia/Bangkok')->format('YmdHis');
            $document->file_name = strtolower($prefix) . '-' . now('Asia/Bangkok')->format('YmdHis');
            $document->pdf_disk = 'local';
            $document->pdf_path = '';
        }

        $document->fill([
            'document_date' => $data['document_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'customer_name' => trim((string) ($data['customer_name'] ?? '')) ?: null,
            'saved_by_user_id' => $currentAdminUser?->id,
            'payload' => $payload,
            'is_draft' => true,
            'is_active' => true,
        ]);
        $document->save();

        return response()->json([
            'message' => 'บันทึกร่างเรียบร้อยแล้ว',
            'draft_id' => $document->id,
            'saved_at' => $document->updated_at?->toIso8601String(),
        ]);
    })->name('sales-documents-quick.draft');

    Route::delete('/sales-documents-quick/draft/{salesDocument}', function (SalesDocument $salesDocument) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if (! $salesDocument->is_draft) {
            return response()->json(['message' => 'ไม่สามารถลบเอกสารที่ finalized แล้วได้'], 422);
        }

        $salesDocument->delete();

        return response()->json(['message' => 'ลบร่างเรียบร้อยแล้ว']);
    })->name('sales-documents-quick.draft.delete');

    Route::post('/sales-documents-quick/preview-html', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'payload' => ['required', 'array'],
        ]);

        $payload = $data['payload'];
        $document = new SalesDocument();
        $document->document_type = $payload['document_type'] ?? 'quotation';
        $document->document_number = $payload['document_number'] ?? 'PREVIEW';
        $document->document_date = isset($payload['document_date']) && $payload['document_date'] !== ''
            ? \Illuminate\Support\Carbon::parse($payload['document_date'])
            : now('Asia/Bangkok');
        $document->payload = $payload;

        $service = app(\App\Services\SalesDocumentPdfService::class);
        $html = $service->renderDocumentHtml($document, [
            'showPrintToolbar' => true,
            'printButtonLabel' => 'พิมพ์ / บันทึก PDF',
        ]);

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    })->name('sales-documents-quick.preview-html');

    Route::post('/easy-documents/create', function (Request $request) use ($ensureAdmin, $currentAdmin) {
        if ($redirect = $ensureAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'customerId' => ['required', 'integer'],
            'documentType' => ['nullable', 'in:quotation,invoice'],
            'items' => ['required', 'array'],
            'items.*.name' => ['required', 'string'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.originalPrice' => ['nullable', 'numeric', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'taxMethod' => ['required', 'in:customer-pays,we-pay'],
            'paymentMethod' => ['required', 'in:bank,qr,cash'],
            'paymentCondition' => ['required', 'in:full,installment,specific-date'],
            'paymentDetail' => ['nullable', 'string'],
            'contactName' => ['nullable', 'string', 'max:255'],
            'contactPhone' => ['nullable', 'string', 'max:255'],
            'referenceNumber' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = app(\App\Services\EasyDocumentService::class)->create($data, $currentAdmin()?->id);

            return response()->json([
                'success' => true,
                'message' => 'สร้างร่างเอกสารสำเร็จ',
                'redirect_url' => $result['redirect_url'],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    })->name('easy-documents.create');

    Route::get('/customers', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $customers = BillingCustomer::query()
            ->orderByDesc('is_active')
            ->orderByRaw('LOWER(COALESCE(company_name, first_name, last_name, ""))')
            ->paginate(50);

        return view('admin.customers', compact('customers'));
    })->name('customers');

    Route::post('/customers', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:4000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'payment_term' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $companyName = trim((string) ($data['company_name'] ?? ''));
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));

        if ($companyName === '' && $firstName === '' && $lastName === '') {
            throw ValidationException::withMessages([
                'company_name' => 'กรุณากรอกชื่อบริษัท หรือชื่อ-นามสกุลลูกค้าอย่างน้อย 1 รายการ',
            ]);
        }

        BillingCustomer::query()->create([
            'company_name' => $companyName !== '' ? $companyName : null,
            'first_name' => $firstName !== '' ? $firstName : null,
            'last_name' => $lastName !== '' ? $lastName : null,
            'tax_id' => trim((string) ($data['tax_id'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'payment_term' => trim((string) ($data['payment_term'] ?? '')) ?: null,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return redirect()
            ->route('admin.customers')
            ->with('status_message', 'บันทึกข้อมูลลูกค้าเรียบร้อยแล้ว');
    })->name('customers.store');

    Route::post('/customers/quick-store', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:4000'],
            'payment_term' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $companyName = trim((string) ($data['company_name'] ?? ''));
        $contactName = trim((string) ($data['contact_name'] ?? ''));
        $taxId = trim((string) ($data['tax_id'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));

        if ($companyName === '') {
            throw ValidationException::withMessages([
                'company_name' => 'กรุณากรอกชื่อบริษัทหรือชื่อลูกค้า',
            ]);
        }

        $firstName = null;
        $lastName = null;

        if ($contactName !== '') {
            $contactParts = preg_split('/\s+/', $contactName) ?: [];
            $firstName = trim((string) array_shift($contactParts)) ?: null;
            $lastName = trim(implode(' ', $contactParts)) ?: null;
        }

        $customer = BillingCustomer::query()->create([
            'company_name' => $companyName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'tax_id' => $taxId !== '' ? $taxId : null,
            'address' => $address !== '' ? $address : null,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'payment_term' => trim((string) ($data['payment_term'] ?? '')) ?: null,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'บันทึกลูกค้าเรียบร้อยแล้ว',
            'customer' => [
                'id' => $customer->id,
                'display_name' => $customer->display_name,
                'company_name' => $customer->company_name,
                'contact_name' => $customer->contact_name,
                'tax_id' => $customer->tax_id,
                'address' => $customer->address,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'payment_term' => $customer->payment_term,
            ],
        ]);
    })->name('customers.quick-store');

    Route::put('/customers/{customer}/quick-update', function (Request $request, BillingCustomer $customer) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 401);
        }

        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:4000'],
            'payment_term' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $companyName = trim((string) ($data['company_name'] ?? ''));
        $contactName = trim((string) ($data['contact_name'] ?? ''));
        $taxId = trim((string) ($data['tax_id'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));

        if ($companyName === '' || $taxId === '' || $address === '') {
            throw ValidationException::withMessages([
                'company_name' => 'กรุณากรอกชื่อลูกค้า เลขภาษี และที่อยู่ให้ครบก่อนบันทึก',
            ]);
        }

        $firstName = null;
        $lastName = null;

        if ($contactName !== '') {
            $contactParts = preg_split('/\s+/', $contactName) ?: [];
            $firstName = trim((string) array_shift($contactParts)) ?: null;
            $lastName = trim(implode(' ', $contactParts)) ?: null;
        }

        $customer->fill([
            'company_name' => $companyName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'tax_id' => $taxId,
            'address' => $address,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'payment_term' => trim((string) ($data['payment_term'] ?? '')) ?: null,
            'is_active' => true,
        ]);
        $customer->save();

        return response()->json([
            'message' => 'อัปเดตข้อมูลลูกค้าเรียบร้อยแล้ว',
            'customer' => [
                'id' => $customer->id,
                'display_name' => $customer->display_name,
                'company_name' => $customer->company_name,
                'contact_name' => $customer->contact_name,
                'tax_id' => $customer->tax_id,
                'address' => $customer->address,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'payment_term' => $customer->payment_term,
            ],
        ]);
    })->name('customers.quick-update');

    Route::put('/customers/{customer}', function (Request $request, BillingCustomer $customer) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:4000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'payment_term' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $companyName = trim((string) ($data['company_name'] ?? ''));
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));

        if ($companyName === '' && $firstName === '' && $lastName === '') {
            throw ValidationException::withMessages([
                'company_name' => 'กรุณากรอกชื่อบริษัท หรือชื่อ-นามสกุลลูกค้าอย่างน้อย 1 รายการ',
            ]);
        }

        $customer->fill([
            'company_name' => $companyName !== '' ? $companyName : null,
            'first_name' => $firstName !== '' ? $firstName : null,
            'last_name' => $lastName !== '' ? $lastName : null,
            'tax_id' => trim((string) ($data['tax_id'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'payment_term' => trim((string) ($data['payment_term'] ?? '')) ?: null,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
        $customer->save();

        return redirect()
            ->route('admin.customers')
            ->with('status_message', 'อัปเดตข้อมูลลูกค้าเรียบร้อยแล้ว');
    })->name('customers.update');

    Route::get('/orders/{order}', function (CustomerOrder $order) use ($ensureAdmin, $resolveOrderPaymentSlip, $currentAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $order->loadMissing('package');

        if (Schema::hasTable('line_notification_logs')) {
            $order->load([
                'lineNotificationLogs' => fn ($query) => $query->latest()->limit(20),
            ]);
        } else {
            $order->setRelation('lineNotificationLogs', collect());
        }

        if (Schema::hasTable('customer_order_activity_logs')) {
            $activityLogs = CustomerOrderActivityLog::query()
                ->whereHas('customerOrder', function ($q) use ($order) {
                    $q->where('ordered_number', $order->ordered_number);
                })
                ->with(['user', 'customerOrder'])
                ->latest()
                ->limit(50)
                ->get();
            $order->setRelation('activityLogs', $activityLogs);
        } else {
            $order->setRelation('activityLogs', collect());
        }

        $paymentSlip = $resolveOrderPaymentSlip($order);
        $canTestLineNotification = $currentAdmin()?->role === User::ROLE_MANAGER;

        return view('admin.orders-show', compact('order', 'paymentSlip', 'canTestLineNotification'));
    })->name('orders.show');

    Route::get('/orders/{order}/payment-slip', function (CustomerOrder $order) use ($ensureAdmin, $resolveOrderPaymentSlip) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $paymentSlip = $resolveOrderPaymentSlip($order);

        if ($paymentSlip['external_url']) {
            return redirect()->away($paymentSlip['external_url']);
        }

        if (! $paymentSlip['exists'] || ! $paymentSlip['absolute_path']) {
            abort(404);
        }

        $headers = [];

        if ($paymentSlip['mime_type']) {
            $headers['Content-Type'] = $paymentSlip['mime_type'];
        }

        return response()->file($paymentSlip['absolute_path'], $headers);
    })->name('orders.payment-slip');

    Route::get('/orders/{order}/payment-slip/view', function (CustomerOrder $order) use ($ensureAdmin, $resolveOrderPaymentSlip) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $paymentSlip = $resolveOrderPaymentSlip($order);

        if (! $paymentSlip['exists'] && ! $paymentSlip['external_url']) {
            abort(404);
        }

        return view('admin.orders-payment-slip', [
            'order' => $order,
            'paymentSlip' => $paymentSlip,
            'slipUrl' => route('admin.orders.payment-slip', $order),
        ]);
    })->name('orders.payment-slip.view');

    Route::get('/orders/{order}/edit', function (CustomerOrder $order) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $order->loadMissing('package');

        return view('admin.orders-edit', compact('order'));
    })->name('orders.edit');

    Route::put('/orders/{order}', function (Request $request, CustomerOrder $order) use ($ensureAdmin, $normalizeServiceType, $storeOrderPaymentSlip, $safelyRunLineNotification, $syncPhoneNumberStatusFromOrder) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $data = $request->validate([
            'ordered_number' => ['required', 'string', 'max:20'],
            'initial_payment_price' => ['required', 'integer', 'min:1'],
            'package_code' => ['nullable', 'string', 'max:60'],
            'package_name' => ['nullable', 'string', 'max:255'],
            'monthly_price' => ['nullable', 'integer', 'min:0'],
            'title_prefix' => ['nullable', 'string', 'max:50'],
            'first_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'current_phone' => ['nullable', 'string', 'max:20'],
            'shipping_address_line' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:120'],
            'amphoe' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'zipcode' => ['nullable', 'string', 'max:10'],
            'appointment_date' => ['nullable', 'date'],
            'appointment_time_slot' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'string', Rule::in(CustomerOrder::statusOptions())],
            'payment_slip' => ['nullable', 'file', 'mimes:jpg,jpeg,png,heic,heif,pdf', 'max:10240'],
        ]);

        $digitsOnly = static fn (?string $value): string => preg_replace('/\D+/', '', (string) $value) ?? '';

        $orderedNumber = $digitsOnly($data['ordered_number']);
        $currentPhone = $digitsOnly($data['current_phone'] ?? null);
        $zipcode = $digitsOnly($data['zipcode'] ?? null);
        $previousStatus = (string) $order->status;
        $adminUserId = session('admin_user_id');
        $matchedPhoneNumber = $orderedNumber !== ''
            ? PhoneNumber::query()->with('package')->where('phone_number', $orderedNumber)->first()
            : null;
        $serviceType = $matchedPhoneNumber
            ? $normalizeServiceType($matchedPhoneNumber->service_type)
            : $normalizeServiceType((string) $order->service_type);
        $initialPayment = (int) $data['initial_payment_price'];
        $matchedPackage = $matchedPhoneNumber?->package ?? $order->package;
        $packageSnapshot = [
            'package_id' => null,
            'package_code' => null,
            'package_name' => null,
            'monthly_price' => null,
        ];

        if ($serviceType === PhoneNumber::SERVICE_TYPE_POSTPAID) {
            $packageSnapshot = [
                'package_id' => $matchedPackage?->id,
                'package_code' => $matchedPackage?->code ?: (trim((string) ($data['package_code'] ?? '')) ?: null),
                'package_name' => $matchedPackage?->name ?: (trim((string) ($data['package_name'] ?? '')) ?: null),
                'monthly_price' => $matchedPackage?->monthly_price
                    ?? (array_key_exists('monthly_price', $data) && $data['monthly_price'] !== null
                        ? (int) $data['monthly_price']
                        : null),
            ];
        }

        $order->fill([
            'phone_number_id' => $matchedPhoneNumber?->id,
            'ordered_number' => $orderedNumber !== '' ? $orderedNumber : trim((string) $data['ordered_number']),
            'service_type' => $serviceType,
            'selected_package' => $initialPayment,
            'initial_payment_price' => $initialPayment,
            ...$packageSnapshot,
            'title_prefix' => trim((string) ($data['title_prefix'] ?? '')) ?: null,
            'first_name' => trim((string) ($data['first_name'] ?? '')) ?: null,
            'last_name' => trim((string) ($data['last_name'] ?? '')) ?: null,
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'current_phone' => $currentPhone !== '' ? $currentPhone : null,
            'shipping_address_line' => trim((string) ($data['shipping_address_line'] ?? '')) ?: null,
            'district' => trim((string) ($data['district'] ?? '')) ?: null,
            'amphoe' => trim((string) ($data['amphoe'] ?? '')) ?: null,
            'province' => trim((string) ($data['province'] ?? '')) ?: null,
            'zipcode' => $zipcode !== '' ? $zipcode : null,
            'appointment_date' => $data['appointment_date'] ?? null,
            'appointment_time_slot' => trim((string) ($data['appointment_time_slot'] ?? '')) ?: null,
            'status' => trim((string) $data['status']),
        ]);

        if ($request->hasFile('payment_slip')) {
            $order->payment_slip_path = $storeOrderPaymentSlip($order, $request->file('payment_slip'));
        }

        $dirty = $order->getDirty();
        $changes = [];
        foreach ($dirty as $key => $newValue) {
            $oldValue = $order->getOriginal($key);
            if ($oldValue != $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        $order->save();

        if (! empty($changes)) {
            CustomerOrderActivityLog::query()->create([
                'customer_order_id' => $order->id,
                'user_id' => is_numeric($adminUserId) ? (int) $adminUserId : null,
                'action' => 'updated',
                'changes' => $changes,
            ]);
        }

        $syncPhoneNumberStatusFromOrder(
            $order,
            is_numeric($adminUserId) ? (int) $adminUserId : null
        );

        if (trim($previousStatus) !== trim((string) $order->status)) {
            $safelyRunLineNotification(
                fn () => app(LineOrderNotifier::class)->sendStatusUpdated($order, $previousStatus),
                'Order status LINE notification failed.',
                ['order_id' => $order->id, 'previous_status' => $previousStatus, 'current_status' => $order->status]
            );
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status_message', 'อัปเดตคำสั่งซื้อเรียบร้อยแล้ว');
    })->name('orders.update');

    Route::delete('/orders/{order}', function (CustomerOrder $order) use ($ensureAdmin, $normalizeServiceType, $logPhoneNumberStatusChange, $currentAdmin) {
        if ($redirect = $ensureAdmin('manager')) {
            return $redirect;
        }

        $adminUserId = $currentAdmin()?->id;

        if ($normalizeServiceType($order->service_type) === PhoneNumber::SERVICE_TYPE_PREPAID) {
            $phoneNumber = $order->phone_number_id !== null
                ? $order->phoneNumber()->first()
                : null;

            if (! $phoneNumber) {
                $orderedNumber = preg_replace('/\D+/', '', (string) $order->ordered_number) ?? '';
                if ($orderedNumber !== '') {
                    $phoneNumber = PhoneNumber::query()
                        ->where('phone_number', $orderedNumber)
                        ->first();
                }
            }

            if ($phoneNumber && $phoneNumber->status !== PhoneNumber::STATUS_ACTIVE) {
                $fromStatus = $phoneNumber->status;
                $phoneNumber->update([
                    'status' => PhoneNumber::STATUS_ACTIVE,
                ]);
                $logPhoneNumberStatusChange($phoneNumber, $fromStatus, $adminUserId);
            }
        }

        CustomerOrderActivityLog::query()->create([
            'customer_order_id' => $order->id,
            'user_id' => $adminUserId,
            'action' => 'delete',
            'changes' => [
                'ordered_number' => ['old' => $order->ordered_number, 'new' => null],
                'status' => ['old' => $order->status, 'new' => null],
            ],
        ]);

        $order->delete();

        return redirect()
            ->route('admin.orders')
            ->with('status_message', 'ลบคำสั่งซื้อเรียบร้อยแล้ว');
    })->name('orders.destroy');

    Route::post('/orders/{order}/line-test', function (CustomerOrder $order) use ($ensureAdmin, $safelyRunLineNotification, $currentAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if ($currentAdmin()?->role !== User::ROLE_MANAGER) {
            abort(403);
        }

        $lineNotifier = app(\App\Services\LineNotifier::class);

        if (! $lineNotifier->isConfigured('admin_test')) {
            return back()->withErrors([
                'line' => 'ยังไม่ได้ตั้งค่า LINE_CHANNEL_ACCESS_TOKEN หรือ LINE_TEST_GROUP_ID/LINE_GROUP_ID',
            ]);
        }

        $sent = $safelyRunLineNotification(
            fn () => app(LineOrderNotifier::class)->sendAdminTest($order),
            'Admin LINE test notification failed.',
            ['order_id' => $order->id]
        );

        if (! $sent) {
            return back()->withErrors([
                'line' => 'ส่ง LINE ไม่สำเร็จ กรุณาตรวจสอบ LINE Settings หรือ Application Logs',
            ]);
        }

        return back()->with('status_message', 'ส่งคำสั่งทดสอบ LINE เรียบร้อยแล้ว');
    })->name('orders.line-test');

    Route::get('/analytics', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $rangeOptions = [
            7 => '7 วันล่าสุด',
            30 => '30 วันล่าสุด',
            90 => '90 วันล่าสุด',
        ];
        $days = (int) $request->integer('range', 30);

        if (! array_key_exists($days, $rangeOptions)) {
            $days = 30;
        }

        $timezone = 'Asia/Bangkok';
        $start = now($timezone)->startOfDay()->subDays($days - 1);
        $end = now($timezone)->endOfDay();
        $ga4 = app(Ga4AnalyticsService::class);
        $ga4Dashboard = null;
        $ga4Error = null;

        if ($ga4->isReportingConfigured()) {
            try {
                $ga4Dashboard = $ga4->fetchDashboard($days);
            } catch (\Throwable $e) {
                Log::warning('GA4 analytics dashboard fetch failed.', [
                    'error' => $e->getMessage(),
                ]);

                $ga4Error = $e->getMessage();
            }
        }

        $buildDailyCounts = static function (string $table, string $column, Carbon $startDate, Carbon $endDate): array {
            return DB::table($table)
                ->selectRaw('DATE(' . $column . ') as day, COUNT(*) as aggregate')
                ->whereBetween($column, [$startDate, $endDate])
                ->groupBy(DB::raw('DATE(' . $column . ')'))
                ->pluck('aggregate', 'day')
                ->map(static fn ($value): int => (int) $value)
                ->all();
        };

        $contactMessagesCount = ContactMessage::query()
            ->whereBetween('submitted_at', [$start, $end])
            ->count();
        $estimateLeadsCount = EstimateLead::query()
            ->whereBetween('submitted_at', [$start, $end])
            ->count();
        $ordersCreatedCount = CustomerOrder::query()
            ->whereBetween('created_at', [$start, $end])
            ->count();
        $closedOrdersCount = CustomerOrder::query()
            ->whereBetween('created_at', [$start, $end])
            ->whereIn('status', [
                CustomerOrder::STATUS_COMPLETED,
                CustomerOrder::STATUS_SOLD,
            ])
            ->count();
        $orderStatusBreakdown = CustomerOrder::query()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('status')
            ->orderByDesc('aggregate')
            ->pluck('aggregate', 'status')
            ->map(static fn ($value): int => (int) $value)
            ->all();

        $dailyContactMessages = $buildDailyCounts('contact_messages', 'submitted_at', $start, $end);
        $dailyEstimateLeads = $buildDailyCounts('estimate_leads', 'submitted_at', $start, $end);
        $dailyOrders = $buildDailyCounts('customer_orders', 'created_at', $start, $end);
        $internalDaily = [];

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $dateKey = $cursor->toDateString();

            $internalDaily[] = [
                'date' => $dateKey,
                'label' => $cursor->locale('th')->translatedFormat('j M'),
                'contact_messages' => $dailyContactMessages[$dateKey] ?? 0,
                'estimate_leads' => $dailyEstimateLeads[$dateKey] ?? 0,
                'orders_created' => $dailyOrders[$dateKey] ?? 0,
            ];
        }

        return view('admin.analytics', [
            'days' => $days,
            'rangeOptions' => $rangeOptions,
            'ga4Dashboard' => $ga4Dashboard,
            'ga4Error' => $ga4Error,
            'ga4Settings' => [
                'measurement_id' => $ga4->measurementId(),
                'property_id' => $ga4->propertyId(),
                'service_account_json' => $ga4->editableServiceAccountJson(),
            ],
            'ga4ConfiguredForTracking' => $ga4->isClientTrackingConfigured(),
            'ga4ConfiguredForReporting' => $ga4->isReportingConfigured(),
            'ga4ServiceAccountEmail' => $ga4->serviceAccountEmail(),
            'internalSummary' => [
                'contact_messages' => $contactMessagesCount,
                'estimate_leads' => $estimateLeadsCount,
                'orders_created' => $ordersCreatedCount,
                'closed_orders' => $closedOrdersCount,
            ],
            'internalDaily' => $internalDaily,
            'orderStatusBreakdown' => $orderStatusBreakdown,
        ]);
    })->name('analytics');

    Route::get('/analytics/realtime', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $ga4 = app(Ga4AnalyticsService::class);
        $realtimeData = null;
        $realtimeError = null;

        if ($ga4->isReportingConfigured()) {
            try {
                $realtimeData = $ga4->fetchRealtime();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('GA4 realtime fetch failed.', ['error' => $e->getMessage()]);
                $realtimeError = $e->getMessage();
            }
        }

        return view('admin.analytics-realtime', [
            'ga4ConfiguredForReporting' => $ga4->isReportingConfigured(),
            'realtimeData' => $realtimeData,
            'realtimeError' => $realtimeError,
        ]);
    })->name('analytics.realtime');

    Route::get('/analytics/settings', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $ga4 = app(Ga4AnalyticsService::class);

        return view('admin.analytics-settings', [
            'ga4Settings' => [
                'measurement_id' => $ga4->measurementId(),
                'property_id' => $ga4->propertyId(),
                'service_account_json' => $ga4->editableServiceAccountJson(),
            ],
            'ga4ConfiguredForTracking' => $ga4->isClientTrackingConfigured(),
            'ga4ConfiguredForReporting' => $ga4->isReportingConfigured(),
            'ga4ServiceAccountEmail' => $ga4->serviceAccountEmail(),
        ]);
    })->name('analytics.settings');

    Route::post('/analytics/settings', function (Request $request) use ($ensureAdmin, $resolveEnvironmentEditor) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $environmentEditor = $resolveEnvironmentEditor();
        $ga4 = app(Ga4AnalyticsService::class);
        $data = $request->validate([
            'ga4_measurement_id' => ['nullable', 'string', 'max:64'],
            'ga4_property_id' => ['nullable', 'string', 'max:64'],
            'ga4_service_account_json' => ['nullable', 'string', 'max:200000'],
        ]);

        $measurementId = strtoupper(trim((string) ($data['ga4_measurement_id'] ?? '')));
        $propertyId = trim((string) ($data['ga4_property_id'] ?? ''));

        if ($measurementId !== '' && preg_match('/^G-[A-Z0-9]+$/', $measurementId) !== 1) {
            throw ValidationException::withMessages([
                'ga4_measurement_id' => 'GA4 Measurement ID ต้องอยู่ในรูปแบบ `G-XXXXXXXXXX`',
            ]);
        }

        if ($propertyId !== '' && preg_match('/^\d+$/', $propertyId) !== 1) {
            throw ValidationException::withMessages([
                'ga4_property_id' => 'GA4 Property ID ต้องเป็นตัวเลขเท่านั้น',
            ]);
        }

        try {
            $encodedCredentials = $ga4->normalizeServiceAccountJson($data['ga4_service_account_json'] ?? '');

            $environmentEditor->setMany([
                'GA4_MEASUREMENT_ID' => $measurementId,
                'GA4_PROPERTY_ID' => $propertyId,
                'GA4_SERVICE_ACCOUNT_JSON_BASE64' => $encodedCredentials,
            ]);

            config()->set('services.ga4.measurement_id', $measurementId);
            config()->set('services.ga4.property_id', $propertyId);
            config()->set('services.ga4.service_account_json_base64', $encodedCredentials);

            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['analytics_settings' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.analytics.settings')
            ->with('status_message', 'บันทึก GA4 settings เรียบร้อยแล้ว');
    })->name('analytics.settings.update');

    Route::get('/line-settings', function () use ($ensureAdmin, $resolveEnvironmentEditor, $latestLineWebhookEvents) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $environmentEditor = $resolveEnvironmentEditor();

        $settings = $environmentEditor->getMany([
            'LINE_CHANNEL_ACCESS_TOKEN',
            'LINE_CHANNEL_SECRET',
            'LINE_GROUP_ID',
            'LINE_LOTTERY_GROUP_ID',
            'LINE_NOTIFICATION_TEST_MODE',
            'LINE_ADMIN_USER_ID',
            'FB_PAGE_ID',
            'FB_PAGE_ACCESS_TOKEN',
            'IG_BUSINESS_ACCOUNT_ID',
            'IG_ACCESS_TOKEN',
        ]);
        $baseUrl = rtrim((string) config('app.url', url('/')), '/');
        $webhookUrl = $baseUrl . route('line.webhook', [], false);
        $webhookEvents = $latestLineWebhookEvents();
        $latestLotteryResult = null;

        if (Schema::hasTable('lottery_results')) {
            $latestLotteryResult = LotteryResult::query()
                ->orderByRaw('COALESCE(source_draw_date, draw_date) DESC')
                ->orderByDesc('fetched_at')
                ->orderByDesc('id')
                ->first();
        }

        return view('admin.line-settings', compact('settings', 'webhookUrl', 'webhookEvents', 'latestLotteryResult'));
    })->name('line-settings');

    Route::post('/line-settings', function (Request $request) use ($ensureAdmin, $resolveEnvironmentEditor) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $environmentEditor = $resolveEnvironmentEditor();

        $data = $request->validate([
            'line_channel_access_token' => ['nullable', 'string', 'max:4000'],
            'line_channel_secret' => ['nullable', 'string', 'max:255'],
            'line_group_id' => ['nullable', 'string', 'max:255'],
            'line_lottery_group_id' => ['nullable', 'string', 'max:255'],
            'line_notification_test_mode' => ['nullable', 'boolean'],
            'line_admin_user_id' => ['nullable', 'string', 'max:255'],
            'fb_page_id' => ['nullable', 'string', 'max:255'],
            'fb_page_access_token' => ['nullable', 'string', 'max:4000'],
            'ig_business_account_id' => ['nullable', 'string', 'max:255'],
            'ig_access_token' => ['nullable', 'string', 'max:4000'],
        ]);

        try {
            $token = trim((string) ($data['line_channel_access_token'] ?? ''));
            $channelSecret = trim((string) ($data['line_channel_secret'] ?? ''));
            $groupId = trim((string) ($data['line_group_id'] ?? ''));
            $lotteryGroupId = trim((string) ($data['line_lottery_group_id'] ?? ''));
            $testMode = ($request->has('line_notification_test_mode') && $request->line_notification_test_mode) ? 'true' : 'false';
            $adminUserId = trim((string) ($data['line_admin_user_id'] ?? ''));
            $fbPageId = trim((string) ($data['fb_page_id'] ?? ''));
            $fbToken = trim((string) ($data['fb_page_access_token'] ?? ''));
            $igBusinessAccountId = trim((string) ($data['ig_business_account_id'] ?? ''));
            $igAccessToken = trim((string) ($data['ig_access_token'] ?? ''));

            $environmentEditor->setMany([
                'LINE_CHANNEL_ACCESS_TOKEN' => $token,
                'LINE_CHANNEL_SECRET' => $channelSecret,
                'LINE_GROUP_ID' => $groupId,
                'LINE_LOTTERY_GROUP_ID' => $lotteryGroupId,
                'LINE_NOTIFICATION_TEST_MODE' => $testMode,
                'LINE_ADMIN_USER_ID' => $adminUserId,
                'FB_PAGE_ID' => $fbPageId,
                'FB_PAGE_ACCESS_TOKEN' => $fbToken,
                'IG_BUSINESS_ACCOUNT_ID' => $igBusinessAccountId,
                'IG_ACCESS_TOKEN' => $igAccessToken,
            ]);

            config()->set('services.line.channel_access_token', $token);
            config()->set('services.line.channel_secret', $channelSecret);
            config()->set('services.line.group_id', $groupId);
            config()->set('services.line.groups.lottery', $lotteryGroupId);
            config()->set('services.line.test_mode', $testMode === 'true');
            config()->set('services.line.admin_user_id', $adminUserId);
            config()->set('services.facebook.page_id', $fbPageId);
            config()->set('services.facebook.page_access_token', $fbToken);
            config()->set('services.instagram.business_account_id', $igBusinessAccountId);
            config()->set('services.instagram.access_token', $igAccessToken);

            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['line_settings' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.line-settings')
            ->with('status_message', 'บันทึกการตั้งค่าเรียบร้อยแล้ว');
    })->name('line-settings.update');

    Route::get('/facebook-imports', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $search = trim((string) $request->query('q', ''));
        $fromDate = trim((string) $request->query('from', ''));
        $toDate = trim((string) $request->query('to', ''));

        $posts = FacebookImportedPost::query()
            ->when($search !== '', function ($query) use ($search) {
                $searchTerm = mb_strtolower($search);
                $query->where(function ($innerQuery) use ($search, $searchTerm) {
                    $innerQuery->whereRaw('LOWER(COALESCE(message, "")) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('LOWER(COALESCE(story, "")) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('LOWER(facebook_post_id) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('LOWER(COALESCE(permalink_url, "")) like ?', ['%' . $searchTerm . '%'])
                        ->orWhereRaw('CAST(id AS CHAR) like ?', ['%' . $search . '%']);
                });
            })
            ->when($fromDate !== '', function ($query) use ($fromDate) {
                $query->whereDate('facebook_created_time', '>=', $fromDate);
            })
            ->when($toDate !== '', function ($query) use ($toDate) {
                $query->whereDate('facebook_created_time', '<=', $toDate);
            })
            ->orderByDesc('facebook_created_time')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $totals = [
            'all' => FacebookImportedPost::query()->count(),
            'latest_sync_at' => FacebookImportedPost::query()->max('last_synced_at'),
        ];

        return view('admin.facebook-imports', compact('posts', 'search', 'fromDate', 'toDate', 'totals'));
    })->name('facebook-imports');

    Route::get('/facebook-imports/refresh-preview', function (Request $request, FacebookContentRefreshService $refreshService) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $summary = $refreshService->preview(is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null);

        return view('admin.facebook-imports-refresh-preview', compact('summary'));
    })->name('facebook-imports.refresh-preview');

    Route::post('/facebook-imports/refresh-articles', function (Request $request, FacebookContentRefreshService $refreshService) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $summary = $refreshService->refresh(is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null);

        return back()->with('status_message', sprintf(
            'อัปโหลดคอนเทนต์เข้า articles แล้ว %d รายการ ลบโพสต์ Facebook ที่ใช้แล้ว %d รายการ',
            $summary['processed'],
            $summary['deleted_imports']
        ));
    })->name('facebook-imports.refresh-articles');

    Route::get('/facebook-imports/rebuild-preview', function (Request $request, FacebookImportsRebuildService $rebuildService) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $maxPosts = max(1, min(1000, (int) $request->query('max_posts', 300)));
        $summary = $rebuildService->preview($maxPosts);

        return response()->json($summary);
    })->name('facebook-imports.rebuild-preview');

    Route::post('/facebook-imports/rebuild-run', function (Request $request, FacebookImportsRebuildService $rebuildService) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $maxPosts = max(1, min(1000, (int) $request->input('max_posts', 300)));
        $authorUserId = is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null;
        $summary = $rebuildService->rebuild($maxPosts, $authorUserId);

        return back()->with('status_message', sprintf(
            'Rebuild สำเร็จ: fetched=%d eligible=%d imported=%d created=%d deleted_articles=%d deleted_images=%d',
            $summary['fetched_posts'],
            $summary['eligible_posts'],
            $summary['imported_posts'],
            $summary['created_articles'],
            $summary['deleted_articles'],
            $summary['deleted_article_images']
        ));
    })->name('facebook-imports.rebuild-run');

    Route::get('/facebook-imports/rebuild-run', function (Request $request, FacebookImportsRebuildService $rebuildService) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $maxPosts = max(1, min(1000, (int) $request->query('max_posts', 300)));
        $authorUserId = is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null;
        $summary = $rebuildService->rebuild($maxPosts, $authorUserId);

        return redirect()
            ->route('admin.facebook-imports')
            ->with('status_message', sprintf(
                'Rebuild สำเร็จ: fetched=%d eligible=%d imported=%d created=%d deleted_articles=%d deleted_images=%d',
                $summary['fetched_posts'],
                $summary['eligible_posts'],
                $summary['imported_posts'],
                $summary['created_articles'],
                $summary['deleted_articles'],
                $summary['deleted_article_images']
            ));
    })->name('facebook-imports.rebuild-run-get');

    Route::get('/facebook-imports/{id}/review', function (Request $request, int $id) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $post = \App\Models\FacebookImportedPost::findOrFail($id);
        $article = $post->article_id ? \App\Models\Article::find($post->article_id) : null;

        return view('admin.facebook-imports-review', compact('post', 'article'));
    })->name('facebook-imports.review');

    Route::post('/facebook-imports/{id}/approve', function (Request $request, int $id) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $post = \App\Models\FacebookImportedPost::findOrFail($id);

        $validated = $request->validate([
            'title'                              => ['required', 'string', 'max:255'],
            'slug'                               => ['required', 'string', 'max:255'],
            'excerpt'                            => ['nullable', 'string'],
            'content'                            => ['nullable', 'string'],
            'meta_description'                   => ['nullable', 'string', 'max:500'],
            'keywords'                           => ['nullable', 'string', 'max:500'],
            'lsi_keywords'                       => ['nullable', 'string', 'max:1000'],
            'published_at'                       => ['nullable', 'date'],
            'is_published'                       => ['nullable'],
            'is_auto_post'                       => ['nullable'],
            'image_guidelines'                   => ['nullable', 'array'],
            'image_guidelines.landscape_prompt'  => ['nullable', 'string'],
            'image_guidelines.square_prompt'     => ['nullable', 'string'],
        ]);

        $isPublished = $request->boolean('is_published');
        $publishedAt = $validated['published_at']
            ? \Illuminate\Support\Carbon::parse($validated['published_at'])->setTimezone('Asia/Bangkok')
            : null;

        $articleData = [
            'title'            => $validated['title'],
            'slug'             => $validated['slug'],
            'excerpt'          => $validated['excerpt'] ?? null,
            'content'          => $validated['content'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'keywords'         => $validated['keywords'] ?? null,
            'lsi_keywords'     => $validated['lsi_keywords'] ?? null,
            'is_published'     => $isPublished,
            'is_auto_post'     => $request->boolean('is_auto_post'),
            'published_at'     => $publishedAt,
            'author_user_id'   => session('admin_user_id'),
            'image_guidelines' => $validated['image_guidelines'] ?? null,
        ];

        if ($post->article_id && ($article = \App\Models\Article::find($post->article_id))) {
            $article->update($articleData);
        } else {
            $article = \App\Models\Article::create($articleData);
        }

        $post->update([
            'status'     => \App\Models\FacebookImportedPost::STATUS_APPROVED,
            'article_id' => $article->id,
        ]);

        return redirect()
            ->route('admin.facebook-imports.review', $post->id)
            ->with('status_message', 'บันทึกบทความเรียบร้อยแล้ว' . ($isPublished ? ' (เผยแพร่แล้ว)' : ' (Draft)'));
    })->name('facebook-imports.approve');

    Route::post('/facebook-imports/{id}/delete', function (Request $request, int $id) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $post = \App\Models\FacebookImportedPost::findOrFail($id);
        $post->delete();

        return redirect()
            ->route('admin.facebook-imports')
            ->with('status_message', "ลบโพสต์ #{$id} ออกจากระบบแล้ว");
    })->name('facebook-imports.delete');

    Route::get('/articles/move-local-images-to-public', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $exitCode = Artisan::call('articles:move-local-images-to-public');
        $output = trim((string) Artisan::output());

        if ($exitCode !== 0) {
            return back()->withErrors([
                'article_images_public_disk' => $output !== '' ? $output : 'ย้ายรูป article ไป public disk ไม่สำเร็จ',
            ]);
        }

        return redirect()
            ->route('admin.articles')
            ->with('status_message', $output !== '' ? $output : 'ย้ายรูป article ไป public disk เรียบร้อยแล้ว');
    })->name('articles.move-local-images-to-public');

    Route::get('/articles/sync-facebook-by-title', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $limit = max(1, min(500, (int) $request->query('limit', 200)));
        $exitCode = Artisan::call('articles:sync-facebook-by-title', [
            '--limit' => $limit,
        ]);
        $output = trim((string) Artisan::output());

        if ($exitCode !== 0) {
            return back()->withErrors([
                'article_sync_facebook_by_title' => $output !== '' ? $output : 'อัปเดต article จาก Facebook ไม่สำเร็จ',
            ]);
        }

        return redirect()
            ->route('admin.articles')
            ->with('status_message', $output !== '' ? $output : 'อัปเดต article จาก Facebook เรียบร้อยแล้ว');
    })->name('articles.sync-facebook-by-title');

    Route::get('/article-plans/seed', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        app(ArticlePlanSeeder::class)->run();
        $count = \App\Models\ArticlePlan::query()->count();

        return redirect()
            ->route('admin.articles')
            ->with('status_message', "เติมแผนงานบทความเรียบร้อยแล้ว (รวม {$count} รายการ)");
    })->name('article-plans.seed');

    Route::post('/lottery/fetch-force', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        try {
            $exitCode = Artisan::call('lottery:fetch-latest', [
                '--force' => true,
            ]);
            $output = trim((string) Artisan::output());

            if ($exitCode !== 0) {
                return back()->withErrors([
                    'lottery_force_fetch' => $output !== '' ? $output : 'เรียก lottery:fetch-latest --force ไม่สำเร็จ',
                ]);
            }

            // Detect "Refused" = API hasn't updated yet — treat as warning, not success
            $isRefused = str_contains($output, 'Refused:');
            $lineStatusLine = null;
            foreach (preg_split('/\r\n|\r|\n/', $output) ?: [] as $line) {
                $trimmedLine = trim($line);
                if (str_starts_with($trimmedLine, 'LINE:')) {
                    $lineStatusLine = $trimmedLine;
                }
            }

            if ($isRefused) {
                $statusMessage = '⚠️ API ของ กอล. ยังไม่อัปเดตผลหวยงวดนี้ (จึงยังไม่ส่งแจ้งเตือน LINE) กรุณารอสักครู่แล้วลองใหม่';
            } elseif (str_contains($output, 'Attempted to overwrite complete result with partial data')) {
                $statusMessage = '⚠️ ข้ามการอัปเดตและไม่ส่ง LINE — ข้อมูลจาก API ไม่ครบ (ป้องกันทับผลที่สมบูรณ์แล้ว)';
            } else {
                $statusMessage = $lineStatusLine !== null
                    ? 'ดึงผลหวยเรียบร้อยแล้ว | ' . $lineStatusLine
                    : 'ดึงผลหวยเรียบร้อยแล้ว';
            }

            return redirect()
                ->route('admin.line-settings')
                ->with('status_message', $statusMessage)
                ->with('lottery_force_output', $output);
        } catch (\Throwable $e) {
            Log::warning('Manual lottery force fetch failed.', [
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'lottery_force_fetch' => $e->getMessage(),
            ]);
        }
    })->name('lottery.fetch-force');

    Route::post('/line-settings/group-id', function (Request $request) use ($ensureAdmin, $resolveEnvironmentEditor) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $environmentEditor = $resolveEnvironmentEditor();

        $data = $request->validate([
            'group_id' => ['required', 'string', 'max:255'],
        ]);

        try {
            $groupId = trim((string) $data['group_id']);

            $environmentEditor->setMany([
                'LINE_GROUP_ID' => $groupId,
            ]);

            config()->set('services.line.group_id', $groupId);

            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            return back()->withErrors(['line_group_id' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.line-settings')
            ->with('status_message', 'อัปเดต LINE_GROUP_ID จาก webhook เรียบร้อยแล้ว');
    })->name('line-settings.apply-group-id');

    Route::get('/auto-messages', function () use ($ensureAdmin, $resolveEnvironmentEditor) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $environmentEditor = $resolveEnvironmentEditor();
        $settings = $environmentEditor->getMany([
            'LOTTERY_MSG_FOOTER',
            'LOTTERY_MSG_LINE',
            'LOTTERY_MSG_FB_LOTTERY',
            'LOTTERY_MSG_FB_REGULAR',
            'LOTTERY_MSG_LINE_LOTTERY_MANUAL',
            'LOTTERY_MSG_LINE_REGULAR_MANUAL',
            'LOTTERY_MSG_LINE_BROADCAST',
            'LOTTERY_MSG_IG_LOTTERY',
            'LOTTERY_MSG_IG_REGULAR',
        ]);

        // Fallback to config defaults if env is empty
        if (empty($settings['LOTTERY_MSG_FOOTER'])) $settings['LOTTERY_MSG_FOOTER'] = config('services.lottery.article_footer');
        if (empty($settings['LOTTERY_MSG_LINE'])) $settings['LOTTERY_MSG_LINE'] = config('services.lottery.line_template');
        if (empty($settings['LOTTERY_MSG_FB_LOTTERY'])) $settings['LOTTERY_MSG_FB_LOTTERY'] = config('services.lottery.fb_template_lottery');
        if (empty($settings['LOTTERY_MSG_FB_REGULAR'])) $settings['LOTTERY_MSG_FB_REGULAR'] = config('services.lottery.fb_template_regular');
        if (empty($settings['LOTTERY_MSG_LINE_LOTTERY_MANUAL'])) $settings['LOTTERY_MSG_LINE_LOTTERY_MANUAL'] = config('services.lottery.line_template_lottery_manual');
        if (empty($settings['LOTTERY_MSG_LINE_REGULAR_MANUAL'])) $settings['LOTTERY_MSG_LINE_REGULAR_MANUAL'] = config('services.lottery.line_template_regular_manual');
        if (empty($settings['LOTTERY_MSG_LINE_BROADCAST'])) $settings['LOTTERY_MSG_LINE_BROADCAST'] = config('services.lottery.line_template_broadcast');
        if (empty($settings['LOTTERY_MSG_IG_LOTTERY'])) $settings['LOTTERY_MSG_IG_LOTTERY'] = config('services.lottery.ig_template_lottery');
        if (empty($settings['LOTTERY_MSG_IG_REGULAR'])) $settings['LOTTERY_MSG_IG_REGULAR'] = config('services.lottery.ig_template_regular');

        return view('admin.auto-messages', compact('settings'));
    })->name('auto-messages');

    Route::post('/auto-messages', function (Request $request) use ($ensureAdmin, $resolveEnvironmentEditor) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $environmentEditor = $resolveEnvironmentEditor();

        $data = $request->validate([
            'lottery_msg_footer' => ['nullable', 'string', 'max:5000'],
            'lottery_msg_line' => ['nullable', 'string', 'max:5000'],
            'lottery_msg_fb_lottery' => ['nullable', 'string', 'max:5000'],
            'lottery_msg_fb_regular' => ['nullable', 'string', 'max:5000'],
            'lottery_msg_line_lottery_manual' => ['nullable', 'string', 'max:5000'],
            'lottery_msg_line_regular_manual' => ['nullable', 'string', 'max:5000'],
            'lottery_msg_line_broadcast' => ['nullable', 'string', 'max:500'],
            'lottery_msg_ig_lottery' => ['nullable', 'string', 'max:2200'],
            'lottery_msg_ig_regular' => ['nullable', 'string', 'max:2200'],
        ]);

        try {
            $footer = $data['lottery_msg_footer'] ?? '';
            $line = $data['lottery_msg_line'] ?? '';
            $fbLottery = $data['lottery_msg_fb_lottery'] ?? '';
            $fbRegular = $data['lottery_msg_fb_regular'] ?? '';
            $lineLotteryManual = $data['lottery_msg_line_lottery_manual'] ?? '';
            $lineRegularManual = $data['lottery_msg_line_regular_manual'] ?? '';
            $lineBroadcast = $data['lottery_msg_line_broadcast'] ?? '';
            $igLottery = $data['lottery_msg_ig_lottery'] ?? '';
            $igRegular = $data['lottery_msg_ig_regular'] ?? '';

            $environmentEditor->setMany([
                'LOTTERY_MSG_FOOTER' => $footer,
                'LOTTERY_MSG_LINE' => $line,
                'LOTTERY_MSG_FB_LOTTERY' => $fbLottery,
                'LOTTERY_MSG_FB_REGULAR' => $fbRegular,
                'LOTTERY_MSG_LINE_LOTTERY_MANUAL' => $lineLotteryManual,
                'LOTTERY_MSG_LINE_REGULAR_MANUAL' => $lineRegularManual,
                'LOTTERY_MSG_LINE_BROADCAST' => $lineBroadcast,
                'LOTTERY_MSG_IG_LOTTERY' => $igLottery,
                'LOTTERY_MSG_IG_REGULAR' => $igRegular,
            ]);

            config()->set('services.lottery.article_footer', $footer);
            config()->set('services.lottery.line_template', $line);
            config()->set('services.lottery.fb_template_lottery', $fbLottery);
            config()->set('services.lottery.fb_template_regular', $fbRegular);
            config()->set('services.lottery.line_template_lottery_manual', $lineLotteryManual);
            config()->set('services.lottery.line_template_regular_manual', $lineRegularManual);
            config()->set('services.lottery.line_template_broadcast', $lineBroadcast);
            config()->set('services.lottery.ig_template_lottery', $igLottery);
            config()->set('services.lottery.ig_template_regular', $igRegular);

            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['auto_messages' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.auto-messages')
            ->with('status_message', 'บันทึกค่าข้อความอัตโนมัติเรียบร้อยแล้ว');
    })->name('auto-messages.update');


    Route::get('/utils/migrate', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
            $migrateOutput = trim(Artisan::output());

            Artisan::call('view:clear');
            $viewClearOutput = trim(Artisan::output());

            Artisan::call('cache:clear');
            $cacheClearOutput = trim(Artisan::output());

            $columnType = 'unknown';
            if (Schema::hasTable('articles') && Schema::hasColumn('articles', 'content_updated_at')) {
                $driver = DB::connection()->getDriverName();
                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    $col = DB::selectOne("SHOW COLUMNS FROM `articles` LIKE 'content_updated_at'");
                    $columnType = (string) ($col->Type ?? 'unknown');
                } else {
                    $columnType = (string) Schema::getColumnType('articles', 'content_updated_at');
                }
            }

            $output = implode("\n", array_filter([
                "=== migrate ===\n" . ($migrateOutput !== '' ? $migrateOutput : '(no output)'),
                "=== cache ===\n" . trim($viewClearOutput . "\n" . $cacheClearOutput),
                "=== schema check ===\narticles.content_updated_at: {$columnType}",
            ]));

            return "Database expanded and Cache cleared successfully!<br><pre>" . e($output) . "</pre><br><a href='" . route('admin.line-settings') . "'>กลับหน้าตั้งค่า API</a> | <a href='" . route('admin.articles') . "'>กลับหน้าบทความ</a>";
        } catch (\Throwable $e) {
            return "Migration Error: " . e($e->getMessage());
        }
    });

    Route::get('/logs', function (Request $request) use ($ensureAdmin, $resolveAdminLogViewer) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if (!in_array(session('admin_user_role'), [User::ROLE_MANAGER, User::ROLE_ADMIN])) {
            abort(403);
        }

        $logViewer = $resolveAdminLogViewer();

        $file = trim((string) $request->query('file', ''));
        $level = trim((string) $request->query('level', ''));
        $date = trim((string) $request->query('date', ''));
        $search = trim((string) $request->query('search', ''));

        $availableFiles = $logViewer->availableFiles();
        $selectedFile = $logViewer->resolveFile($file);
        $logContent = $logViewer->readTail($selectedFile['path']);
        $allEntries = $logViewer->parseEntries($logContent);
        $filteredEntries = $logViewer->filterEntries($allEntries, $level, $date, $search);
        $perPage = 5;
        $currentPage = max(1, (int) $request->query('page', 1));
        $pagedEntries = array_slice($filteredEntries, ($currentPage - 1) * $perPage, $perPage);
        $entries = new \Illuminate\Pagination\LengthAwarePaginator(
            $pagedEntries,
            count($filteredEntries),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('admin.logs', [
            'availableFiles' => $availableFiles,
            'selectedFile' => $selectedFile,
            'logExists' => $selectedFile['exists'] && $selectedFile['readable'],
            'logPath' => $selectedFile['path'],
            'logSize' => $selectedFile['size'],
            'entries' => $entries,
            'totalEntryCount' => count($allEntries),
            'displayedEntryCount' => count($filteredEntries),
            'displayedByteCount' => strlen($logContent),
            'availableLevels' => $logViewer->availableLevels($allEntries),
            'availableDates' => $logViewer->availableDates($allEntries),
            'filters' => [
                'file' => $selectedFile['name'],
                'level' => $level,
                'date' => $date,
                'search' => $search,
            ],
        ]);
    })->name('logs');

    Route::post('/logs/clear', function (Request $request) use ($ensureAdmin, $resolveAdminLogViewer) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if (!in_array(session('admin_user_role'), [User::ROLE_MANAGER, User::ROLE_ADMIN])) {
            abort(403);
        }

        $logViewer = $resolveAdminLogViewer();

        $data = $request->validate([
            'file' => ['nullable', 'string', 'max:255'],
        ]);

        $selectedFile = $logViewer->resolveFile($data['file'] ?? null);

        if (! $selectedFile['exists']) {
            return redirect()
                ->route('admin.logs', ['file' => $selectedFile['name']])
                ->withErrors(['log_file' => 'ไม่พบไฟล์ log ที่เลือก']);
        }

        $logViewer->clearFile($selectedFile['path']);

        return redirect()
            ->route('admin.logs', ['file' => $selectedFile['name']])
            ->with('status_message', 'ล้างไฟล์ log เรียบร้อยแล้ว');
    })->name('logs.clear');

    Route::get('/utils/storage-link', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        try {
            Artisan::call('storage:link');
            return "OK: Storage symlink has been created successfully. Your images should now be visible!";
        } catch (\Throwable $e) {
            return "Error: " . $e->getMessage();
        }
    })->name('utils.storage-link');

    Route::post('/utils/optimize-clear', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        try {
            $exitCode = Artisan::call('optimize:clear');
            $output = trim((string) Artisan::output());

            if ($exitCode !== 0) {
                return back()->withErrors([
                    'optimize_clear' => $output !== '' ? $output : 'เรียก optimize:clear ไม่สำเร็จ',
                ]);
            }

            return back()
                ->with('status_message', 'สั่ง optimize:clear เรียบร้อยแล้ว')
                ->with('optimize_clear_output', $output);
        } catch (\Throwable $e) {
            Log::warning('Manual optimize:clear failed.', [
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'optimize_clear' => $e->getMessage(),
            ]);
        }
    })->name('utils.optimize-clear');

    Route::post('/utils/seed-holidays', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        try {
            $exitCode = Artisan::call('db:seed', [
                '--class' => 'HolidayArticlesSeeder',
                '--force' => true,
            ]);
            $output = trim((string) Artisan::output());

            if ($exitCode !== 0) {
                return back()->withErrors([
                    'seed_holidays' => $output !== '' ? $output : 'เรียก db:seed --class=HolidayArticlesSeeder ไม่สำเร็จ',
                ]);
            }

            return back()
                ->with('status_message', 'สร้างบทความวันสำคัญเรียบร้อยแล้ว')
                ->with('seed_holidays_output', $output);
        } catch (\Throwable $e) {
            Log::warning('Manual seed holidays failed.', [
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'seed_holidays' => $e->getMessage(),
            ]);
        }
    })->name('utils.seed-holidays');

    Route::get('/articles', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        $thaiMonthsReverse = array_flip($thaiMonths);

        $planYear = (int) $request->input('plan_year', now()->year);
        $planYear = max(2026, min(2037, $planYear));

        $query = Article::query();

        $selectedMonthPlan = trim((string) $request->query('month_plan', ''));
        $selectedMonthNum = null;
        if ($selectedMonthPlan !== '') {
            $parts = explode(' ', $selectedMonthPlan);
            if (count($parts) === 2 && isset($thaiMonthsReverse[$parts[0]])) {
                $selectedMonthNum = $thaiMonthsReverse[$parts[0]];
                $yearFull = 2000 + (int) $parts[1] - 43;
                $query->whereMonth('published_at', $selectedMonthNum)
                      ->whereYear('published_at', $yearFull);
            } elseif (isset($thaiMonthsReverse[$selectedMonthPlan])) {
                $selectedMonthNum = $thaiMonthsReverse[$selectedMonthPlan];
                $query->whereMonth('published_at', $selectedMonthNum)
                      ->whereYear('published_at', $planYear);
            }
        }

        $articles = $query->latest('created_at')->paginate(10)->withQueryString();

        $articlePlans = collect();
        $tableExists = \Illuminate\Support\Facades\Schema::hasTable('article_plans');
        if ($tableExists) {
            $articlePlans = \App\Models\ArticlePlan::query()
                ->whereYear('publish_date', $planYear)
                ->orderBy('publish_date')
                ->orderBy('publish_time')
                ->get();
        }

        $yearArticles = Article::query()
            ->whereYear('published_at', $planYear)
            ->orderBy('published_at')
            ->get();

        $undatedArticles = Article::query()
            ->whereNull('published_at')
            ->latest('created_at')
            ->get();

        $linkedArticleIds = $articlePlans->pluck('article_id')->filter()->unique()->values();
        $articlesById = $yearArticles
            ->concat($undatedArticles)
            ->keyBy('id');

        $missingLinkedIds = $linkedArticleIds->diff($articlesById->keys());
        if ($missingLinkedIds->isNotEmpty()) {
            foreach (Article::query()->whereIn('id', $missingLinkedIds)->get() as $extraArticle) {
                $articlesById->put($extraArticle->id, $extraArticle);
            }
        }

        // Match ArticlePlan records 1-to-1 with Article records to build a unified calendar-ordered table.
        $matchedArticleIds = [];
        $unmatchedYearArticles = $yearArticles->keyBy('id');
        $unifiedByMonthNum = [];

        foreach ($articlePlans as $plan) {
            $matchedArticle = null;

            // Priority 1: explicit article_id link
            if ($plan->article_id && $articlesById->has($plan->article_id) && ! isset($matchedArticleIds[$plan->article_id])) {
                $matchedArticle = $articlesById->get($plan->article_id);
            }

            // Priority 2: lottery plan matched by expected lottery slug
            if (! $matchedArticle && ($plan->is_lottery || $plan->type === 'หวย')) {
                $expectedSlug = LotteryResult::slugForDate($plan->publish_date);
                $matchedArticle = $unmatchedYearArticles->first(
                    fn (Article $a) => Str::lower(trim((string) $a->slug)) === $expectedSlug
                );
            }

            // Priority 3: exact same publish date (Asia/Bangkok)
            if (! $matchedArticle) {
                $planDateStr = $plan->publish_date->format('Y-m-d');
                $matchedArticle = $unmatchedYearArticles->first(
                    fn (Article $a) => $a->published_at
                        && $a->published_at->timezone('Asia/Bangkok')->format('Y-m-d') === $planDateStr
                );
            }

            if ($matchedArticle) {
                $matchedArticleIds[$matchedArticle->id] = true;
                $unmatchedYearArticles->forget($matchedArticle->id);
            }

            $monthNum = (int) $plan->publish_date->month;
            $displayTime = ($matchedArticle && $matchedArticle->published_at)
                ? $matchedArticle->published_at->timezone('Asia/Bangkok')->format('H:i')
                : ($plan->publish_time ?: '09:00');

            $unifiedByMonthNum[$monthNum][] = [
                'kind' => $matchedArticle ? 'linked' : 'plan_only',
                'plan' => $plan,
                'article' => $matchedArticle,
                'month_num' => $monthNum,
                'month_name' => $thaiMonths[$monthNum],
                'date_day' => $plan->publish_date->format('j'),
                'time' => $displayTime,
                'type' => (string) ($plan->type ?: 'Evergreen'),
                'sort_key' => $plan->publish_date->format('Y-m-d') . ' ' . $displayTime,
            ];
        }

        // Add any remaining articles in $planYear that are not linked to a plan.
        foreach ($unmatchedYearArticles as $standaloneArticle) {
            $dt = $standaloneArticle->published_at->timezone('Asia/Bangkok');
            $monthNum = (int) $dt->format('n');
            $displayTime = $dt->format('H:i');
            $isLottery = LotteryResult::isLotterySlug($standaloneArticle->slug);

            $unifiedByMonthNum[$monthNum][] = [
                'kind' => 'article_only',
                'plan' => null,
                'article' => $standaloneArticle,
                'month_num' => $monthNum,
                'month_name' => $thaiMonths[$monthNum],
                'date_day' => $dt->format('j'),
                'time' => $displayTime,
                'type' => $isLottery ? 'หวย' : 'บทความนอกแผน',
                'sort_key' => $dt->format('Y-m-d H:i'),
            ];
        }

        // Merge pending scheduled content revisions (URL-preserving updates) for $planYear
        $pendingRevisionsByArticleId = collect();
        if (Schema::hasTable('article_revisions')) {
            $pendingRevisionsByArticleId = ArticleRevision::query()
                ->where('status', ArticleRevision::STATUS_PENDING)
                ->orderBy('scheduled_at')
                ->get()
                ->groupBy('article_id');

            $yearRevisions = ArticleRevision::query()
                ->with('article')
                ->where('status', ArticleRevision::STATUS_PENDING)
                ->whereNotNull('scheduled_at')
                ->whereYear('scheduled_at', $planYear)
                ->orderBy('scheduled_at')
                ->get();

            foreach ($yearRevisions as $revision) {
                if (! $revision->article) {
                    continue;
                }
                $dt = $revision->scheduled_at->copy()->timezone('Asia/Bangkok');
                $monthNum = (int) $dt->format('n');
                $dateStr = $dt->format('Y-m-d');
                $displayTime = $dt->format('H:i');

                // If there is a plan-only row on the exact same date, attach this revision to it
                // so seasonal refresh dates (e.g. Valentine's Day) show cleanly as 1 row.
                $mergedIntoPlan = false;
                if (! empty($unifiedByMonthNum[$monthNum])) {
                    foreach ($unifiedByMonthNum[$monthNum] as $idx => $existingRow) {
                        if (
                            ($existingRow['kind'] ?? null) === 'plan_only'
                            && ! empty($existingRow['plan'])
                            && $existingRow['plan']->publish_date->format('Y-m-d') === $dateStr
                        ) {
                            $unifiedByMonthNum[$monthNum][$idx]['kind'] = 'scheduled_update';
                            $unifiedByMonthNum[$monthNum][$idx]['revision'] = $revision;
                            $unifiedByMonthNum[$monthNum][$idx]['time'] = $displayTime;
                            $unifiedByMonthNum[$monthNum][$idx]['sort_key'] = $dt->format('Y-m-d H:i');
                            $mergedIntoPlan = true;
                            break;
                        }
                    }
                }

                if (! $mergedIntoPlan) {
                    $unifiedByMonthNum[$monthNum][] = [
                        'kind' => 'scheduled_update',
                        'plan' => null,
                        'article' => null,
                        'revision' => $revision,
                        'month_num' => $monthNum,
                        'month_name' => $thaiMonths[$monthNum],
                        'date_day' => $dt->format('j'),
                        'time' => $displayTime,
                        'type' => 'อัปเดตเนื้อหา',
                        'sort_key' => $dt->format('Y-m-d H:i'),
                    ];
                }
            }
        }

        ksort($unifiedByMonthNum);
        $unifiedMonthGroups = collect();
        foreach ($unifiedByMonthNum as $monthNum => $rows) {
            usort($rows, fn (array $a, array $b) => strcmp($a['sort_key'], $b['sort_key']));
            $unifiedMonthGroups->put($thaiMonths[$monthNum], collect($rows));
        }

        // Unmatched articles without published_at appear in their own top section.
        $undatedUnifiedRows = $undatedArticles
            ->reject(fn (Article $a) => isset($matchedArticleIds[$a->id]))
            ->map(function (Article $a): array {
                $isLottery = LotteryResult::isLotterySlug($a->slug);

                return [
                    'kind' => 'article_only',
                    'plan' => null,
                    'article' => $a,
                    'month_num' => 0,
                    'month_name' => 'ยังไม่กำหนดวันเผยแพร่',
                    'date_day' => '-',
                    'time' => '',
                    'type' => $isLottery ? 'หวย' : 'บทความนอกแผน',
                    'sort_key' => '0000-00-00 00:00',
                ];
            })
            ->values();

        // Preload LotteryResult records for all lottery articles shown on the page to avoid N+1 queries.
        $lotteryResultsBySlug = [];
        if (Schema::hasTable('lottery_results')) {
            $allVisibleArticles = $articles->getCollection()
                ->concat($articlesById->values())
                ->unique('id');

            $lotterySlugsOnPage = $allVisibleArticles
                ->pluck('slug')
                ->map(fn ($slug) => Str::lower(trim((string) $slug)))
                ->filter(fn (string $slug) => LotteryResult::isLotterySlug($slug))
                ->unique()
                ->values();

            if ($lotterySlugsOnPage->isNotEmpty()) {
                $allLotteryResults = LotteryResult::query()
                    ->orderByRaw('COALESCE(source_draw_date, draw_date) DESC')
                    ->orderByDesc('fetched_at')
                    ->orderByDesc('id')
                    ->get();

                foreach ($lotterySlugsOnPage as $lotterySlug) {
                    if ($lotterySlug === 'thai-goverment-lottery-latest-results') {
                        $lotteryResultsBySlug[$lotterySlug] = $allLotteryResults->first();
                        continue;
                    }

                    if (preg_match(LotteryResult::SLUG_PATTERN, $lotterySlug, $m) === 1) {
                        $yr = (int) $m[1];
                        $mo = (int) $m[2];
                        $rd = (string) $m[3];
                        $lotteryResultsBySlug[$lotterySlug] = $allLotteryResults->first(function (LotteryResult $r) use ($yr, $mo, $rd): bool {
                            $d = $r->source_draw_date ?? $r->draw_date;
                            if ($d === null) {
                                return false;
                            }
                            return (int) $d->format('Y') === $yr
                                && (int) $d->format('n') === $mo
                                && LotteryResult::matchesRound($d, $rd);
                        });
                    }
                }
            }
        }

        $existingArticlesInfo = Article::query()
            ->select('id', 'title', 'published_at', 'is_published', 'slug')
            ->get()
            ->map(function($a) {
                return [
                    'date' => $a->published_at ? $a->published_at->timezone('Asia/Bangkok')->format('Y-m-d') : null,
                    'title' => strtolower($a->title),
                    'slug' => strtolower($a->slug),
                ];
            });

        return view('admin.articles', compact(
            'articles',
            'existingArticlesInfo',
            'articlePlans',
            'tableExists',
            'planYear',
            'lotteryResultsBySlug',
            'unifiedMonthGroups',
            'undatedUnifiedRows',
            'pendingRevisionsByArticleId'
        ));
    })->name('articles');

    // Manager-only article plan management
    Route::post('/article-plans', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\ArticlePlanController::class)->store($request);
    })->name('article-plans.store');

    Route::put('/article-plans/{articlePlan}', function (Request $request, \App\Models\ArticlePlan $articlePlan) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\ArticlePlanController::class)->update($request, $articlePlan);
    })->name('article-plans.update');

    Route::delete('/article-plans/{articlePlan}', function (\App\Models\ArticlePlan $articlePlan) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\ArticlePlanController::class)->destroy($articlePlan);
    })->name('article-plans.destroy');

    // Plan API endpoints (AJAX / calendar interface) - Manager only
    Route::get('/articles/api/plans/month/{year}/{month}', function ($year, $month) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\PlanApiController::class)->forMonth($year, $month);
    })->name('api.plans.month');

    Route::get('/articles/api/plans/week/{year}/{week}', function ($year, $week) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\PlanApiController::class)->forWeek($year, $week);
    })->name('api.plans.week');

    Route::get('/articles/api/plans/upcoming', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\PlanApiController::class)->upcoming();
    })->name('api.plans.upcoming');

    Route::patch('/articles/api/plans/{plan}/status', function (Request $request, \App\Models\ArticlePlan $plan) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }
        return app(\App\Http\Controllers\Admin\PlanApiController::class)->updateStatus($request, $plan);
    })->name('api.plans.update-status');

    Route::post('/articles/check-slug', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }
        $slug = Article::stripYearFromSlug((string) $request->input('slug'));
        $ignoreId = $request->input('ignore_id');
        
        $exists = Article::query()
            ->where('slug', $slug)
            ->when($ignoreId, function ($query) use ($ignoreId) {
                return $query->where('id', '!=', $ignoreId);
            })
            ->exists();
            
        return response()->json(['exists' => $exists, 'slug' => $slug]);
    })->name('articles.check-slug');

    Route::post('/articles/api/generate-ai', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'keywords' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'in:claude-3-5-sonnet,gpt-4o,gpt-4o-mini'],
        ]);

        $apiKey = env('INFERSTACK_API_KEY');
        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'error' => 'กรุณาตั้งค่า INFERSTACK_API_KEY ในไฟล์ .env ก่อนใช้งานครับ'
            ], 400);
        }

        $topic = $request->input('topic');
        $keywords = $request->input('keywords', '');
        $selectedModel = $request->input('model', env('INFERSTACK_MODEL', 'claude-3-5-sonnet'));

        $prompt = "เขียนบทความภาษาไทยเกี่ยวกับหัวข้อ: \"$topic\" " . ($keywords ? "และเน้นคำสำคัญ (Keywords): \"$keywords\"" : "") . "\n"
            . "โดยบทความจะต้องมีความยาวพอสมควร มีสไตล์การเขียนที่เป็นธรรมชาติ น่าเชื่อถือ ถูกหลักโหราศาสตร์/ตัวเลข (หากเกี่ยวข้อง) และเหมาะสมกับการทำ SEO\n"
            . "ผลลัพธ์ที่คุณตอบกลับต้องเป็น JSON Object ตาม Schema ที่กำหนดไว้เท่านั้น ห้ามมีคำเกริ่นนำหรือคำพูดอื่นนอกเหนือจาก JSON";

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $apiKey,
            ])
            ->timeout(120)
            ->post('https://api.inferstack.net/v1/chat/completions', [
                'model' => $selectedModel,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'คุณคือผู้เชี่ยวชาญด้านการเขียนบทความ SEO และโหราศาสตร์/พลังตัวเลขในประเทศไทย ที่เขียนบทความภาษาไทยได้ลื่นไหล น่าอ่าน และใช้ภาษาอย่างเป็นมืออาชีพ คุณจะตอบคำขอของลูกค้าเป็น JSON ตาม schema ที่กำหนดไว้เสมอ'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => [
                            'type' => 'string',
                            'description' => 'หัวข้อบทความที่น่าสนใจ ดึงดูด และสอดคล้องกับหลัก SEO ความยาว 60-80 ตัวอักษร'
                        ],
                        'excerpt' => [
                            'type' => 'string',
                            'description' => 'คำเกริ่นย่อ หรือคำโปรยสั้นๆ 2-3 ประโยคเพื่อดึงดูดความสนใจบนการ์ดหน้ารวม'
                        ],
                        'content' => [
                            'type' => 'string',
                            'description' => 'เนื้อหาบทความแบบยาว ละเอียด โดยต้องจัดรูปแบบด้วย HTML tags เท่านั้น (เช่น <h2>, <p>, <ul>, <li>, <strong>, <em>, <ol>) เพื่อให้แสดงผลได้อย่างสวยงามบนเว็บ'
                        ],
                        'meta_description' => [
                            'type' => 'string',
                            'description' => 'คำอธิบายบทความสั้นๆ สำหรับแสดงบนหน้าค้นหาของ Google ความยาวไม่เกิน 150 ตัวอักษร'
                        ],
                        'keywords' => [
                            'type' => 'string',
                            'description' => 'คีย์เวิร์ดหลักของบทความ 3-5 คำ คั่นด้วยเครื่องหมายจุลภาค (,)'
                        ],
                        'lsi_keywords' => [
                            'type' => 'string',
                            'description' => 'คีย์เวิร์ดที่เกี่ยวข้อง (LSI) 3-5 คำ คั่นด้วยเครื่องหมายจุลภาค (,)'
                        ],
                        'landscape_prompt' => [
                            'type' => 'string',
                            'description' => 'Prompt ภาษาอังกฤษแบบละเอียดสูง (ความยาว 60-100 คำ) สำหรับเจนรูปหน้าปกบทความขนาด 16:9 ต้องระบุให้ครบ: 1) ตัวแบบหลักและองค์ประกอบย่อยที่สื่อถึงเนื้อหา 2) ฉากหน้า ฉากกลาง และฉากหลังที่มีมิติ 3) แสงเงาและบรรยากาศ (เช่น warm golden lighting, volumetric light, cinematic depth of field) 4) พื้นผิวและรายละเอียดที่ประณีต (ultra-detailed, rich textures, editorial photography style) 5) โทนสีที่หรูหราสมจริง และลงท้ายด้วย no text, no letters, no watermark'
                        ],
                        'square_prompt' => [
                            'type' => 'string',
                            'description' => 'Prompt ภาษาอังกฤษแบบละเอียดสูง (ความยาว 60-100 คำ) สำหรับเจนรูปเนื้อหาบทความขนาด 1:1 ต้องระบุให้ครบ: 1) ตัวแบบหลักตรงกลางที่โดดเด่นและองค์ประกอบเสริมรอบข้าง 2) เลเยอร์ฉากหน้าและฉากหลังที่มีมิติ 3) แสงเงาและบรรยากาศ (เช่น dramatic warm studio lighting, soft bokeh, glowing accents) 4) พื้นผิวและรายละเอียดคมชัด (ultra-detailed, intricate textures, high-end photography style) 5) โทนสีที่กลมกลืน และลงท้ายด้วย no text, no letters, no watermark'
                        ]
                    ],
                    'required' => [
                        'title', 'excerpt', 'content', 'meta_description', 'keywords', 'lsi_keywords', 'landscape_prompt', 'square_prompt'
                    ]
                ]
            ]);

            if ($response->failed()) {
                $errMessage = $response->json('error.message') ?? $response->body();
                return response()->json([
                    'success' => false,
                    'error' => 'การเรียกใช้งาน API ล้มเหลว: ' . $errMessage
                ], 500);
            }

            $result = $response->json();
            $contentStr = $result['choices'][0]['message']['content'] ?? null;
            if (!$contentStr) {
                return response()->json([
                    'success' => false,
                    'error' => 'ไม่พบเนื้อหาที่ตอบกลับจาก API'
                ], 500);
            }

            $data = json_decode($contentStr, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                if (preg_match('/\{.*\}/s', $contentStr, $matches)) {
                    $data = json_decode($matches[0], true);
                }
            }

            if (!$data || json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'success' => false,
                    'error' => 'ผลลัพธ์จาก AI ไม่ได้อยู่ในรูปแบบ JSON ที่ถูกต้อง: ' . substr($contentStr, 0, 200)
                ], 500);
            }

            return response()->json([
                'success' => true,
                'data' => $data
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => 'เกิดข้อผิดพลาดในการเชื่อมต่อ: ' . $e->getMessage()
            ], 500);
        }
    })->name('articles.generate-ai');

    Route::post('/articles/auto-gen-lottery', function () use ($ensureAdmin, $resolveArticleImageMeta) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $latestLottery = \App\Models\LotteryResult::query()
            ->orderByRaw('COALESCE(source_draw_date, draw_date) DESC')
            ->orderByDesc('fetched_at')
            ->orderByDesc('id')
            ->first();

        if (!$latestLottery) {
            return back()->withErrors(['auto_gen' => 'ไม่พบข้อมูลหวยในระบบ ไม่สามารถสร้างบทความได้']);
        }

        $drawDate = $latestLottery->source_draw_date ?? $latestLottery->draw_date;
        if (!$drawDate) {
            return back()->withErrors(['auto_gen' => 'ข้อมูลหวยงวดล่าสุดไม่มีวันที่ ไม่สามารถสร้างบทความได้']);
        }

        // Determine slug (supports first / second / third for Dec 30 year-end draw)
        $slug = LotteryResult::slugForDate($drawDate);

        // Check if article already exists
        $existing = \App\Models\Article::query()->where('slug', $slug)->first();
        if ($existing) {
            return redirect()->route('admin.articles.edit', $existing)
                ->with('status_message', 'บทความหวยงวดนี้มีอยู่แล้วในระบบ พาท่านมาหน้าแก้ไขครับ');
        }

        // Thai Month Mapping
        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        $thaiDateStr = $drawDate->format('j') . ' ' . $thaiMonths[(int)$drawDate->format('n')] . ' ' . ($drawDate->format('Y') + 543);

        $title = "ตรวจหวยรัฐบาล งวดประจำวันที่ $thaiDateStr ผลสลากกินแบ่งรัฐบาล";

        $article = \App\Models\Article::query()->create([
            'title' => $title,
            'slug' => $slug,
            'excerpt' => "ตรวจผลสลากกินแบ่งรัฐบาล งวดวันที่ $thaiDateStr อัปเดตข้อมูลรวดเร็ว ทันใจ พร้อมเช็ครางวัลที่ 1 และรางวัลอื่นๆ",
            'content' => "รายงานผลสลากกินแบ่งรัฐบาล งวดวันที่ {$drawDate->format('d/m/Y')}<br>",
            'is_published' => true,
            'is_auto_post' => false,
            'published_at' => now(),
            'author_user_id' => session('admin_user_id'),
        ]);

        // Generate real SVG covers immediately from the saved LotteryResult
        $latestLottery->load('prizes');
        $imageService = app(LineLotteryImageService::class);
        $pathBase = "articles/{$drawDate->year}/{$article->slug}";
        $squareSvgFilename = "{$article->slug}_square.svg";
        $landscapeSvgFilename = "{$article->slug}_landscape.svg";
        Storage::disk('public')->put("{$pathBase}/{$squareSvgFilename}", $imageService->generateSquareSvg($latestLottery));
        Storage::disk('public')->put("{$pathBase}/{$landscapeSvgFilename}", $imageService->generateLandscapeSvg($latestLottery));
        $article->update([
            'cover_image_path' => "{$pathBase}/{$squareSvgFilename}",
            'cover_image_square_path' => "{$pathBase}/{$squareSvgFilename}",
            'cover_image_landscape_path' => "{$pathBase}/{$landscapeSvgFilename}",
        ]);

        // Trigger latest sync if API is available
        \Illuminate\Support\Facades\Artisan::call('lottery:fetch-latest', ['--force' => true]);

        return redirect()->route('admin.articles')
            ->with('status_message', 'สร้างและเผยแพร่บทความหวยงวดล่าสุดเรียบร้อยแล้วครับ!');
    })->name('articles.auto-gen-lottery');

    Route::get('/articles/create', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }
        return view('admin.article-create');
    })->name('articles.create');

    Route::post('/articles/{article}/upload-rendered-image', function (Request $request, Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;

        $validated = $request->validate([
            'type' => ['nullable', 'in:landscape,square'],
            'image' => ['required', 'string'],
        ]);

        $type = $validated['type'] ?? 'landscape';
        $base64Data = $validated['image'];

        if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=\s]+)$#', $base64Data, $matches)) {
            return response()->json(['success' => false, 'error' => 'Invalid image data']);
        }

        try {
            $encoded = preg_replace('/\s+/', '', str_replace(' ', '+', $matches[1]));
            $decoded = base64_decode($encoded, true);

            if ($decoded === false || $decoded === '') {
                return response()->json(['success' => false, 'error' => 'Invalid image data']);
            }

            $filename = $type === 'landscape' ? $article->cover_image_landscape_path : $article->cover_image_square_path;

            if ($filename && preg_match('/\.(svg|png|jpe?g|webp)$/i', $filename)) {
                $filename = preg_replace('/\.(svg|png|jpe?g|webp)$/i', '.png', $filename);
            } else {
                $sourcePath = $article->cover_image_landscape_path
                    ?: $article->cover_image_square_path
                    ?: $article->cover_image_path
                    ?: 'articles/rendered/' . $article->slug . '.svg';

                $articleDir = trim(dirname($sourcePath), '.');
                if ($articleDir === '' || $articleDir === '/') {
                    $articleDir = 'articles/rendered';
                }

                $filename = $articleDir . '/' . $article->slug . ($type === 'landscape' ? '_cover' : '') . '.png';
            }

            $originalPath = $type === 'landscape'
                ? $article->cover_image_landscape_path
                : $article->cover_image_square_path;

            Storage::disk('public')->put($filename, $decoded);

            // ลบ SVG เก่าถ้าไฟล์ที่ save ใหม่เป็น PNG แทน
            if ($originalPath && preg_match('/\.svg$/i', $originalPath) && $originalPath !== $filename) {
                Storage::disk('public')->delete($originalPath);
            }

            if ($type === 'landscape') {
                $article->cover_image_landscape_path = $filename;
            } else {
                $article->cover_image_square_path = $filename;
                $article->cover_image_path = $filename;
            }
            $article->save();

            return response()->json(['success' => true, 'path' => $filename]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }
    })->name('articles.upload-rendered-image');

    // ระบบ Proxy ดึงรูปวาด (SVG): เพื่อแก้ปัญหา Nginx บล็อกการเข้าถึงไฟล์ .svg (403 Forbidden)
    Route::get('/articles/get-svg-proxy', function (Illuminate\Http\Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }
        $path = ltrim(trim((string) $request->query('path', '')), '/');
        if (
            $path === ''
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || str_contains($path, "\0")
            || preg_match('#^articles?/[a-zA-Z0-9/_\-]+\.svg$#i', $path) !== 1
        ) {
            abort(403);
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            abort(404);
        }
        return response(\Illuminate\Support\Facades\Storage::disk('public')->get($path), 200)
            ->header('Content-Type', 'image/svg+xml');
    })->name('articles.get-svg-proxy');

    // ระบบรับรูปภาพที่วาดเสร็จจาก Browser: รับ PNG (Base64) มาเก็บไว้ที่ temp_lottery ชั่วคราวเพื่อส่งให้ LINE/FB
    Route::post('/articles/upload-temp-image', function (Illuminate\Http\Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }
        $data = $request->input('image');
        if (!$data) return response()->json(['success' => false, 'error' => 'No data']);
        
        $image = str_replace('data:image/png;base64,', '', $data);
        $image = str_replace(' ', '+', $image);
        $imageName = 'temp_render_' . time() . '_' . uniqid() . '.png';
        
        \Illuminate\Support\Facades\Storage::disk('public')->put('temp_lottery/' . $imageName, base64_decode($image));
        
        return response()->json([
            'success' => true, 
            'path' => 'temp_lottery/' . $imageName,
            'url' => \Illuminate\Support\Facades\Storage::disk('public')->url('temp_lottery/' . $imageName)
        ]);
    })->name('articles.upload-temp-image');

    Route::post('/articles/{article}/report-render-error', function (Illuminate\Http\Request $request, \App\Models\Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        $errorMessage = $request->input('error', 'Unknown rendering error');
        $notifier = app(\App\Services\LineNotifier::class);
        $msg = "⚠️ [แจ้งเตือนระบบวาดรูป]\n\n";
        $msg .= "พบปัญหาการวาดรูปบทความ: {$article->title}\n";
        $msg .= "ID: {$article->id}\n";
        $msg .= "ข้อความ Error: {$errorMessage}\n\n";
        $msg .= "ระบบได้ระงับการแชร์ Facebook เพื่อป้องกันความผิดพลาดครับ";
        $notifier->queueText('rendering_error', $msg);
        return response()->json(['success' => true]);
    })->name('articles.report-render-error');

    Route::post('/articles/{article}/share-line', function (Request $request, \App\Models\Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;

        Log::info("Manual LINE Share: Article ID [{$article->id}], Title [{$article->title}]");

        $articleUrl = route('articles.show', $article->slug);
        $isLotteryArticle = LotteryResult::isLotterySlug($article->slug);

        if ($isLotteryArticle) {
            // บทความหวย: ค้นหา LotteryResult ตามปี/เดือน/รอบ (first/second/third) จาก slug ก่อน
            $lotteryResult = LotteryResult::findForSlug($article->slug, withPrizes: false);
            if (!$lotteryResult && $article->published_at) {
                $date = $article->published_at->copy()->timezone('Asia/Bangkok')->toDateString();
                $lotteryResult = LotteryResult::where('draw_date', $date)->first();
            }

            // สร้าง Thai date
            $thaiMonths = [1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'];
            $rawDrawDate = $lotteryResult?->source_draw_date ?? $lotteryResult?->draw_date;
            $drawDate = $rawDrawDate
                ? Carbon::parse($rawDrawDate)
                : ($article->published_at?->copy()->timezone('Asia/Bangkok') ?? now('Asia/Bangkok'));
            $thaiDate = $drawDate->format('j') . ' ' . ($thaiMonths[(int)$drawDate->format('n')] ?? '') . ' ' . ((int)$drawDate->format('Y') + 543);

            $template = config('services.lottery.line_template_lottery_manual');
            $text = str_replace(['{thai_draw_date}', '{article_url}'], [$thaiDate, $articleUrl], $template);

            Log::info("Manual LINE Share (Lottery): Sending with Thai date [{$thaiDate}]");
        } else {
            // บทความทั่วไป: ส่งชื่อ + excerpt + URL ไม่มีรูป
            $template = config('services.lottery.line_template_regular_manual');
            $excerpt = $article->excerpt ? strip_tags($article->excerpt) : '';
            $text = str_replace(['{title}', '{excerpt}', '{article_url}'], [$article->title, $excerpt, $articleUrl], $template);

            Log::info("Manual LINE Share (Regular): Sending text-only message.");
        }

        $log = app(\App\Services\LineNotifier::class)->queueMessages(
            eventType: 'article_shared',
            messages: [['type' => 'text', 'text' => $text]],
            notifiable: $article,
            destinationKey: $isLotteryArticle ? 'lottery' : null
        );

        if ($log === null) {
            return back()->withErrors(['share_line' => 'LINE ยังไม่ได้ตั้งค่า หรือไม่สามารถส่งข้อความได้']);
        }

        if ($log->status === \App\Models\LineNotificationLog::STATUS_FAILED) {
            return back()->withErrors([
                'share_line' => 'ส่งข้อความเข้า LINE ไม่สำเร็จ ❌ : ' . ($log->error_message ?: 'กรุณาตรวจสอบ Logs'),
            ]);
        }

        $isTestMode = (bool) config('services.line.test_mode', false)
            && trim((string) config('services.line.admin_user_id', '')) !== '';

        $statusMessage = $isTestMode
            ? 'ส่งทดสอบผ่าน LINE OA เข้าแชทส่วนตัวเรียบร้อยแล้ว ✅ (เห็นคนเดียว ไม่ใช่ Broadcast และยังไม่ส่งเข้ากลุ่ม)'
            : 'ส่งบทความเข้ากลุ่ม LINE เรียบร้อยแล้ว ✅';

        return back()->with('status_message', $statusMessage);
    })->name('articles.share-line');

    Route::post('/articles/{article}/broadcast-line', function (Request $request, \App\Models\Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;

        if (strtolower(trim((string) $request->input('confirmation', ''))) !== 'confirm') {
            return back()->withErrors(['broadcast' => 'กรุณาพิมพ์ confirm เพื่อยืนยันก่อน Broadcast ไปยัง LINE Official']);
        }
        
        if ($article->is_line_broadcasted) {
            return back()->withErrors(['broadcast' => 'บทความนี้ถูก Broadcast ไปแล้ว']);
        }

        $result = app(\App\Services\LineNotifier::class)->broadcastArticle(
            $article,
            $request->input('manual_image_url')
        );

        if (! ($result['success'] ?? false)) {
            return back()->withErrors(['broadcast' => 'Broadcast ไม่สำเร็จ กรุณาตรวจสอบการตั้งค่า LINE หรือ Logs']);
        }

        $article->update(['is_line_broadcasted' => true]);

        return back()->with('status_message', 'Broadcast ข้อความเรียบร้อยแล้ว');
    })->name('articles.broadcast-line');

    Route::post('/articles/{article}/share-fb', function (Request $request, Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (strtolower(trim((string) $request->input('confirmation', ''))) !== 'confirm') {
            return back()->withErrors(['fb_share' => 'กรุณาพิมพ์ confirm เพื่อยืนยันก่อนแชร์ไปที่ Facebook Page']);
        }
        
        $res = app(\App\Services\FacebookPagePoster::class)->postArticle($article, request('manual_image_url'));
        
        if ($res['success']) {
            if ($article->notified_at === null) {
                $article->forceFill(['notified_at' => now('Asia/Bangkok')])->save();
            }

            return back()->with('status_message', 'แชร์บทความไปที่ Facebook Page สำเร็จ ✅');
        }
        
        return back()->withErrors(['fb_share' => 'แชร์ไปที่ Facebook Page ไม่สำเร็จ ❌ : ' . ($res['error'] ?? 'Unknown Error')]);
    })->name('articles.share-fb');

    Route::post('/articles/{article}/share-social', function (Request $request, Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (strtolower(trim((string) $request->input('confirmation', ''))) !== 'confirm') {
            return back()->withErrors(['share_social' => 'กรุณาพิมพ์ confirm เพื่อยืนยันก่อนแชร์ไปที่ Facebook Page']);
        }

        $manualImagePath = trim((string) $request->input('manual_image_url', ''));

        $fbResult = app(\App\Services\FacebookPagePoster::class)->postArticle(
            $article->fresh() ?? $article,
            $manualImagePath !== '' ? $manualImagePath : null
        );

        if ($fbResult['success'] ?? false) {
            $freshArticle = $article->fresh();
            if ($freshArticle && $freshArticle->notified_at === null) {
                $freshArticle->forceFill(['notified_at' => now('Asia/Bangkok')])->save();
            }

            return back()->with('status_message', 'แชร์ไปที่ Facebook Page สำเร็จ ✅');
        }

        return back()->withErrors([
            'share_social' => 'แชร์ไปที่ Facebook Page ไม่สำเร็จ ❌ : ' . ($fbResult['error'] ?? 'Unknown Error'),
        ]);
    })->name('articles.share-social');

    Route::post('/articles/{article}/share-ig', function (Request $request, Article $article) use ($ensureAdmin, $articleColumnExists) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (strtolower(trim((string) $request->input('confirmation', ''))) !== 'confirm') {
            return back()->withErrors(['share_ig' => 'กรุณาพิมพ์ confirm เพื่อยืนยันก่อนแชร์ไปที่ Instagram']);
        }

        $manualImagePath = trim((string) $request->input('manual_image_url', ''));

        $igResult = app(\App\Services\InstagramPoster::class)->postArticle(
            $article->fresh() ?? $article,
            $manualImagePath !== '' ? $manualImagePath : null
        );

        if ($igResult['success'] ?? false) {
            $freshArticle = $article->fresh();
            if ($freshArticle && $articleColumnExists('ig_posted_at') && $freshArticle->ig_posted_at === null) {
                $freshArticle->forceFill(['ig_posted_at' => now('Asia/Bangkok')])->save();
            }

            $detail = ($igResult['post_type'] ?? null) === 'carousel' && ! empty($igResult['photo_count'])
                ? ' (Carousel ' . (int) $igResult['photo_count'] . ' รูป)'
                : '';

            return back()->with('status_message', 'แชร์ไปที่ Instagram สำเร็จ' . $detail);
        }

        return back()->withErrors([
            'share_ig' => 'แชร์ไปที่ Instagram ไม่สำเร็จ: ' . ($igResult['error'] ?? 'Unknown Error'),
        ]);
    })->name('articles.share-ig');

    Route::post('/articles', function (Request $request) use ($ensureAdmin, $buildArticleSlug, $resolvePlannedArticlePublishedAt, $resolveArticleImageMeta, $sanitizeArticleContent, $articleColumnExists, $ensurePublicStorageLink, $decodeBase64Image, $moveTmpImagesToPermanent, $prepareCardSectionsForStorage, $prepareLineBroadcastBubblesForStorage) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $layoutType = Article::normalizeLayoutType($request->input('layout_type', Article::LAYOUT_STANDARD));
        $isMultiCard = $layoutType === Article::LAYOUT_MULTI_CARD;

        $rules = [
            'layout_type' => ['nullable', 'string', Rule::in(Article::layoutTypes())],
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'string'],
            'fb_post_message' => ['nullable', 'string', 'max:5000'],
            'fb_post_type' => ['nullable', 'string', Rule::in(Article::fbPostTypes())],
            'line_broadcast_message' => ['nullable', 'string', 'max:' . Article::LINE_BROADCAST_MAX_LENGTH],
            'line_broadcast_bubbles' => ['nullable', 'array', 'max:' . Article::LINE_BROADCAST_MAX_BUBBLES],
            'line_broadcast_bubbles.*.type' => ['nullable', 'string', Rule::in(['text', 'image'])],
            'line_broadcast_bubbles.*.text' => ['nullable', 'string', 'max:' . Article::LINE_BROADCAST_MAX_LENGTH],
            'line_broadcast_bubbles.*.source' => ['nullable', 'string', Rule::in(['auto_cover', 'cover_square', 'cover_landscape', 'custom'])],
            'line_broadcast_bubbles.*.image_path' => ['nullable', 'string', 'max:500'],
            'ig_post_message' => ['nullable', 'string', 'max:' . Article::IG_CAPTION_MAX_LENGTH],
            'content' => [$isMultiCard ? 'nullable' : 'required', 'string'],
            'meta_description' => ['nullable', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string'],
            'lsi_keywords' => ['nullable', 'string'],
            'recommended_numbers_heading' => ['nullable', 'string', 'max:255'],
            'recommended_number_groups' => ['nullable', 'array'],
            'recommended_number_groups.*.title' => ['nullable', 'string', 'max:120'],
            'recommended_number_groups.*.numbers' => ['nullable'],
            'recommended_number_groups.*.excluded_numbers' => ['nullable'],
            'published_at' => ['nullable'],
            'land_path' => ['nullable', 'string', 'max:500'],
            'sq_path' => ['nullable', 'string', 'max:500'],
            'image_guidelines' => ['nullable', 'array'],
            'image_guidelines.landscape_prompt' => ['nullable', 'string'],
            'image_guidelines.square_prompt' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
            'is_auto_post' => ['nullable', 'boolean'],
            'is_auto_line_broadcast' => ['nullable', 'boolean'],
        ];

        if ($isMultiCard) {
            $rules['card_sections'] = ['required', 'array', 'min:1'];
            $rules['card_sections.*.id'] = ['nullable', 'string', 'max:80'];
            $rules['card_sections.*.pair_badge'] = ['nullable', 'string', 'max:80'];
            $rules['card_sections.*.title'] = ['nullable', 'string', 'max:190'];
            $rules['card_sections.*.tagline'] = ['nullable', 'string', 'max:255'];
            $rules['card_sections.*.summary'] = ['nullable', 'string', 'max:4000'];
            $rules['card_sections.*.highlights'] = ['nullable'];
            $rules['card_sections.*.highlights_text'] = ['nullable', 'string', 'max:4000'];
            $rules['card_sections.*.suitable_for'] = ['nullable', 'string', 'max:500'];
            $rules['card_sections.*.image_path'] = ['nullable', 'string', 'max:500'];
            $rules['card_sections.*.numbers'] = ['nullable'];
            $rules['card_sections.*.excluded_numbers'] = ['nullable'];
        }

        $data = $request->validate($rules);

        $previewNormalizedCards = $isMultiCard ? Article::normalizeCardSections($data['card_sections'] ?? null) : null;
        if ($isMultiCard && ($previewNormalizedCards === null || $previewNormalizedCards === [])) {
            throw ValidationException::withMessages([
                'card_sections' => 'กรุณากรอกข้อมูลการ์ดอย่างน้อย 1 การ์ดสำหรับบทความหลายรูป',
            ]);
        }

        $slugInput = trim((string) ($data['slug'] ?? ''));
        $slug = $slugInput !== '' ? Article::stripYearFromSlug($slugInput) : $buildArticleSlug($data['title']);
        if ($slug === '') {
            $slug = $buildArticleSlug($data['title']);
        } elseif (Article::query()->where('slug', $slug)->exists()) {
            $slug = $buildArticleSlug($slug);
        }

        $isPublished = $request->boolean('is_published');
        $publishedAt = $data['published_at'] ?? null;
        if ($publishedAt) {
            if (is_numeric($publishedAt)) {
                $publishedAt = \Illuminate\Support\Carbon::createFromTimestamp($publishedAt)->timezone(config('app.timezone'));
            } else {
                $publishedAt = \Illuminate\Support\Carbon::parse($publishedAt, 'Asia/Bangkok')->setTimezone(config('app.timezone'));
            }
        }
        if ($publishedAt === null) {
            $publishedAt = $resolvePlannedArticlePublishedAt($slug, $data['title']);
        }
        if ($isPublished && $publishedAt === null) {
            $publishedAt = now();
        }

        $imageDate = $publishedAt ? $publishedAt->copy()->setTimezone('Asia/Bangkok') : Carbon::now('Asia/Bangkok');
        $imageMeta = $resolveArticleImageMeta($slug, $imageDate);

        $coverImagePath = null;
        $coverImageLandscapePath = null;
        $coverImageSquarePath = null;
        $imageGuidelines = array_filter([
            'landscape_prompt' => trim((string) ($data['image_guidelines']['landscape_prompt'] ?? '')) ?: null,
            'square_prompt' => $isMultiCard ? null : (trim((string) ($data['image_guidelines']['square_prompt'] ?? '')) ?: null),
        ]);

        $content = $isMultiCard ? '' : $sanitizeArticleContent(trim((string) ($data['content'] ?? '')));
        $storedCardSections = null;

        try {
            $docRoot = public_path();
            $storageDir = rtrim($docRoot, '/') . '/storage/';

            // Use pre-uploaded path from /p/img endpoint (already saved to storage).
            // Move cover images from tmp to permanent directory
            $disk = Storage::disk('public');
            $permDir = $imageMeta['directory'];
            if (!$disk->exists($permDir)) {
                $disk->makeDirectory($permDir);
            }

            $landPath = trim((string) ($data['land_path'] ?? ''));
            if ($landPath !== '' && $disk->exists($landPath)) {
                if (str_contains($landPath, 'articles/tmp/')) {
                    $newLandPath = $permDir . '/' . basename($landPath);
                    $disk->copy($landPath, $newLandPath); // Use copy so content replacement can still find it in tmp
                    $coverImageLandscapePath = $newLandPath;
                } else {
                    $coverImageLandscapePath = $landPath;
                }
            }

            if (! $isMultiCard) {
                $sqPath = trim((string) ($data['sq_path'] ?? ''));
                if ($sqPath !== '' && $disk->exists($sqPath)) {
                    if (str_contains($sqPath, 'articles/tmp/')) {
                        $newSqPath = $permDir . '/' . basename($sqPath);
                        $disk->copy($sqPath, $newSqPath); // Use copy so content replacement can still find it in tmp
                        $coverImageSquarePath = $newSqPath;
                    } else {
                        $coverImageSquarePath = $sqPath;
                    }
                }
            }

            // Sync main cover_image_path: Use square as priority for standard, landscape for multi-card
            $coverImagePath = $coverImageSquarePath ?: $coverImageLandscapePath;

            if ($isMultiCard) {
                $storedCardSections = $prepareCardSectionsForStorage($data['card_sections'] ?? null, $permDir);
                $content = Article::buildFallbackContentFromCardSections($storedCardSections, $data['excerpt'] ?? null);
            } else {
                $content = $moveTmpImagesToPermanent($content, $slug, $imageDate->year);
            }

            $articleData = [
                'title' => trim($data['title']),
                'slug' => $slug,
                'excerpt' => trim((string) ($data['excerpt'] ?? '')) ?: null,
                'content' => $content,
                'meta_description' => trim((string) ($data['meta_description'] ?? '')) ?: null,
                'is_published' => $isPublished,
                'is_auto_post' => $request->has('is_auto_post') ? $request->boolean('is_auto_post') : true,
                'published_at' => $publishedAt,
                'cover_image_path' => $coverImagePath,
                'author_user_id' => is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null,
            ];

            if ($articleColumnExists('is_auto_line_broadcast')) {
                $articleData['is_auto_line_broadcast'] = $request->boolean('is_auto_line_broadcast');
            }

            if ($articleColumnExists('is_auto_ig_post')) {
                $articleData['is_auto_ig_post'] = $request->boolean('is_auto_ig_post');
            }

            if ($articleColumnExists('fb_post_message')) {
                $articleData['fb_post_message'] = trim((string) ($data['fb_post_message'] ?? '')) ?: null;
            }

            if ($articleColumnExists('fb_post_type')) {
                $articleData['fb_post_type'] = Article::normalizeFbPostType($data['fb_post_type'] ?? null);
            }

            if ($articleColumnExists('line_broadcast_message')) {
                $articleData['line_broadcast_message'] = trim((string) ($data['line_broadcast_message'] ?? '')) ?: null;
            }

            if ($articleColumnExists('line_broadcast_bubbles')) {
                $articleData['line_broadcast_bubbles'] = $prepareLineBroadcastBubblesForStorage(
                    $data['line_broadcast_bubbles'] ?? null,
                    $permDir
                );
            }

            if ($articleColumnExists('ig_post_message')) {
                $articleData['ig_post_message'] = trim((string) ($data['ig_post_message'] ?? '')) ?: null;
            }

            if ($articleColumnExists('layout_type')) {
                $articleData['layout_type'] = $layoutType;
            }

            if ($articleColumnExists('card_sections')) {
                $articleData['card_sections'] = $isMultiCard ? $storedCardSections : null;
            }

            if ($articleColumnExists('image_guidelines')) {
                $articleData['image_guidelines'] = $imageGuidelines ?: null;
            }

            if ($articleColumnExists('keywords')) {
                $articleData['keywords'] = trim((string) ($data['keywords'] ?? '')) ?: null;
            }

            if ($articleColumnExists('lsi_keywords')) {
                $articleData['lsi_keywords'] = trim((string) ($data['lsi_keywords'] ?? '')) ?: null;
            }

            if ($articleColumnExists('recommended_numbers_heading')) {
                $heading = trim((string) ($data['recommended_numbers_heading'] ?? ''));
                $articleData['recommended_numbers_heading'] = $heading !== '' ? $heading : null;
            }
            if ($articleColumnExists('recommended_number_groups')) {
                $articleData['recommended_number_groups'] = $isMultiCard
                    ? null
                    : Article::normalizeRecommendedNumberGroups($data['recommended_number_groups'] ?? null);
            }

            if ($articleColumnExists('cover_image_landscape_path')) {
                $articleData['cover_image_landscape_path'] = $coverImageLandscapePath;
            }

            if ($articleColumnExists('cover_image_square_path')) {
                $articleData['cover_image_square_path'] = $coverImageSquarePath;
            }

            $article = Article::query()->create($articleData);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['save_error' => 'ไม่สามารถบันทึกบทความหรืออัปโหลดรูปภาพได้: ' . $e->getMessage()]);
        }

        return redirect()
            ->route('admin.articles')
            ->with('status_message', 'สร้างบทความเรียบร้อย');
    })->name('articles.store');

    Route::get('/articles/analytics/shares', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;

        $articles = Article::with([
            'shares' => fn($q) => $q->selectRaw('article_id, platform, COUNT(*) as count')
                ->groupBy('article_id', 'platform')
        ])->get();

        return view('admin.articles-shares', compact('articles'));
    })->name('articles.shares');

    Route::get('/articles/{article}/edit', function (Article $article) use ($ensureAdmin, $resolvePlannedArticlePublishedAt) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $comments = ArticleComment::query()
            ->where('article_id', $article->id)
            ->latest('id')
            ->get();

        $plannedPublishedAt = $article->published_at
            ? null
            : $resolvePlannedArticlePublishedAt($article->slug, $article->title);

        $pendingRevisions = Schema::hasTable('article_revisions')
            ? $article->pendingRevisions()->get()
            : collect();
        $revisionHistory = Schema::hasTable('article_revisions')
            ? $article->revisions()->get()
            : collect();

        return view('admin.article-edit', compact('article', 'comments', 'plannedPublishedAt', 'pendingRevisions', 'revisionHistory'));
    })->name('articles.edit');

    Route::post('/articles/{article}/toggle-publish', function (Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if ($article->is_published) {
            $article->update(['is_published' => false]);

            return back()->with('status_message', 'ซ่อนบทความเรียบร้อย');
        }

        $article->update([
            'is_published' => true,
            'published_at' => $article->published_at ?: now(),
            'notified_at' => null,
        ]);

        return back()->with('status_message', 'เผยแพร่บทความเรียบร้อย');
    })->name('articles.toggle-publish');

    Route::post('/content-media/{article}', function (Request $request, Article $article) use ($ensureAdmin, $buildArticleSlug, $resolvePlannedArticlePublishedAt, $resolveArticleImageMeta, $sanitizeArticleContent, $articleColumnExists, $ensurePublicStorageLink, $decodeBase64Image, $moveTmpImagesToPermanent, $prepareCardSectionsForStorage, $prepareLineBroadcastBubblesForStorage) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        // Strictly forbid switching article layout_type after creation (standard <-> multi_card).
        if ($request->filled('layout_type')) {
            $requestedLayout = strtolower(trim((string) $request->input('layout_type')));
            if ($requestedLayout !== $article->getResolvedLayoutType()) {
                throw ValidationException::withMessages([
                    'layout_type' => 'ไม่สามารถเปลี่ยนรูปแบบบทความระหว่างแบบ 1 รูป กับแบบหลายรูปได้หลังจากสร้างแล้ว',
                ]);
            }
        }

        $isMultiCard = $article->isMultiCard();

        $rules = [
            'title' => [
                'required',
                'string',
                'max:190',
            ],
            'slug' => [
                'nullable',
                'string',
                'max:190',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('articles', 'slug')->ignore($article->id),
            ],
            'excerpt' => ['nullable', 'string'],
            'fb_post_message' => ['nullable', 'string', 'max:5000'],
            'fb_post_type' => ['nullable', 'string', Rule::in(Article::fbPostTypes())],
            'line_broadcast_message' => ['nullable', 'string', 'max:' . Article::LINE_BROADCAST_MAX_LENGTH],
            'line_broadcast_bubbles' => ['nullable', 'array', 'max:' . Article::LINE_BROADCAST_MAX_BUBBLES],
            'line_broadcast_bubbles.*.type' => ['nullable', 'string', Rule::in(['text', 'image'])],
            'line_broadcast_bubbles.*.text' => ['nullable', 'string', 'max:' . Article::LINE_BROADCAST_MAX_LENGTH],
            'line_broadcast_bubbles.*.source' => ['nullable', 'string', Rule::in(['auto_cover', 'cover_square', 'cover_landscape', 'custom'])],
            'line_broadcast_bubbles.*.image_path' => ['nullable', 'string', 'max:500'],
            'ig_post_message' => ['nullable', 'string', 'max:' . Article::IG_CAPTION_MAX_LENGTH],
            'content' => [$isMultiCard ? 'nullable' : 'required', 'string'],
            'meta_description' => ['nullable', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string'],
            'lsi_keywords' => ['nullable', 'string'],
            'recommended_numbers_heading' => ['nullable', 'string', 'max:255'],
            'recommended_number_groups' => ['nullable', 'array'],
            'recommended_number_groups.*.title' => ['nullable', 'string', 'max:120'],
            'recommended_number_groups.*.numbers' => ['nullable'],
            'recommended_number_groups.*.excluded_numbers' => ['nullable'],
            'published_at' => ['nullable'],
            'land_path' => ['nullable', 'string', 'max:500'],
            'sq_path' => ['nullable', 'string', 'max:500'],
            'image_guidelines' => ['nullable', 'array'],
            'image_guidelines.landscape_prompt' => ['nullable', 'string'],
            'image_guidelines.square_prompt' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
            'is_auto_post' => ['nullable', 'boolean'],
            'is_auto_line_broadcast' => ['nullable', 'boolean'],
        ];

        if ($isMultiCard) {
            $rules['card_sections'] = ['required', 'array', 'min:1'];
            $rules['card_sections.*.id'] = ['nullable', 'string', 'max:80'];
            $rules['card_sections.*.pair_badge'] = ['nullable', 'string', 'max:80'];
            $rules['card_sections.*.title'] = ['nullable', 'string', 'max:190'];
            $rules['card_sections.*.tagline'] = ['nullable', 'string', 'max:255'];
            $rules['card_sections.*.summary'] = ['nullable', 'string', 'max:4000'];
            $rules['card_sections.*.highlights'] = ['nullable'];
            $rules['card_sections.*.highlights_text'] = ['nullable', 'string', 'max:4000'];
            $rules['card_sections.*.suitable_for'] = ['nullable', 'string', 'max:500'];
            $rules['card_sections.*.image_path'] = ['nullable', 'string', 'max:500'];
            $rules['card_sections.*.numbers'] = ['nullable'];
            $rules['card_sections.*.excluded_numbers'] = ['nullable'];
        }

        $data = $request->validate($rules);

        $previewNormalizedCards = $isMultiCard ? Article::normalizeCardSections($data['card_sections'] ?? null) : null;
        if ($isMultiCard && ($previewNormalizedCards === null || $previewNormalizedCards === [])) {
            throw ValidationException::withMessages([
                'card_sections' => 'กรุณากรอกข้อมูลการ์ดอย่างน้อย 1 การ์ดสำหรับบทความหลายรูป',
            ]);
        }

        $slugInput = trim((string) ($data['slug'] ?? ''));
        $slug = $slugInput !== '' ? Article::stripYearFromSlug($slugInput) : $buildArticleSlug($data['title'], $article->id);
        if ($slug === '') {
            $slug = $buildArticleSlug($data['title'], $article->id);
        }

        $isCurrentlyPublished = (bool) $article->is_published;
        $isPublished = $request->boolean('is_published');
        
        // 1. Get from Form, 2. Fallback to DB
        $publishedAt = $data['published_at'] ?? null;
        if ($publishedAt) {
            if (is_numeric($publishedAt)) {
                $publishedAt = \Illuminate\Support\Carbon::createFromTimestamp($publishedAt)->timezone(config('app.timezone'));
            } else {
                $publishedAt = \Illuminate\Support\Carbon::parse($publishedAt, 'Asia/Bangkok')->setTimezone(config('app.timezone'));
            }
        } else {
            $publishedAt = $article->published_at;
        }

        // If it's still null (new article being published), check planned or use now
        if ($publishedAt === null) {
            $publishedAt = $resolvePlannedArticlePublishedAt($slug, $data['title']);
            if ($isPublished && $publishedAt === null) {
                $publishedAt = now();
            }
        }

        $imageDate = $publishedAt
            ? $publishedAt->copy()->setTimezone('Asia/Bangkok')
            : ($article->published_at?->copy()->setTimezone('Asia/Bangkok') ?? $article->created_at?->copy()->setTimezone('Asia/Bangkok') ?? Carbon::now('Asia/Bangkok'));
        $imageMeta = $resolveArticleImageMeta($slug, $imageDate);

        $coverImagePath = $article->cover_image_path;
        $coverImageLandscapePath = $article->cover_image_landscape_path;
        $coverImageSquarePath = $article->cover_image_square_path;
        $imageGuidelines = array_filter([
            'landscape_prompt' => trim((string) ($data['image_guidelines']['landscape_prompt'] ?? '')) ?: null,
            'square_prompt' => $isMultiCard ? null : (trim((string) ($data['image_guidelines']['square_prompt'] ?? '')) ?: null),
        ]);

        $content = $isMultiCard ? '' : $sanitizeArticleContent(trim((string) ($data['content'] ?? '')));
        $storedCardSections = null;

        try {
            $docRoot = public_path();
            $storageDir = rtrim($docRoot, '/') . '/storage/';

            // Use pre-uploaded path from /p/img endpoint (already saved to storage).
            // Move cover images from tmp to permanent directory
            $disk = Storage::disk('public');
            $permDir = $imageMeta['directory'];
            if (!$disk->exists($permDir)) {
                $disk->makeDirectory($permDir);
            }

            $landPath = trim((string) ($data['land_path'] ?? ''));
            if ($landPath !== '' && $disk->exists($landPath)) {
                if (str_contains($landPath, 'articles/tmp/')) {
                    // Remove old physical file if exists
                    if ($coverImageLandscapePath && $disk->exists($coverImageLandscapePath) && $coverImageLandscapePath !== $landPath) {
                        $disk->delete($coverImageLandscapePath);
                    }
                    $newLandPath = $permDir . '/' . basename($landPath);
                    $disk->copy($landPath, $newLandPath); // Use copy so content replacement can still find it in tmp
                    $coverImageLandscapePath = $newLandPath;
                } else {
                    $coverImageLandscapePath = $landPath;
                }
            }

            if (! $isMultiCard) {
                $sqPath = trim((string) ($data['sq_path'] ?? ''));
                if ($sqPath !== '' && $disk->exists($sqPath)) {
                    if (str_contains($sqPath, 'articles/tmp/')) {
                        // Remove old physical file if exists
                        if ($coverImageSquarePath && $disk->exists($coverImageSquarePath) && $coverImageSquarePath !== $sqPath) {
                            $disk->delete($coverImageSquarePath);
                        }
                        $newSqPath = $permDir . '/' . basename($sqPath);
                        $disk->copy($sqPath, $newSqPath); // Use copy so content replacement can still find it in tmp
                        $coverImageSquarePath = $newSqPath;
                    } else {
                        $coverImageSquarePath = $sqPath;
                    }
                }
            }

            // Sync main cover_image_path: Use square as priority, then landscape
            $coverImagePath = $coverImageSquarePath ?: $coverImageLandscapePath;

            if ($isMultiCard) {
                $storedCardSections = $prepareCardSectionsForStorage(
                    $data['card_sections'] ?? null,
                    $permDir,
                    $article->getCardImagePaths(),
                    array_filter([$coverImagePath, $coverImageLandscapePath, $coverImageSquarePath])
                );
                $content = Article::buildFallbackContentFromCardSections($storedCardSections, $data['excerpt'] ?? null);
            } else {
                $content = $moveTmpImagesToPermanent($content, $slug, $imageDate->year);
            }

            // Only reset notified_at when:
            // 1. Article transitions from unpublished → published (new publish)
            // 2. The published_at date changes (re-scheduled)
            // 3. Article transitions from published → unpublished (so scheduler can re-run when re-published)
            $shouldResetNotification = false;
            if ($isPublished && !$isCurrentlyPublished) {
                // Transition from draft → published
                $shouldResetNotification = true;
            } elseif ($isPublished && $publishedAt && $article->published_at
                && !$publishedAt->eq($article->published_at)) {
                // Published date was changed (re-scheduled)
                $shouldResetNotification = true;
            } elseif (!$isPublished && $isCurrentlyPublished) {
                // Transition from published → draft (reset so scheduler can re-run if re-published)
                $shouldResetNotification = true;
            }

            $articleData = [
                'title' => trim($data['title']),
                'slug' => $slug,
                'excerpt' => trim((string) ($data['excerpt'] ?? '')) ?: null,
                'content' => $content,
                'meta_description' => trim((string) ($data['meta_description'] ?? '')) ?: null,
                'is_published' => $isPublished,
                'is_auto_post' => $request->boolean('is_auto_post'),
                'is_pinned' => $request->boolean('is_pinned'),
                'published_at' => $publishedAt,
                'cover_image_path' => $coverImagePath,
            ];

            if ($articleColumnExists('is_auto_line_broadcast')) {
                $articleData['is_auto_line_broadcast'] = $request->boolean('is_auto_line_broadcast');
            }

            if ($articleColumnExists('is_auto_ig_post')) {
                $articleData['is_auto_ig_post'] = $request->boolean('is_auto_ig_post');
            }

            if ($articleColumnExists('fb_post_message')) {
                $articleData['fb_post_message'] = trim((string) ($data['fb_post_message'] ?? '')) ?: null;
            }

            if ($articleColumnExists('fb_post_type')) {
                $articleData['fb_post_type'] = Article::normalizeFbPostType($data['fb_post_type'] ?? null);
            }

            if ($articleColumnExists('line_broadcast_message')) {
                $articleData['line_broadcast_message'] = trim((string) ($data['line_broadcast_message'] ?? '')) ?: null;
            }

            if ($articleColumnExists('line_broadcast_bubbles')) {
                $articleData['line_broadcast_bubbles'] = $prepareLineBroadcastBubblesForStorage(
                    $data['line_broadcast_bubbles'] ?? null,
                    $permDir
                );
            }

            if ($articleColumnExists('ig_post_message')) {
                $articleData['ig_post_message'] = trim((string) ($data['ig_post_message'] ?? '')) ?: null;
            }

            if ($isMultiCard && $articleColumnExists('card_sections')) {
                $articleData['card_sections'] = $storedCardSections;
            }

            if ($articleColumnExists('image_guidelines')) {
                $articleData['image_guidelines'] = $imageGuidelines ?: null;
            }

            if ($shouldResetNotification) {
                $articleData['notified_at'] = null;
                if ($articleColumnExists('ig_posted_at')) {
                    $articleData['ig_posted_at'] = null;
                }
            }

            if ($articleColumnExists('keywords')) {
                $articleData['keywords'] = trim((string) ($data['keywords'] ?? '')) ?: null;
            }

            if ($articleColumnExists('lsi_keywords')) {
                $articleData['lsi_keywords'] = trim((string) ($data['lsi_keywords'] ?? '')) ?: null;
            }

            if ($articleColumnExists('recommended_numbers_heading')) {
                $heading = trim((string) ($data['recommended_numbers_heading'] ?? ''));
                $articleData['recommended_numbers_heading'] = $heading !== '' ? $heading : null;
            }
            if (! $isMultiCard && $articleColumnExists('recommended_number_groups')) {
                $articleData['recommended_number_groups'] = Article::normalizeRecommendedNumberGroups($data['recommended_number_groups'] ?? null);
            }

            if ($articleColumnExists('cover_image_landscape_path')) {
                $articleData['cover_image_landscape_path'] = $coverImageLandscapePath;
            }

            if ($articleColumnExists('cover_image_square_path')) {
                $articleData['cover_image_square_path'] = $coverImageSquarePath;
            }

            $article->update($articleData);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['save_error' => 'ไม่สามารถอัปเดตบทความหรืออัปโหลดรูปภาพได้: ' . $e->getMessage()]);
        }

        return redirect()
            ->route('admin.articles')
            ->with('status_message', 'อัปเดตบทความเรียบร้อย');
    })->name('articles.update');

    Route::get('/articles/{article}/preview', function (Article $article) use ($ensureAdmin, $resolveLotteryResultForArticle) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $article->load([
            'approvedComments' => fn ($query) => $query->latest('id'),
        ]);

        $lotteryResult = $resolveLotteryResultForArticle($article);

        return view('articles.show', compact('article', 'lotteryResult'));
    })->name('articles.preview');

    Route::delete('/articles/{article}', function (Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if (!in_array(session('admin_user_role'), [User::ROLE_MANAGER, User::ROLE_ADMIN])) {
            abort(403);
        }

        // 1. ลบรูปหน้าปกทั้งหมด
        $coverPaths = array_values(array_unique(array_filter([
            $article->cover_image_path,
            $article->cover_image_landscape_path,
            $article->cover_image_square_path,
        ])));

        foreach ($coverPaths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        // 2. สแกนหาและลบรูปภาพในเนื้อหา (Content Images)
        $content = (string) $article->content;
        preg_match_all('/<img[^>]+src="([^">]+)"/i', $content, $matches);
        $imageUrls = $matches[1] ?? [];

        foreach ($imageUrls as $url) {
            $storagePath = preg_replace('/^.*\/storage\//i', '', $url);
            if ($storagePath !== $url) {
                if (Storage::disk('public')->exists($storagePath)) {
                    Storage::disk('public')->delete($storagePath);
                }
            }
        }

        // 2b. ลบรูปภาพทั้งหมดของการ์ดในบทความแบบหลายรูป (multi_card)
        foreach ($article->getCardImagePaths() as $cardImagePath) {
            if (Storage::disk('public')->exists($cardImagePath)) {
                Storage::disk('public')->delete($cardImagePath);
            }
        }

        // 3. ลบคอมเมนต์ที่เกี่ยวข้อง
        $article->comments()->delete();

        // 4. ลบบทความ
        $article->delete();

        return redirect()
            ->route('admin.articles')
            ->with('status_message', 'ลบบทความและไฟล์ที่เกี่ยวข้องเรียบร้อยแล้ว');
    })->name('articles.delete');

    Route::post('/articles/{article}/cover/remove', function (Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $paths = array_values(array_unique(array_filter([
            $article->cover_image_path,
            $article->cover_image_landscape_path,
            $article->cover_image_square_path,
        ])));

        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }

        $article->update([
            'cover_image_path' => null,
            'cover_image_landscape_path' => null,
            'cover_image_square_path' => null,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status_message', 'ลบรูปปกเรียบร้อย');
    })->name('articles.cover.remove');

    Route::post('/articles/{article}/archive', function (Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $article->update([
            'is_published' => false,
            'published_at' => null,
        ]);

        ArticleComment::query()
            ->where('article_id', $article->id)
            ->whereIn('status', [ArticleComment::STATUS_PENDING, ArticleComment::STATUS_APPROVED])
            ->update([
                'status' => ArticleComment::STATUS_REJECTED,
                'approved_at' => null,
                'approved_by_user_id' => null,
            ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status_message', 'Archive บทความและคอมเมนต์เรียบร้อย');
    })->name('articles.archive');

    Route::post('/articles/{article}/comments/{comment}/archive', function (Article $article, ArticleComment $comment) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if ($comment->article_id !== $article->id) {
            abort(404);
        }

        $comment->update([
            'status' => ArticleComment::STATUS_REJECTED,
            'approved_at' => null,
            'approved_by_user_id' => null,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status_message', 'Archive คอมเมนต์เรียบร้อย');
    })->name('articles.comments.archive');

    Route::post('/articles/{article}/comments/{comment}/unarchive', function (Article $article, ArticleComment $comment) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if ($comment->article_id !== $article->id) {
            abort(404);
        }

        $comment->update([
            'status' => ArticleComment::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by_user_id' => is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status_message', 'Unarchive คอมเมนต์เรียบร้อย');
    })->name('articles.comments.unarchive');

    // Scheduled Content Revisions (URL-preserving updates)
    Route::get('/articles/{article}/revisions/create', function (Article $article) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        return view('admin.article-revision-form', [
            'article' => $article,
            'revision' => null,
        ]);
    })->name('articles.revisions.create');

    Route::post('/articles/{article}/revisions', function (Request $request, Article $article) use ($ensureAdmin, $resolveArticleImageMeta, $sanitizeArticleContent, $prepareCardSectionsForStorage) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $layoutType = Article::normalizeLayoutType((string) $request->input('layout_type', Article::LAYOUT_STANDARD));
        $isMultiCard = $layoutType === Article::LAYOUT_MULTI_CARD;

        $rules = [
            'scheduled_at' => ['required', 'date'],
            'change_note' => ['nullable', 'string', 'max:255'],
            'is_auto_post' => ['nullable', 'boolean'],
            'layout_type' => ['required', Rule::in(Article::layoutTypes())],
            'title' => ['required', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string'],
            'content' => [$isMultiCard ? 'nullable' : 'required', 'string'],
            'content_multi' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string'],
            'lsi_keywords' => ['nullable', 'string'],
            'recommended_numbers_heading' => ['nullable', 'string', 'max:255'],
            'recommended_number_groups' => ['nullable', 'array'],
            'land_path' => ['nullable', 'string', 'max:500'],
            'sq_path' => ['nullable', 'string', 'max:500'],
        ];

        if ($isMultiCard) {
            $rules['card_sections'] = ['required', 'array', 'min:1'];
        }

        $data = $request->validate($rules);

        $scheduledAt = Carbon::parse($data['scheduled_at'], 'Asia/Bangkok')->setTimezone(config('app.timezone'));
        $imageDate = $scheduledAt->copy()->setTimezone('Asia/Bangkok');
        $imageMeta = $resolveArticleImageMeta($article->slug, $imageDate);

        $cardSections = null;
        if ($isMultiCard) {
            $cardSections = $prepareCardSectionsForStorage($data['card_sections'] ?? null, $imageMeta['directory']);
            if ($cardSections === null || $cardSections === []) {
                throw ValidationException::withMessages([
                    'card_sections' => 'กรุณากรอกข้อมูลการ์ดอย่างน้อย 1 การ์ดสำหรับบทความหลายรูป',
                ]);
            }
        }

        $moveCoverIfTmp = static function (?string $path, string $suffix) use ($imageMeta): ?string {
            $path = trim((string) $path);
            if ($path === '') {
                return null;
            }
            if (Str::startsWith($path, 'articles/tmp/') && Storage::disk('public')->exists($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
                $dest = rtrim($imageMeta['directory'], '/') . '/' . $imageMeta['filename'] . $suffix . '_' . time() . '.' . $ext;
                Storage::disk('public')->makeDirectory(dirname($dest));
                Storage::disk('public')->move($path, $dest);
                return $dest;
            }
            return $path;
        };

        $landPath = $moveCoverIfTmp($data['land_path'] ?? null, '_cover');
        $sqPath = $moveCoverIfTmp($data['sq_path'] ?? null, '');
        $coverPath = $isMultiCard ? ($landPath ?: $sqPath) : ($sqPath ?: $landPath);

        $rawContent = $isMultiCard ? (string) ($data['content_multi'] ?? '') : (string) ($data['content'] ?? '');
        $sanitizedContent = $rawContent !== '' ? $sanitizeArticleContent($rawContent) : '';

        $revision = ArticleRevision::query()->create([
            'article_id' => $article->id,
            'status' => ArticleRevision::STATUS_PENDING,
            'scheduled_at' => $scheduledAt,
            'is_auto_post' => $request->boolean('is_auto_post'),
            'change_note' => $data['change_note'] ?? null,
            'layout_type' => $layoutType,
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $sanitizedContent,
            'card_sections' => $cardSections,
            'cover_image_path' => $coverPath,
            'cover_image_landscape_path' => $landPath,
            'cover_image_square_path' => $sqPath,
            'meta_description' => $data['meta_description'] ?? null,
            'keywords' => $data['keywords'] ?? null,
            'lsi_keywords' => $data['lsi_keywords'] ?? null,
            'recommended_numbers_heading' => $data['recommended_numbers_heading'] ?? null,
            'recommended_number_groups' => $isMultiCard
                ? null
                : Article::normalizeRecommendedNumberGroups($data['recommended_number_groups'] ?? null),
            'created_by_user_id' => is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status_message', 'บันทึกคิวอัปเดตบทความลง URL เดิมเรียบร้อย (กำหนดอัปเดต ' . $revision->scheduled_at->copy()->timezone('Asia/Bangkok')->format('d/m/Y H:i') . ')');
    })->name('articles.revisions.store');

    Route::get('/article-revisions/{revision}/edit', function (ArticleRevision $revision) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (! $revision->isPending()) {
            return redirect()
                ->route('admin.articles.edit', $revision->article_id)
                ->withErrors(['revision' => 'สามารถแก้ไขได้เฉพาะคิวอัปเดตที่ยังไม่ถูกนำไปใช้งานเท่านั้น']);
        }

        $revision->load('article');

        return view('admin.article-revision-form', [
            'article' => $revision->article,
            'revision' => $revision,
        ]);
    })->name('article-revisions.edit');

    Route::post('/article-revisions/{revision}', function (Request $request, ArticleRevision $revision) use ($ensureAdmin, $resolveArticleImageMeta, $sanitizeArticleContent, $prepareCardSectionsForStorage) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (! $revision->isPending()) {
            return redirect()
                ->route('admin.articles.edit', $revision->article_id)
                ->withErrors(['revision' => 'ไม่สามารถแก้ไขคิวอัปเดตที่ดำเนินการไปแล้วได้']);
        }

        $revision->load('article');
        $article = $revision->article;

        $layoutType = Article::normalizeLayoutType((string) $request->input('layout_type', $revision->layout_type));
        $isMultiCard = $layoutType === Article::LAYOUT_MULTI_CARD;

        $rules = [
            'scheduled_at' => ['required', 'date'],
            'change_note' => ['nullable', 'string', 'max:255'],
            'is_auto_post' => ['nullable', 'boolean'],
            'layout_type' => ['required', Rule::in(Article::layoutTypes())],
            'title' => ['required', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string'],
            'content' => [$isMultiCard ? 'nullable' : 'required', 'string'],
            'content_multi' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string'],
            'lsi_keywords' => ['nullable', 'string'],
            'recommended_numbers_heading' => ['nullable', 'string', 'max:255'],
            'recommended_number_groups' => ['nullable', 'array'],
            'land_path' => ['nullable', 'string', 'max:500'],
            'sq_path' => ['nullable', 'string', 'max:500'],
        ];

        if ($isMultiCard) {
            $rules['card_sections'] = ['required', 'array', 'min:1'];
        }

        $data = $request->validate($rules);

        $scheduledAt = Carbon::parse($data['scheduled_at'], 'Asia/Bangkok')->setTimezone(config('app.timezone'));
        $imageDate = $scheduledAt->copy()->setTimezone('Asia/Bangkok');
        $imageMeta = $resolveArticleImageMeta($article->slug, $imageDate);

        $cardSections = null;
        if ($isMultiCard) {
            $cardSections = $prepareCardSectionsForStorage($data['card_sections'] ?? null, $imageMeta['directory']);
            if ($cardSections === null || $cardSections === []) {
                throw ValidationException::withMessages([
                    'card_sections' => 'กรุณากรอกข้อมูลการ์ดอย่างน้อย 1 การ์ดสำหรับบทความหลายรูป',
                ]);
            }
        }

        $moveCoverIfTmp = static function (?string $path, string $suffix) use ($imageMeta): ?string {
            $path = trim((string) $path);
            if ($path === '') {
                return null;
            }
            if (Str::startsWith($path, 'articles/tmp/') && Storage::disk('public')->exists($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
                $dest = rtrim($imageMeta['directory'], '/') . '/' . $imageMeta['filename'] . $suffix . '_' . time() . '.' . $ext;
                Storage::disk('public')->makeDirectory(dirname($dest));
                Storage::disk('public')->move($path, $dest);
                return $dest;
            }
            return $path;
        };

        $landPath = $moveCoverIfTmp($data['land_path'] ?? null, '_cover');
        $sqPath = $moveCoverIfTmp($data['sq_path'] ?? null, '');
        $coverPath = $isMultiCard ? ($landPath ?: $sqPath) : ($sqPath ?: $landPath);

        $rawContent = $isMultiCard ? (string) ($data['content_multi'] ?? '') : (string) ($data['content'] ?? '');
        $sanitizedContent = $rawContent !== '' ? $sanitizeArticleContent($rawContent) : '';

        $revision->update([
            'scheduled_at' => $scheduledAt,
            'is_auto_post' => $request->boolean('is_auto_post'),
            'change_note' => $data['change_note'] ?? null,
            'layout_type' => $layoutType,
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $sanitizedContent,
            'card_sections' => $cardSections,
            'cover_image_path' => $coverPath,
            'cover_image_landscape_path' => $landPath,
            'cover_image_square_path' => $sqPath,
            'meta_description' => $data['meta_description'] ?? null,
            'keywords' => $data['keywords'] ?? null,
            'lsi_keywords' => $data['lsi_keywords'] ?? null,
            'recommended_numbers_heading' => $data['recommended_numbers_heading'] ?? null,
            'recommended_number_groups' => $isMultiCard
                ? null
                : Article::normalizeRecommendedNumberGroups($data['recommended_number_groups'] ?? null),
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status_message', 'อัปเดตคิวฉบับปรับปรุงเรียบร้อย');
    })->name('article-revisions.update');

    Route::get('/article-revisions/{revision}/preview', function (ArticleRevision $revision) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $revision->load('article');
        $previewArticle = $revision->toPreviewArticle();

        return view('articles.show', [
            'article' => $previewArticle,
            'lotteryResult' => null,
            'previewRevision' => $revision,
        ]);
    })->name('article-revisions.preview');

    Route::post('/article-revisions/{revision}/apply-now', function (ArticleRevision $revision) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $updated = $revision->applyToArticle();
        if (! $updated) {
            return back()->withErrors(['revision' => 'ไม่สามารถอัปเดตฉบับนี้ได้ (อาจถูกดำเนินการไปแล้ว)']);
        }

        return redirect()
            ->route('admin.articles.edit', $updated)
            ->with('status_message', 'อัปเดตเนื้อหาใหม่ลง URL เดิม (/articles/' . $updated->slug . ') เรียบร้อยแล้ว');
    })->name('article-revisions.apply-now');

    Route::post('/article-revisions/{revision}/rollback', function (ArticleRevision $revision) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $restored = $revision->rollbackArticle();
        if (! $restored) {
            return back()->withErrors(['revision' => 'ไม่พบข้อมูลสำรองสำหรับย้อนกลับฉบับนี้']);
        }

        return redirect()
            ->route('admin.articles.edit', $restored)
            ->with('status_message', 'ย้อนกลับเนื้อหาบทความไปยังฉบับก่อนอัปเดตเรียบร้อยแล้ว');
    })->name('article-revisions.rollback');

    Route::delete('/article-revisions/{revision}', function (ArticleRevision $revision) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $articleId = $revision->article_id;
        $revision->delete();

        return back()->with('status_message', 'ลบคิวอัปเดตบทความเรียบร้อยแล้ว');
    })->name('article-revisions.destroy');


    Route::get('/comments', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $comments = ArticleComment::query()
            ->with(['article', 'approver'])
            ->latest('id')
            ->paginate(40);

        return view('admin.comments', compact('comments'));
    })->name('comments');

    Route::get('/contact-messages', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $messages = ContactMessage::query()
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(40);

        return view('admin.contact-messages', compact('messages'));
    })->name('contact-messages');

    Route::get('/customer-submissions', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (session('admin_user_role') !== User::ROLE_MANAGER) {
            abort(403);
        }

        $formTypeLabels = CustomerSubmission::formTypeLabels();
        $selectedFormType = trim((string) $request->query('form_type', ''));
        $selectedConsent = trim((string) $request->query('consent', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $search = trim((string) $request->query('q', ''));
        $searchDigits = preg_replace('/\D+/', '', $search) ?? '';
        $searchTerm = mb_strtolower($search);

        if (! array_key_exists($selectedFormType, $formTypeLabels)) {
            $selectedFormType = '';
        }

        if (! in_array($selectedConsent, ['dev_yes', 'dev_no', 'marketing_yes', 'marketing_no'], true)) {
            $selectedConsent = '';
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $dateFrom = '';
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $dateTo = '';
        }

        $submissionQuery = CustomerSubmission::query()
            ->when($selectedFormType !== '', fn ($query) => $query->where('form_type', $selectedFormType))
            ->when($selectedConsent === 'dev_yes', fn ($query) => $query->where('consent_dev', true))
            ->when($selectedConsent === 'dev_no', fn ($query) => $query->where('consent_dev', false))
            ->when($selectedConsent === 'marketing_yes', fn ($query) => $query->where('consent_marketing', true))
            ->when($selectedConsent === 'marketing_no', fn ($query) => $query->where('consent_marketing', false))
            ->when($dateFrom !== '', fn ($query) => $query->where('submitted_at', '>=', Carbon::parse($dateFrom, 'Asia/Bangkok')->startOfDay()))
            ->when($dateTo !== '', fn ($query) => $query->where('submitted_at', '<=', Carbon::parse($dateTo, 'Asia/Bangkok')->endOfDay()))
            ->when($search !== '', function ($query) use ($search, $searchDigits, $searchTerm) {
                $query->where(function ($innerQuery) use ($search, $searchDigits, $searchTerm) {
                    $innerQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhereRaw('LOWER(email) like ?', ['%' . $searchTerm . '%']);

                    if ($searchDigits !== '') {
                        $innerQuery->orWhere('phone', 'like', '%' . $searchDigits . '%');
                    }
                });
            });

        $todayStart = now('Asia/Bangkok')->startOfDay();
        $stats = [
            'total' => CustomerSubmission::query()->count(),
            'today' => CustomerSubmission::query()->where('submitted_at', '>=', $todayStart)->count(),
            'filtered' => (clone $submissionQuery)->count(),
            'consent_dev_yes' => CustomerSubmission::query()->where('consent_dev', true)->count(),
            'consent_marketing_yes' => CustomerSubmission::query()->where('consent_marketing', true)->count(),
            'by_form_type' => CustomerSubmission::query()
                ->select('form_type', DB::raw('COUNT(*) as aggregate'))
                ->groupBy('form_type')
                ->pluck('aggregate', 'form_type')
                ->all(),
        ];

        $submissions = $submissionQuery
            ->orderByRaw('COALESCE(submitted_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.customer-submissions', compact(
            'submissions',
            'formTypeLabels',
            'selectedFormType',
            'selectedConsent',
            'dateFrom',
            'dateTo',
            'search',
            'stats'
        ));
    })->name('customer-submissions');

    Route::get('/estimate-leads', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $search = trim((string) $request->query('q', ''));
        $selectedGender = trim((string) $request->query('gender', ''));
        $selectedWorkType = trim((string) $request->query('work_type', ''));
        $selectedGoal = trim((string) $request->query('goal', ''));
        $searchDigits = preg_replace('/\D+/', '', $search) ?? '';
        $searchTerm = mb_strtolower($search);
        $genderLabels = EstimateLead::genderLabels();
        $workTypeLabels = EstimateLead::workTypeLabels();
        $goalLabels = EstimateLead::goalLabels();

        if (! array_key_exists($selectedGender, $genderLabels)) {
            $selectedGender = '';
        }

        if (! array_key_exists($selectedWorkType, $workTypeLabels)) {
            $selectedWorkType = '';
        }

        if (! array_key_exists($selectedGoal, $goalLabels)) {
            $selectedGoal = '';
        }

        $leadQuery = EstimateLead::query()
            ->when($search !== '', function ($query) use ($search, $searchDigits, $searchTerm) {
                $query->where(function ($innerQuery) use ($search, $searchDigits, $searchTerm) {
                    $innerQuery
                        ->where('first_name', 'like', '%' . $search . '%')
                        ->orWhere('last_name', 'like', '%' . $search . '%')
                        ->orWhereRaw('LOWER(email) like ?', ['%' . $searchTerm . '%']);

                    if ($searchDigits !== '') {
                        $innerQuery
                            ->orWhere('main_phone', 'like', '%' . $searchDigits . '%')
                            ->orWhere('current_phone', 'like', '%' . $searchDigits . '%');
                    }
                });
            })
            ->when($selectedGender !== '', fn ($query) => $query->where('gender', $selectedGender))
            ->when($selectedWorkType !== '', fn ($query) => $query->where('work_type', $selectedWorkType))
            ->when($selectedGoal !== '', fn ($query) => $query->where('goal', $selectedGoal));

        $timezone = 'Asia/Bangkok';
        $todayStart = now($timezone)->startOfDay();
        $lastSevenDaysStart = now($timezone)->subDays(6)->startOfDay();
        $monthStart = now($timezone)->startOfMonth();

        $stats = [
            'total' => EstimateLead::query()->count(),
            'today' => EstimateLead::query()->where('submitted_at', '>=', $todayStart)->count(),
            'last_7_days' => EstimateLead::query()->where('submitted_at', '>=', $lastSevenDaysStart)->count(),
            'this_month' => EstimateLead::query()->where('submitted_at', '>=', $monthStart)->count(),
            'filtered' => (clone $leadQuery)->count(),
        ];

        $leads = $leadQuery
            ->orderByRaw('COALESCE(submitted_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.estimate-leads', compact(
            'leads',
            'search',
            'selectedGender',
            'selectedWorkType',
            'selectedGoal',
            'genderLabels',
            'workTypeLabels',
            'goalLabels',
            'stats'
        ));
    })->name('estimate-leads');

    Route::get('/estimate-leads/{estimateLead}', function (EstimateLead $estimateLead) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if (Schema::hasTable('line_notification_logs')) {
            $estimateLead->load([
                'lineNotificationLogs' => fn ($query) => $query->latest()->limit(20),
            ]);
        } else {
            $estimateLead->setRelation('lineNotificationLogs', collect());
        }

        return view('admin.estimate-leads-show', compact('estimateLead'));
    })->name('estimate-leads.show');

    Route::delete('/estimate-leads/{estimateLead}', function (EstimateLead $estimateLead) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $estimateLead->delete();

        return back()->with('status_message', 'ลบข้อมูลเรียบร้อย');
    })->name('estimate-leads.delete');

    Route::delete('/contact-messages/{contactMessage}', function (ContactMessage $contactMessage) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $contactMessage->delete();

        return back()->with('status_message', 'ลบข้อความติดต่อเรียบร้อย');
    })->name('contact-messages.delete');

    Route::post('/comments/{comment}/approve', function (ArticleComment $comment) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $comment->update([
            'status' => ArticleComment::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by_user_id' => is_numeric(session('admin_user_id')) ? (int) session('admin_user_id') : null,
        ]);

        return back()->with('status_message', 'อนุมัติคอมเมนต์เรียบร้อย');
    })->name('comments.approve');

    Route::post('/comments/{comment}/reject', function (ArticleComment $comment) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $comment->update([
            'status' => ArticleComment::STATUS_REJECTED,
            'approved_at' => null,
            'approved_by_user_id' => null,
        ]);

        return back()->with('status_message', 'เปลี่ยนสถานะคอมเมนต์เป็นปฏิเสธแล้ว');
    })->name('comments.reject');

    Route::delete('/comments/{comment}', function (ArticleComment $comment) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $comment->delete();

        return back()->with('status_message', 'ลบคอมเมนต์เรียบร้อย');
    })->name('comments.delete');

    Route::get('/hold-numbers', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $numbers = PhoneNumber::query()
            ->with('package')
            ->where('status', PhoneNumber::STATUS_HOLD)
            ->orderByDesc('id')
            ->get();

        $holdOrderStatuses = [
            CustomerOrder::STATUS_PROCESSING,
            CustomerOrder::STATUS_SUBMITTED,
            CustomerOrder::STATUS_PENDING_REVIEW,
            CustomerOrder::STATUS_REVIEWING,
            CustomerOrder::STATUS_PAID,
        ];
        $numberIds = $numbers->pluck('id')->all();
        $phoneNumbers = $numbers->pluck('phone_number')
            ->map(fn ($phoneNumber) => preg_replace('/\D+/', '', (string) $phoneNumber) ?? '')
            ->filter()
            ->values()
            ->all();
        $holdOrders = CustomerOrder::query()
            ->whereIn('status', $holdOrderStatuses)
            ->where(function ($query) use ($numberIds, $phoneNumbers): void {
                $query->whereIn('phone_number_id', $numberIds);

                if ($phoneNumbers !== []) {
                    $query->orWhereIn('ordered_number', $phoneNumbers);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $holdLogs = PhoneNumberStatusLog::query()
            ->with('user')
            ->whereIn('phone_number_id', $numberIds)
            ->where('to_status', PhoneNumber::STATUS_HOLD)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $numbers->each(function (PhoneNumber $number) use ($holdOrders, $holdLogs): void {
            $digits = preg_replace('/\D+/', '', (string) $number->phone_number) ?? '';
            $order = $holdOrders->first(function (CustomerOrder $order) use ($number, $digits): bool {
                $orderedNumber = preg_replace('/\D+/', '', (string) $order->ordered_number) ?? '';

                return (int) $order->phone_number_id === (int) $number->id
                    || ($digits !== '' && $orderedNumber === $digits);
            });
            $holdLog = $holdLogs->first(
                fn (PhoneNumberStatusLog $log): bool => (int) $log->phone_number_id === (int) $number->id
            );

            $number->setRelation('holdOrder', $order);
            $number->setRelation('holdLog', $holdLog);
        });

        $numbers = $numbers
            ->sort(function (PhoneNumber $first, PhoneNumber $second): int {
                $firstReservedAt = $first->getRelation('holdOrder')?->created_at
                    ?: $first->getRelation('holdLog')?->created_at
                    ?: $first->updated_at
                    ?: $first->created_at;
                $secondReservedAt = $second->getRelation('holdOrder')?->created_at
                    ?: $second->getRelation('holdLog')?->created_at
                    ?: $second->updated_at
                    ?: $second->created_at;

                $firstTimestamp = $firstReservedAt?->getTimestamp() ?? 0;
                $secondTimestamp = $secondReservedAt?->getTimestamp() ?? 0;

                return $secondTimestamp <=> $firstTimestamp
                    ?: $second->id <=> $first->id;
            })
            ->values();

        return view('admin.hold-numbers', compact('numbers'));
    })->name('hold-numbers');

    Route::post('/hold-numbers/add', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        $rawPhoneNumber = trim((string) $request->input('phone_number', ''));
        $phoneNumberDigits = preg_replace('/[^0-9]/', '', $rawPhoneNumber);

        if (strlen($phoneNumberDigits) !== PhoneNumber::PHONE_NUMBER_LENGTH) {
            return back()
                ->withInput()
                ->with('error_message', 'กรุณากรอกเบอร์ให้ครบ 10 หลัก');
        }

        $phoneNumber = PhoneNumber::query()
            ->where('phone_number', $phoneNumberDigits)
            ->first();

        if (! $phoneNumber) {
            return back()
                ->withInput()
                ->with('error_message', 'ไม่พบเบอร์ในระบบ');
        }

        if ($phoneNumber->status !== PhoneNumber::STATUS_ACTIVE) {
            return back()
                ->withInput()
                ->with('error_message', 'ไม่สามารถ hold ได้: ต้องเป็นเบอร์สถานะ active เท่านั้น');
        }

        $adminUserId = session('admin_user_id');

        $phoneNumber->update([
            'status' => PhoneNumber::STATUS_HOLD,
        ]);

        PhoneNumberStatusLog::query()->create([
            'phone_number_id' => $phoneNumber->id,
            'user_id' => is_numeric($adminUserId) ? (int) $adminUserId : null,
            'action' => 'hold',
            'from_status' => PhoneNumber::STATUS_ACTIVE,
            'to_status' => PhoneNumber::STATUS_HOLD,
        ]);

        return redirect()
            ->route('admin.hold-numbers')
            ->with('status_message', 'เปลี่ยนสถานะเป็น hold เรียบร้อย');
    })->name('hold-numbers.add');

    Route::post('/hold-numbers/{phoneNumber}/activate', function (Request $request, PhoneNumber $phoneNumber) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) {
            return $redirect;
        }

        if ($request->input('confirmation') !== 'Confirm') {
            return back()->with('error_message', 'กรุณาพิมพ์ Confirm เพื่อยืนยันการเปิดใช้งาน');
        }

        $adminUserId = session('admin_user_id');
        $fromStatus = $phoneNumber->status;

        if ($fromStatus !== PhoneNumber::STATUS_ACTIVE) {
            $phoneNumber->update([
                'status' => PhoneNumber::STATUS_ACTIVE,
            ]);

            PhoneNumberStatusLog::query()->create([
                'phone_number_id' => $phoneNumber->id,
                'user_id' => is_numeric($adminUserId) ? (int) $adminUserId : null,
                'action' => 'activate',
                'from_status' => $fromStatus,
                'to_status' => PhoneNumber::STATUS_ACTIVE,
            ]);
        }

        return back()->with('status_message', 'เปลี่ยนสถานะเป็น active เรียบร้อย');
    })->name('hold-numbers.activate');

    Route::get('/users', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $users = User::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $roleOptions = array_values(array_diff(User::roleOptions(), [User::ROLE_MANAGER]));

        return view('admin.users', compact('users', 'roleOptions'));
    })->name('users');

    Route::post('/users', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::in(array_values(array_diff(User::roleOptions(), [User::ROLE_MANAGER])))],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::query()->create([
            'name' => trim($data['name']),
            'username' => trim($data['username']),
            'email' => trim($data['email']),
            'role' => $data['role'],
            'is_active' => true,
            'password' => $data['password'],
        ]);

        return redirect()
            ->route('admin.users')
            ->with('status_message', 'สร้างผู้ใช้เรียบร้อย');
    })->name('users.store');

    Route::post('/users/{user}/approve', function (Request $request, User $user) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if ($user->role === User::ROLE_MANAGER) {
            abort(403);
        }

        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(array_values(array_diff(User::roleOptions(), [User::ROLE_MANAGER])))],
        ]);

        $user->update([
            'role' => $data['role'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.users')
            ->with('status_message', "อนุมัติผู้ใช้ {$user->name} เรียบร้อยแล้ว");
    })->name('users.approve');

    Route::post('/users/{user}/email', function (Request $request, User $user) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if ($user->role === User::ROLE_MANAGER) {
            abort(403);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'email.required' => 'กรุณากรอกอีเมล',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique' => 'อีเมลนี้ถูกใช้งานไปแล้ว',
        ]);

        $user->update([
            'email' => trim($data['email']),
        ]);

        return redirect()
            ->route('admin.users')
            ->with('status_message', "แก้ไขอีเมลของ {$user->name} เรียบร้อยแล้ว");
    })->name('users.email.update');

    Route::post('/users/{user}/reject', function (Request $request, User $user) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if ($user->role === User::ROLE_MANAGER) {
            abort(403);
        }

        if ($user->is_active) {
            return back()->withErrors(['error' => 'ไม่สามารถลบผู้ใช้ที่เปิดใช้งานอยู่ได้']);
        }

        $userName = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users')
            ->with('status_message', "ปฏิเสธและลบผู้ใช้ {$userName} เรียบร้อยแล้ว");
    })->name('users.reject');

    Route::post('/users/{user}/toggle-active', function (Request $request, User $user) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        if ($user->role === User::ROLE_MANAGER) {
            abort(403);
        }

        if (! $user->is_active) {
            return back()->withErrors(['error' => 'ใช้ปุ่ม "อนุมัติ" สำหรับผู้ใช้ที่รอดำเนินการ']);
        }

        $user->update(['is_active' => false]);

        return redirect()
            ->route('admin.users')
            ->with('status_message', "ปิดใช้งานผู้ใช้ {$user->name} เรียบร้อยแล้ว");
    })->name('users.toggle-active');

    Route::get('/activity-logs', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $logs = PhoneNumberStatusLog::query()
            ->with(['phoneNumber', 'user', 'order'])
            ->latest()
            ->paginate(50);

        return view('admin.activity-logs', compact('logs'));
    })->name('activity-logs');

    Route::get('/orders-activity-logs', function () use ($ensureAdmin) {
        if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
            return $redirect;
        }

        $logs = CustomerOrderActivityLog::query()
            ->with(['customerOrder', 'user'])
            ->latest()
            ->paginate(50);

        return view('admin.orders-activity-logs', compact('logs'));
    })->name('orders.activity-logs');


});



// UPDATE
Route::post('/direct-save-article/{article}', function (Request $request, Article $article) use ($ensureAdmin, $sanitizeArticleContent, $articleColumnExists, $ensurePublicStorageLink, $moveTmpImagesToPermanent) {
    if ($redirect = $ensureAdmin()) return $redirect;

    if ($request->filled('layout_type')) {
        $requestedLayout = strtolower(trim((string) $request->input('layout_type')));
        if ($requestedLayout !== $article->getResolvedLayoutType()) {
            throw ValidationException::withMessages([
                'layout_type' => 'ไม่สามารถเปลี่ยนรูปแบบบทความระหว่างแบบ 1 รูป กับแบบหลายรูปได้หลังจากสร้างแล้ว',
            ]);
        }
    }

    $data = $request->validate([
        'title' => ['required', 'string', 'max:190'],
        'excerpt' => ['nullable', 'string'],
        'content' => ['required', 'string'],
        'meta_description' => ['nullable', 'string', 'max:500'],
        'keywords' => ['nullable', 'string'],
        'lsi_keywords' => ['nullable', 'string'],
        'recommended_numbers_heading' => ['nullable', 'string', 'max:255'],
        'recommended_number_groups' => ['nullable', 'array'],
        'recommended_number_groups.*.title' => ['nullable', 'string', 'max:120'],
        'recommended_number_groups.*.numbers' => ['nullable'],
        'recommended_number_groups.*.excluded_numbers' => ['nullable'],
        'published_at' => ['nullable'],
        'is_published' => ['nullable', 'boolean'],
        'upload_media_sq' => ['nullable', 'image', 'max:10240'],
    ]);

    $isPublished = $request->boolean('is_published');
    $publishedAt = $data['published_at'] ?? ($article->published_at ?: now());
    $year = Carbon::parse($publishedAt)->year;
    $slug = $article->slug;

    $sqPath = $article->cover_image_square_path;
    $content = $sanitizeArticleContent(trim($data['content']));
    
    // Move tmp images to permanent storage
    $content = $moveTmpImagesToPermanent($content, $slug, $year);
    
    $ensurePublicStorageLink();
    if ($request->hasFile('upload_media_sq')) {
        if ($sqPath && Storage::disk('public')->exists($sqPath)) Storage::disk('public')->delete($sqPath);
        $file = $request->file('upload_media_sq');
        $ext = $file->getClientOriginalExtension();
        $filename = "sq_{$slug}.{$ext}";
        $dir = "articles/{$year}/{$slug}";
        if (!Storage::disk('public')->exists($dir)) Storage::disk('public')->makeDirectory($dir);
        Storage::disk('public')->putFileAs($dir, $file, $filename);
        $sqPath = "{$dir}/{$filename}";
    }

    $articleData = [
        'title' => trim($data['title']),
        'excerpt' => trim((string)($data['excerpt'] ?? '')) ?: null,
        'content' => $content,
        'meta_description' => trim((string)($data['meta_description'] ?? '')) ?: null,
        'is_published' => $isPublished,
        'is_auto_post' => $request->boolean('is_auto_post'),
        'is_pinned' => $request->boolean('is_pinned'),
        'published_at' => $publishedAt,
    ];

    if ($articleColumnExists('is_auto_line_broadcast')) {
        $articleData['is_auto_line_broadcast'] = $request->boolean('is_auto_line_broadcast');
    }

    if ($articleColumnExists('is_auto_ig_post')) {
        $articleData['is_auto_ig_post'] = $request->boolean('is_auto_ig_post');
    }

    if ($articleColumnExists('keywords')) {
        $articleData['keywords'] = trim((string) ($data['keywords'] ?? '')) ?: null;
    }

    if ($articleColumnExists('lsi_keywords')) {
        $articleData['lsi_keywords'] = trim((string) ($data['lsi_keywords'] ?? '')) ?: null;
    }

    if ($articleColumnExists('recommended_numbers_heading')) {
        $heading = trim((string) ($data['recommended_numbers_heading'] ?? ''));
        $articleData['recommended_numbers_heading'] = $heading !== '' ? $heading : null;
    }
    if ($articleColumnExists('recommended_number_groups')) {
        $articleData['recommended_number_groups'] = Article::normalizeRecommendedNumberGroups($data['recommended_number_groups'] ?? null);
    }

    if ($articleColumnExists('cover_image_square_path')) {
        $articleData['cover_image_square_path'] = $sqPath;
    }

    $article->update($articleData);

    return redirect()->route('admin.articles')->with('status_message', 'อัปเดตบทความเรียบร้อย');
})->name('articles.update.bypass');


// --- SIMPLIFIED FIREWALL BYPASS ROUTES (NO ADMIN PREFIX) ---

// CREATE
Route::post('/direct-create-article', function (Request $request) use ($ensureAdmin, $buildArticleSlug, $sanitizeArticleContent, $articleColumnExists, $ensurePublicStorageLink, $moveTmpImagesToPermanent) {
    if ($redirect = $ensureAdmin()) return $redirect;

    $data = $request->validate([
        'title' => ['required', 'string', 'max:190'],
        'excerpt' => ['nullable', 'string'],
        'content' => ['required', 'string'],
        'meta_description' => ['nullable', 'string', 'max:500'],
        'keywords' => ['nullable', 'string'],
        'lsi_keywords' => ['nullable', 'string'],
        'recommended_numbers_heading' => ['nullable', 'string', 'max:255'],
        'recommended_number_groups' => ['nullable', 'array'],
        'recommended_number_groups.*.title' => ['nullable', 'string', 'max:120'],
        'recommended_number_groups.*.numbers' => ['nullable'],
        'recommended_number_groups.*.excluded_numbers' => ['nullable'],
        'published_at' => ['nullable'],
        'is_published' => ['nullable', 'boolean'],
        'upload_media_sq' => ['nullable', 'image', 'max:10240'],
    ]);

    $slug = $buildArticleSlug($data['title'], null);
    $isPublished = $request->boolean('is_published');
    $publishedAt = $data['published_at'] ?? ($isPublished ? now() : null);
    $year = Carbon::parse($publishedAt ?: now())->year;

    $sqPath = null;
    $content = $sanitizeArticleContent(trim($data['content']));
    
    // Move tmp images to permanent storage
    $content = $moveTmpImagesToPermanent($content, $slug, $year);

    $ensurePublicStorageLink();
    if ($request->hasFile('upload_media_sq')) {
        $file = $request->file('upload_media_sq');
        $ext = $file->getClientOriginalExtension();
        $filename = "sq_{$slug}.{$ext}";
        $dir = "articles/{$year}/{$slug}";
        if (!Storage::disk('public')->exists($dir)) Storage::disk('public')->makeDirectory($dir);
        Storage::disk('public')->putFileAs($dir, $file, $filename);
        $sqPath = "{$dir}/{$filename}";
    }

    $articleData = [
        'title' => trim($data['title']),
        'slug' => $slug,
        'excerpt' => trim((string)($data['excerpt'] ?? '')) ?: null,
        'content' => $content,
        'meta_description' => trim((string)($data['meta_description'] ?? '')) ?: null,
        'is_published' => $isPublished,
        'published_at' => $publishedAt,
        'author_user_id' => session('admin_user_id'),
    ];

    if ($articleColumnExists('keywords')) {
        $articleData['keywords'] = trim((string) ($data['keywords'] ?? '')) ?: null;
    }

    if ($articleColumnExists('lsi_keywords')) {
        $articleData['lsi_keywords'] = trim((string) ($data['lsi_keywords'] ?? '')) ?: null;
    }

    if ($articleColumnExists('recommended_numbers_heading')) {
        $heading = trim((string) ($data['recommended_numbers_heading'] ?? ''));
        $articleData['recommended_numbers_heading'] = $heading !== '' ? $heading : null;
    }
    if ($articleColumnExists('recommended_number_groups')) {
        $articleData['recommended_number_groups'] = Article::normalizeRecommendedNumberGroups($data['recommended_number_groups'] ?? null);
    }

    if ($articleColumnExists('cover_image_square_path')) {
        $articleData['cover_image_square_path'] = $sqPath;
    }

    Article::create($articleData);

    return redirect()->route('admin.articles')->with('status_message', 'สร้างบทความเรียบร้อย');
})->name('articles.store.bypass');

// Runs the Laravel scheduler over HTTP so shared hosting (no crontab access) can
// trigger everything registered in routes/console.php — lottery:fetch-latest,
// articles:publish-scheduled, line:retry-failed, commissions — from a web cron
// that hits this URL every minute.
Route::get('/cron/schedule-run/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || $secret !== $expectedSecret) {
        return response()->json(['error' => 'Invalid secret'], 403);
    }

    // lottery:fetch-latest can spend ~40s on GLO retries; don't let the default
    // 30s web limit kill the scheduler mid-command.
    @set_time_limit(120);

    $scheduleOutput = new \Symfony\Component\Console\Output\BufferedOutput();
    \Illuminate\Support\Facades\Artisan::call('schedule:run', [], $scheduleOutput);

    return response()->json([
        'status' => 'success',
        'output' => $scheduleOutput->fetch(),
        'storage_link_ok' => is_link(public_path('storage')),
        'server_time' => now()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'),
    ]);
})->name('cron.schedule-run');

// Legacy cron endpoint kept compatible with existing hosting cronjobs: runs the
// full Laravel scheduler (including articles:publish-scheduled, lottery:fetch-latest,
// and line:retry-failed) so existing /cron/publish jobs work without re-approval.
Route::get('/cron/publish/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || $secret !== $expectedSecret) {
        return response()->json(['error' => 'Invalid secret'], 403);
    }

    @set_time_limit(120);

    $scheduleOutput = new \Symfony\Component\Console\Output\BufferedOutput();
    \Illuminate\Support\Facades\Artisan::call('schedule:run', [], $scheduleOutput);

    $lineToken = trim((string) config('services.line.channel_access_token', ''));
    $lineGroupId = trim((string) config('services.line.group_id', ''));

    return response()->json([
        'status' => 'success',
        'output' => $scheduleOutput->fetch(),
        'line_configured' => $lineToken !== '' && $lineGroupId !== '',
        'line_token_set' => $lineToken !== '',
        'line_group_id_set' => $lineGroupId !== '',
        'pending_articles' => \App\Models\Article::query()
            ->where('is_published', true)
            ->whereNull('notified_at')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->count(),
        'scheduled_future' => \App\Models\Article::query()
            ->where('is_published', true)
            ->whereNull('notified_at')
            ->where('published_at', '>', now())
            ->count(),
        'already_notified' => \App\Models\Article::query()
            ->whereNotNull('notified_at')
            ->count(),
        'server_time' => now()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'),
    ]);
});

Route::get('/cron/clear-all-caches/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || !hash_equals((string) $expectedSecret, (string) $secret)) {
        return response('Invalid Secret', 403);
    }
    
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    
    return "SUCCESS: All caches have been cleared! Now your button should appear. <br><a href='/admin/articles'>กลับหน้าบทความ</a>";
});

Route::get('/cron/migrate/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || !hash_equals((string) $expectedSecret, (string) $secret)) {
        return response('Unauthorized', 403);
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $migrateOutput = trim(\Illuminate\Support\Facades\Artisan::output());

        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');

        return response(
            "SUCCESS: Migrations and cache clear completed.\n\n" . ($migrateOutput !== '' ? $migrateOutput : '(Nothing to migrate)'),
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    } catch (\Throwable $e) {
        return response('Migration Error: ' . $e->getMessage(), 500, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
})->name('cron.migrate');

// NOTE: /cron/git-sync was removed — writing arbitrary remote content to server files is a Remote Code Execution risk.

// Safe deploy: hardcoded commands only — no user-supplied input reaches the shell.
Route::get('/cron/deploy/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || !hash_equals($expectedSecret, $secret)) {
        return response('Unauthorized', 403);
    }

    $basePath = base_path();
    $results = [];

    // git pull origin main — command is fully hardcoded, no injection surface
    if (function_exists('proc_open')) {
        $descriptor = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open('git pull origin main 2>&1', $descriptor, $pipes, $basePath);
        $gitOutput = is_resource($process) ? trim(stream_get_contents($pipes[1])) : 'proc_open unavailable';
        if (is_resource($process)) {
            fclose($pipes[1]);
            $gitCode = proc_close($process);
        } else {
            $gitCode = -1;
        }
    } else {
        $gitCode = -1;
        $gitOutput = 'proc_open is disabled on this hosting account; deploy via GitHub FTP or SSH instead.';
    }
    $results['git_pull'] = ['exit' => $gitCode, 'output' => $gitOutput];

    // Clear all Laravel caches
    foreach (['cache:clear', 'config:clear', 'view:clear', 'route:clear'] as $cmd) {
        \Illuminate\Support\Facades\Artisan::call($cmd);
        $results[$cmd] = trim(\Illuminate\Support\Facades\Artisan::output()) ?: 'OK';
    }

    $success = $gitCode === 0;
    $lines = [
        '<h3>' . ($success ? '✅ Deploy สำเร็จ' : '❌ Deploy มีปัญหา') . '</h3>',
        '<b>git pull:</b><pre>' . htmlspecialchars($gitOutput) . '</pre>',
        '<b>Cache cleared:</b> cache, config, view, route',
        '<b>Time:</b> ' . now()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'),
        '<br><a href="/admin/articles">กลับหน้า Admin</a>',
    ];

    return implode("\n", $lines);
})->name('cron.deploy');

Route::get('/cron/composer-install/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || !hash_equals($expectedSecret, $secret)) {
        return response('Unauthorized', 403);
    }

    $basePath = base_path();

    if (!function_exists('proc_open')) {
        return 'proc_open is disabled on this server — run composer install manually via cPanel Terminal.';
    }

    $descriptor = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process    = proc_open(
        'composer install --no-dev --prefer-dist --no-interaction 2>&1',
        $descriptor, $pipes, $basePath
    );
    $output  = is_resource($process) ? trim(stream_get_contents($pipes[1])) : 'proc_open failed';
    $exitCode = is_resource($process) ? proc_close($process) : -1;

    $ok = $exitCode === 0;
    return '<h3>' . ($ok ? '✅ composer install สำเร็จ' : '❌ composer install มีปัญหา') . '</h3>'
        . '<pre>' . htmlspecialchars($output) . '</pre>'
        . '<b>Exit code:</b> ' . $exitCode
        . '<br><br><a href="/admin">กลับหน้า Admin</a>';
})->name('cron.composer-install');

Route::get('/cron/fix-storage-link/{secret}', function ($secret) {
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || $secret !== $expectedSecret) return "Invalid Secret";
    
    $publicStoragePath = public_path('storage');
    $status = [];
    
    if (file_exists($publicStoragePath) && !is_link($publicStoragePath)) {
        $backupPath = public_path('storage_backup_' . time());
        rename($publicStoragePath, $backupPath);
        $status[] = "✅ Renamed existing storage directory to " . basename($backupPath);
    } elseif (is_link($publicStoragePath)) {
        $status[] = "ℹ️ public/storage is already a link.";
    }
    
    try {
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        $status[] = "🚀 Artisan storage:link executed successfully.";
    } catch (\Exception $e) {
        $status[] = "❌ Error: " . $e->getMessage();
    }
    
    $logOutput = implode("<br>", $status);
    $currentTarget = is_link($publicStoragePath) ? readlink($publicStoragePath) : 'Not a link';
    
    return "<h3>Storage Repair Status:</h3>
            $logOutput <br>
            <b>Current Target:</b> $currentTarget <br><br>
            <a href='/admin/articles'>กลับหน้าบทความ</a>";
});

Route::get('/maintenance/db-convert-timestamps', function(Illuminate\Http\Request $request) {
    // This route was used for a one-time migration. Kept for reference but now requires proper admin auth.
    $expectedSecret = config('app.cron_secret', env('CRON_SECRET', ''));
    if ($expectedSecret === '' || $request->query('secret') !== $expectedSecret) {
        return "Unauthorized. Please provide valid secret.";
    }

    $output = '';
    try {
        Artisan::call('db:convert-to-timestamps');
        $output = Artisan::output();
        return "<h3>Database Conversion Successful:</h3><pre>{$output}</pre>";
    } catch (\Exception $e) {
        return "<h3>Database Conversion Failed:</h3><pre>{$e->getMessage()}</pre>";
    }
});

Route::get('/emergency-restore', function() use ($ensureAdmin) {
    if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
        return $redirect;
    }

    $output = "<h1>Emergency Restoration</h1>";
    
    $files = [
        ['command' => 'numbers:import-true-csv', 'pattern' => '*เติมเงินปกขาว-ม่วง.csv'],
        ['command' => 'numbers:import-true-prepaid', 'pattern' => '*เติมเงิน064-080.xlsx'],
        ['command' => 'numbers:import-true-prepaid', 'pattern' => '*ทรูเติมเงิน(ชุดใหม่).xlsx'],
        ['command' => 'numbers:import-true-postpaid', 'pattern' => '*เบอร์รายเดือนล่าสุด 31-3-69.xlsx'],
        ['command' => 'numbers:import-postpaid-snapshot', 'pattern' => 'output/*postpaid_sync_2026-03-31.sql'],
    ];

    foreach ($files as $f) {
        $matches = glob(base_path($f['pattern']));
        $filePath = $matches[0] ?? null;
        
        if ($filePath) {
            $relativeFile = str_replace(base_path() . '/', '', $filePath);
            $output .= "<h2>Running: {$f['command']} with {$relativeFile}</h2>";
            try {
                \Illuminate\Support\Facades\Artisan::call($f['command'], ['file' => $relativeFile]);
                $output .= "<pre>" . \Illuminate\Support\Facades\Artisan::output() . "</pre>";
            } catch (\Exception $e) {
                $output .= "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
            }
        } else {
            $output .= "<h2>Searching for: {$f['command']} ({$f['pattern']})</h2>";
            $output .= "<p style='color:orange'>File not found matching pattern: {$f['pattern']}</p>";
        }
    }

    $output .= "<br><a href='/'>Go to Home</a>";
    
    // Add current stats
    try {
        $stats = \App\Models\PhoneNumber::select('service_type', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('service_type')
            ->get();
        $output .= "<h2>Current Database Stats:</h2><ul>";
        foreach ($stats as $s) {
            $output .= "<li>{$s->service_type}: {$s->total}</li>";
        }
        $output .= "</ul>";
    } catch (\Exception $e) {
        $output .= "<p style='color:red'>Could not fetch stats: " . $e->getMessage() . "</p>";
    }
    
    return $output;
});

// EMERGENCY MIGRATION ROUTE — requires manager login
Route::get('/emergency-migrate', function () use ($ensureAdmin) {
    if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
        return $redirect;
    }

    try {
        Artisan::call('migrate', ['--force' => true]);
        return "Migration successful!<br><pre>" . Artisan::output() . "</pre>";
    } catch (\Exception $e) {
        return "Migration failed: " . $e->getMessage();
    }
});

// DIAGNOSE & FIX POSTPAID NUMBERS — requires manager login
Route::get('/diagnose-postpaid', function (Request $request) use ($ensureAdmin) {
    if ($redirect = $ensureAdmin(User::ROLE_MANAGER)) {
        return $redirect;
    }

    $fix = $request->boolean('fix');

    Artisan::call('numbers:diagnose-postpaid', $fix ? ['--fix' => true] : []);
    $output = Artisan::output();

    return response("<pre style='font-family:monospace;padding:20px;'>"
        . htmlspecialchars($output)
        . ($fix ? '' : "\n<a href='?fix=1' style='color:blue;'>▶ Run with --fix</a>")
        . "</pre>");
});

// ─── Sale Portal (public + authenticated) ─────────────────────────────────────
use App\Http\Controllers\SaleController;
use App\Http\Controllers\Admin\SaleManagementController;

Route::prefix('sale')->name('sale.')->group(function () {
    // Public (guest) routes
    Route::get('/login',    [SaleController::class, 'showLogin'])->name('login');
    Route::post('/login',   [SaleController::class, 'login'])->name('login.attempt');
    Route::get('/register', [SaleController::class, 'showRegister'])->name('register');
    Route::post('/register',[SaleController::class, 'register'])->name('register.submit');
    Route::get('/pending',  [SaleController::class, 'pending'])->name('pending');

    // Authenticated sale routes
    Route::middleware('sale.auth')->group(function () {
        Route::get('/dashboard', [SaleController::class, 'dashboard'])->name('dashboard');
        Route::post('/reupload-kyc', [SaleController::class, 'reuploadKyc'])->name('reupload-kyc');
        Route::get('/logout',    [SaleController::class, 'logout'])->name('logout');
    });
});

// ─── Admin: Sale Management ────────────────────────────────────────────────────
Route::prefix('admin/sales')->name('admin.sales.')->group(function () use ($ensureAdmin) {
    Route::get('/',                   function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->index($request);
    })->name('index');

    Route::get('/{sale}',             function (Request $request, \App\Models\User $sale) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->show($sale);
    })->name('show');

    Route::post('/{sale}/approve',    function (Request $request, \App\Models\User $sale) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->approve($sale);
    })->name('approve');

    Route::post('/{sale}/reject',     function (Request $request, \App\Models\User $sale) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->reject($request, $sale);
    })->name('reject');

    Route::get('/kyc/{doc}/download', function (\App\Models\SaleKycDocument $doc) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->downloadKyc($doc);
    })->name('kyc.download');
});

// ─── Admin: Commissions ───────────────────────────────────────────────────────
Route::prefix('admin/commissions')->name('admin.commissions.')->group(function () use ($ensureAdmin) {
    Route::get('/', function (Request $request) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->commissions($request);
    })->name('index');

    Route::post('/{commission}/approve', function (\App\Models\Commission $commission) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->approveCommission($commission);
    })->name('approve');

    Route::post('/{commission}/reject',  function (Request $request, \App\Models\Commission $commission) use ($ensureAdmin) {
        if ($redirect = $ensureAdmin()) return $redirect;
        return app(SaleManagementController::class)->rejectCommission($request, $commission);
    })->name('reject');
});
