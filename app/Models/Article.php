<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Traits\UnixTimestampSerializable;
use App\Services\ArticleContentSanitizer;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasFactory;
    use UnixTimestampSerializable;

    public const LAYOUT_STANDARD = 'standard';
    public const LAYOUT_MULTI_CARD = 'multi_card';

    public const FB_POST_TYPE_LINK = 'link';
    public const FB_POST_TYPE_PHOTO = 'photo';

    public const LINE_BROADCAST_RECOMMENDED_LENGTH = 200;
    public const LINE_BROADCAST_WARNING_LENGTH = 300;
    public const LINE_BROADCAST_MAX_LENGTH = 500;
    public const LINE_BROADCAST_MAX_BUBBLES = 5;

    public const IG_CAPTION_MAX_LENGTH = 2200;

    private static bool $allowLayoutTypeChange = false;

    protected $fillable = [
        'title',
        'slug',
        'layout_type',
        'excerpt',
        'fb_post_message',
        'fb_post_type',
        'line_broadcast_message',
        'line_broadcast_bubbles',
        'ig_post_message',
        'content',
        'card_sections',
        'cover_image_path',
        'cover_image_landscape_path',
        'cover_image_square_path',
        'image_guidelines',
        'meta_description',
        'keywords',
        'lsi_keywords',
        'recommended_numbers_heading',
        'recommended_number_groups',
        'is_published',
        'is_pinned',
        'is_auto_post',
        'is_auto_line_broadcast',
        'is_auto_ig_post',
        'is_line_broadcasted',
        'published_at',
        'notified_at',
        'ig_posted_at',
        'content_updated_at',
        'view_count',
        'author_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_pinned' => 'boolean',
            'is_auto_post' => 'boolean',
            'is_auto_line_broadcast' => 'boolean',
            'is_auto_ig_post' => 'boolean',
            'is_line_broadcasted' => 'boolean',
            'image_guidelines' => 'array',
            'card_sections' => 'array',
            'recommended_number_groups' => 'array',
            'line_broadcast_bubbles' => 'array',
            'published_at' => 'datetime',
            'notified_at' => 'datetime',
            'ig_posted_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Article $article): void {
            if (array_key_exists('layout_type', $article->attributes)) {
                $article->layout_type = self::normalizeLayoutType($article->attributes['layout_type']);
            }
        });

        static::updating(function (Article $article): void {
            // Layout type is strictly immutable after creation unless applied via a scheduled ArticleRevision.
            if (! self::$allowLayoutTypeChange && $article->isDirty('layout_type')) {
                $originalLayout = self::normalizeLayoutType($article->getOriginal('layout_type'));
                if (self::normalizeLayoutType($article->layout_type) !== $originalLayout) {
                    $article->layout_type = $originalLayout;
                }
            }

            $contentFields = ['title', 'content', 'card_sections', 'excerpt', 'meta_description', 'keywords', 'lsi_keywords', 'recommended_number_groups', 'cover_image_path', 'cover_image_landscape_path', 'cover_image_square_path'];
            if ($article->isDirty($contentFields) && ! $article->isDirty('content_updated_at')) {
                $article->content_updated_at = now();
            }
        });
    }

    /**
     * Temporarily allow layout_type transitions (e.g. standard -> multi_card)
     * exclusively for scheduled content revisions and rollbacks.
     *
     * @template TReturn
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function allowingLayoutTypeChange(callable $callback): mixed
    {
        $previous = self::$allowLayoutTypeChange;
        self::$allowLayoutTypeChange = true;

        try {
            return $callback();
        } finally {
            self::$allowLayoutTypeChange = $previous;
        }
    }

    /**
     * @return array<int, string>
     */
    public static function layoutTypes(): array
    {
        return [
            self::LAYOUT_STANDARD,
            self::LAYOUT_MULTI_CARD,
        ];
    }

    public static function normalizeLayoutType(?string $layoutType): string
    {
        $normalized = strtolower(trim((string) $layoutType));

        return in_array($normalized, self::layoutTypes(), true)
            ? $normalized
            : self::LAYOUT_STANDARD;
    }

    public function getResolvedLayoutType(): string
    {
        return self::normalizeLayoutType($this->layout_type);
    }

    public function isMultiCard(): bool
    {
        return $this->getResolvedLayoutType() === self::LAYOUT_MULTI_CARD;
    }

    public function isStandardLayout(): bool
    {
        return ! $this->isMultiCard();
    }

    public function layoutLabel(): string
    {
        return $this->isMultiCard()
            ? 'บทความหลายรูป (แบบการ์ด)'
            : 'บทความ 1 รูป (แบบมาตรฐาน)';
    }

    public function layoutBadgeLabel(): string
    {
        return $this->isMultiCard() ? 'หลายรูป' : '1 รูป';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $inner): void {
                $inner
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now('Asia/Bangkok'));
            });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ArticleComment::class);
    }

    public function approvedComments(): HasMany
    {
        return $this->comments()->where('status', ArticleComment::STATUS_APPROVED);
    }

    public function plan(): HasOne
    {
        return $this->hasOne(ArticlePlan::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id');
    }

    public function pendingRevisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)
            ->where('status', ArticleRevision::STATUS_PENDING)
            ->orderBy('scheduled_at')
            ->orderBy('id');
    }

    public function latestAppliedRevision(): HasOne
    {
        return $this->hasOne(ArticleRevision::class)
            ->where('status', ArticleRevision::STATUS_APPLIED)
            ->latestOfMany('applied_at');
    }

    /**
     * Resolve the public URL for the article's cover image.
     * When the article was created via content refresh, uses the plan's publish_date
     * for the storage path year; otherwise falls back to published_at.
     */
    public function getCoverImageUrl(): ?string
    {
        $path = (string) ($this->cover_image_path ?? '');
        if ($path === '') {
            return null;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public function sanitizedContent(): string
    {
        return app(ArticleContentSanitizer::class)->sanitize((string) $this->content);
    }

    public function getEffectiveUpdatedAt(): \Carbon\Carbon
    {
        return $this->content_updated_at ?? $this->published_at ?? $this->created_at;
    }

    /**
     * Normalize recommended number groups into clean [{title, numbers: string[], excluded_numbers: string[]}].
     *
     * @param  array<int, mixed>|null  $groups
     * @return array<int, array{title: string, numbers: array<int, string>, excluded_numbers: array<int, string>}>|null
     */
    public static function normalizeRecommendedNumberGroups(?array $groups): ?array
    {
        if (! is_array($groups)) {
            return null;
        }

        $normalized = [];
        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }

            $title = trim((string) ($group['title'] ?? ''));
            $rawNumbers = $group['numbers'] ?? ($group['patterns'] ?? '');
            if (is_array($rawNumbers)) {
                $rawNumbers = implode(' ', array_map('strval', $rawNumbers));
            } else {
                $rawNumbers = (string) $rawNumbers;
            }

            preg_match_all('/\d{2,10}/', $rawNumbers, $matches);
            $numbers = array_values(array_unique($matches[0] ?? []));

            $rawExcluded = $group['excluded_numbers'] ?? ($group['exclude_numbers'] ?? '');
            if (is_array($rawExcluded)) {
                $rawExcluded = implode(' ', array_map('strval', $rawExcluded));
            } else {
                $rawExcluded = (string) $rawExcluded;
            }

            preg_match_all('/\d{1,7}/', $rawExcluded, $excludedMatches);
            $excludedNumbers = array_values(array_unique($excludedMatches[0] ?? []));

            if ($numbers === [] && $excludedNumbers === []) {
                continue;
            }

            if ($title === '') {
                $title = 'เบอร์มงคลแนะนำ';
            }

            $entry = [
                'title' => $title,
                'numbers' => $numbers,
            ];

            if ($excludedNumbers !== []) {
                $entry['excluded_numbers'] = $excludedNumbers;
            }

            $normalized[] = $entry;
        }

        return $normalized !== [] ? $normalized : null;
    }

    /**
     * Resolve matching available phone numbers for each configured group.
     *
     * @return array<int, array{title: string, patterns: array<int, string>, excluded_patterns: array<int, string>, numbers: \Illuminate\Support\Collection<int, PhoneNumber>}>
     */
    public function resolveRecommendedNumberGroups(int $limitPerGroup = 8): array
    {
        $groups = self::normalizeRecommendedNumberGroups($this->recommended_number_groups);
        if ($groups === null) {
            return [];
        }

        $resolved = [];
        foreach ($groups as $group) {
            $patterns = $group['numbers'];
            $excludedPatterns = $group['excluded_numbers'] ?? [];
            $matchingNumbers = PhoneNumber::query()
                ->with('package')
                ->available()
                ->when($patterns !== [], function (Builder $query) use ($patterns): void {
                    $query->where(function (Builder $subQuery) use ($patterns): void {
                        foreach ($patterns as $pattern) {
                            if (str_starts_with($pattern, '0')) {
                                $subQuery->orWhere('phone_number', 'like', '%' . $pattern . '%');
                            } else {
                                // Match after the 3-digit carrier prefix (e.g. 081/064/095)
                                $subQuery->orWhere('phone_number', 'like', '___%' . $pattern . '%');
                            }
                        }
                    });
                })
                ->when($excludedPatterns !== [], function (Builder $query) use ($excludedPatterns): void {
                    foreach ($excludedPatterns as $excluded) {
                        // Exclude numbers containing this digit/pair anywhere in the last 7 digits
                        $query->where('phone_number', 'not like', '___%' . $excluded . '%');
                    }
                })
                ->inRandomOrder()
                ->limit($limitPerGroup)
                ->get();

            $resolved[] = [
                'title' => $group['title'],
                'patterns' => $patterns,
                'excluded_patterns' => $excludedPatterns,
                'numbers' => $matchingNumbers,
            ];
        }

        return $resolved;
    }

    /**
     * Normalize multi-card sections into a clean, consistent array structure.
     *
     * @param  array<int, mixed>|null  $sections
     * @return array<int, array{
     *     id: string,
     *     pair_badge: string,
     *     title: string,
     *     tagline: string,
     *     summary: string,
     *     highlights: array<int, string>,
     *     suitable_for: string,
     *     image_path: string,
     *     numbers: array<int, string>,
     *     excluded_numbers: array<int, string>
     * }>|null
     */
    public static function normalizeCardSections(?array $sections): ?array
    {
        if (! is_array($sections)) {
            return null;
        }

        $normalized = [];
        $usedIds = [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $pairBadge = trim((string) ($section['pair_badge'] ?? ''));
            $title = trim((string) ($section['title'] ?? ''));
            $tagline = trim((string) ($section['tagline'] ?? ''));
            $summary = trim((string) ($section['summary'] ?? ''));
            $suitableFor = trim((string) ($section['suitable_for'] ?? ''));

            $rawImagePath = trim((string) ($section['image_path'] ?? ''));
            $rawImagePath = ltrim(str_replace('\\', '/', $rawImagePath), '/');
            if (str_contains($rawImagePath, '..')) {
                $rawImagePath = '';
            }

            $rawHighlights = $section['highlights'] ?? ($section['highlights_text'] ?? []);
            if (is_string($rawHighlights)) {
                $highlightLines = preg_split('/\r\n|\r|\n/u', $rawHighlights) ?: [];
            } elseif (is_array($rawHighlights)) {
                $highlightLines = array_map('strval', $rawHighlights);
            } else {
                $highlightLines = [];
            }

            $highlights = [];
            foreach ($highlightLines as $line) {
                $cleanLine = trim(preg_replace('/^[\-\•\*\s]+/u', '', $line) ?? $line);
                if ($cleanLine !== '') {
                    $highlights[] = $cleanLine;
                }
            }

            $rawNumbers = $section['numbers'] ?? '';
            if (is_array($rawNumbers)) {
                $rawNumbers = implode(' ', array_map('strval', $rawNumbers));
            } else {
                $rawNumbers = (string) $rawNumbers;
            }
            preg_match_all('/\d{2,10}/', $rawNumbers, $numberMatches);
            $numbers = array_values(array_unique($numberMatches[0] ?? []));

            $rawExcluded = $section['excluded_numbers'] ?? '';
            if (is_array($rawExcluded)) {
                $rawExcluded = implode(' ', array_map('strval', $rawExcluded));
            } else {
                $rawExcluded = (string) $rawExcluded;
            }
            preg_match_all('/\d{1,7}/', $rawExcluded, $excludedMatches);
            $excludedNumbers = array_values(array_unique($excludedMatches[0] ?? []));

            if (
                $title === ''
                && $pairBadge === ''
                && $summary === ''
                && $rawImagePath === ''
                && $highlights === []
                && $numbers === []
            ) {
                continue;
            }

            $cardNumber = count($normalized) + 1;
            if ($title === '') {
                $title = $pairBadge !== '' ? $pairBadge : 'หัวข้อที่ ' . $cardNumber;
            }

            $baseId = 'card-' . $cardNumber;
            $candidateId = trim((string) ($section['id'] ?? ''));
            if ($candidateId !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $candidateId) === 1 && ! in_array($candidateId, $usedIds, true)) {
                $id = $candidateId;
            } else {
                $id = $baseId;
                $suffix = 2;
                while (in_array($id, $usedIds, true)) {
                    $id = $baseId . '-' . $suffix;
                    $suffix++;
                }
            }
            $usedIds[] = $id;

            $normalized[] = [
                'id' => $id,
                'pair_badge' => $pairBadge,
                'title' => $title,
                'tagline' => $tagline,
                'summary' => $summary,
                'highlights' => $highlights,
                'suitable_for' => $suitableFor,
                'image_path' => $rawImagePath,
                'numbers' => $numbers,
                'excluded_numbers' => $excludedNumbers,
            ];
        }

        return $normalized !== [] ? $normalized : null;
    }

    /**
     * Build fallback semantic HTML content from card sections for search, excerpt, and SEO helpers.
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    public static function buildFallbackContentFromCardSections(array $sections, ?string $excerpt = null): string
    {
        $parts = [];
        $cleanExcerpt = trim((string) $excerpt);
        if ($cleanExcerpt !== '') {
            $parts[] = '<p>' . e($cleanExcerpt) . '</p>';
        }

        foreach ($sections as $section) {
            $title = trim((string) ($section['title'] ?? ''));
            if ($title !== '') {
                $parts[] = '<h2>' . e($title) . '</h2>';
            }

            $summary = trim((string) ($section['summary'] ?? ''));
            if ($summary !== '') {
                $parts[] = '<p>' . e($summary) . '</p>';
            }

            $highlights = is_array($section['highlights'] ?? null) ? $section['highlights'] : [];
            if ($highlights !== []) {
                $items = array_map(static fn (string $line): string => '<li>' . e($line) . '</li>', $highlights);
                $parts[] = '<ul>' . implode('', $items) . '</ul>';
            }

            $suitableFor = trim((string) ($section['suitable_for'] ?? ''));
            if ($suitableFor !== '') {
                $parts[] = '<p><strong>เหมาะสำหรับ:</strong> ' . e($suitableFor) . '</p>';
            }
        }

        return trim(implode("\n", $parts));
    }

    /**
     * Return all stored image paths referenced by card_sections.
     *
     * @return array<int, string>
     */
    public function getCardImagePaths(): array
    {
        $sections = self::normalizeCardSections($this->card_sections) ?? [];
        $paths = [];

        foreach ($sections as $section) {
            if ($section['image_path'] !== '') {
                $paths[] = $section['image_path'];
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Resolve live available phone numbers for each multi-card section without duplicates across cards.
     *
     * @return array<int, array{
     *     id: string,
     *     pair_badge: string,
     *     title: string,
     *     tagline: string,
     *     summary: string,
     *     highlights: array<int, string>,
     *     suitable_for: string,
     *     image_path: string,
     *     image_url: ?string,
     *     numbers_patterns: array<int, string>,
     *     excluded_patterns: array<int, string>,
     *     more_query: string,
     *     numbers: \Illuminate\Support\Collection<int, PhoneNumber>
     * }>
     */
    public function resolveMultiCardSections(int $limitPerCard = 4): array
    {
        $sections = self::normalizeCardSections($this->card_sections);
        if ($sections === null) {
            return [];
        }

        $usedPhoneIds = [];
        $resolved = [];

        foreach ($sections as $section) {
            $patterns = $section['numbers'];
            $excludedPatterns = $section['excluded_numbers'];
            $matchedNumbers = collect();

            if ($patterns !== [] || $excludedPatterns !== []) {
                // First pass: when 2+ patterns are configured (e.g. 36 + 24), prioritize numbers containing all of them.
                if (count($patterns) >= 2) {
                    $exactQuery = PhoneNumber::query()
                        ->with('package')
                        ->available()
                        ->supportedNetwork()
                        ->when($usedPhoneIds !== [], fn (Builder $query) => $query->whereNotIn('id', $usedPhoneIds));

                    foreach ($patterns as $pattern) {
                        if (str_starts_with($pattern, '0')) {
                            $exactQuery->where('phone_number', 'like', '%' . $pattern . '%');
                        } else {
                            $exactQuery->where('phone_number', 'like', '___%' . $pattern . '%');
                        }
                    }

                    foreach ($excludedPatterns as $excluded) {
                        $exactQuery->where('phone_number', 'not like', '___%' . $excluded . '%');
                    }

                    $matchedNumbers = $exactQuery
                        ->inRandomOrder()
                        ->limit($limitPerCard)
                        ->get();
                }

                // Second pass: fill remaining slots matching any configured pattern.
                if ($matchedNumbers->count() < $limitPerCard) {
                    $excludeIds = array_merge($usedPhoneIds, $matchedNumbers->pluck('id')->all());
                    $remaining = $limitPerCard - $matchedNumbers->count();

                    $anyQuery = PhoneNumber::query()
                        ->with('package')
                        ->available()
                        ->supportedNetwork()
                        ->when($excludeIds !== [], fn (Builder $query) => $query->whereNotIn('id', $excludeIds))
                        ->when($patterns !== [], function (Builder $query) use ($patterns): void {
                            $query->where(function (Builder $subQuery) use ($patterns): void {
                                foreach ($patterns as $pattern) {
                                    if (str_starts_with($pattern, '0')) {
                                        $subQuery->orWhere('phone_number', 'like', '%' . $pattern . '%');
                                    } else {
                                        $subQuery->orWhere('phone_number', 'like', '___%' . $pattern . '%');
                                    }
                                }
                            });
                        })
                        ->when($excludedPatterns !== [], function (Builder $query) use ($excludedPatterns): void {
                            foreach ($excludedPatterns as $excluded) {
                                $query->where('phone_number', 'not like', '___%' . $excluded . '%');
                            }
                        });

                    $extraNumbers = $anyQuery
                        ->inRandomOrder()
                        ->limit($remaining)
                        ->get();

                    $matchedNumbers = $matchedNumbers->concat($extraNumbers)->values();
                }
            }

            $usedPhoneIds = array_merge($usedPhoneIds, $matchedNumbers->pluck('id')->all());

            $resolved[] = [
                'id' => $section['id'],
                'pair_badge' => $section['pair_badge'],
                'title' => $section['title'],
                'tagline' => $section['tagline'],
                'summary' => $section['summary'],
                'highlights' => $section['highlights'],
                'suitable_for' => $section['suitable_for'],
                'image_path' => $section['image_path'],
                'image_url' => $section['image_path'] !== '' ? asset('storage/' . ltrim($section['image_path'], '/')) : null,
                'numbers_patterns' => $patterns,
                'excluded_patterns' => $excludedPatterns,
                'more_query' => $patterns[0] ?? '',
                'numbers' => $matchedNumbers,
            ];
        }

        return $resolved;
    }

    /**
     * @return array<int, string>
     */
    public static function fbPostTypes(): array
    {
        return [
            self::FB_POST_TYPE_LINK,
            self::FB_POST_TYPE_PHOTO,
        ];
    }

    public static function normalizeFbPostType(?string $postType): string
    {
        $normalized = strtolower(trim((string) $postType));

        return in_array($normalized, self::fbPostTypes(), true)
            ? $normalized
            : self::FB_POST_TYPE_LINK;
    }

    public function getResolvedFbPostType(): string
    {
        return self::normalizeFbPostType($this->fb_post_type);
    }

    /**
     * Normalize LINE OA Broadcast bubbles (max 5 message objects: text or image).
     *
     * @param  array<int, mixed>|null  $bubbles
     * @return array<int, array{type: string, text?: string, source?: string, image_path?: string}>|null
     */
    public static function normalizeLineBroadcastBubbles(?array $bubbles): ?array
    {
        if (! is_array($bubbles)) {
            return null;
        }

        $allowedSources = ['auto_cover', 'cover_square', 'cover_landscape', 'custom'];
        $normalized = [];

        foreach ($bubbles as $bubble) {
            if (! is_array($bubble) || count($normalized) >= self::LINE_BROADCAST_MAX_BUBBLES) {
                continue;
            }

            $type = strtolower(trim((string) ($bubble['type'] ?? 'text')));

            if ($type === 'image') {
                $source = strtolower(trim((string) ($bubble['source'] ?? 'auto_cover')));
                if (! in_array($source, $allowedSources, true)) {
                    $source = 'auto_cover';
                }

                $imagePath = ltrim(str_replace('\\', '/', trim((string) ($bubble['image_path'] ?? ''))), '/');
                if (str_contains($imagePath, '..')) {
                    $imagePath = '';
                }

                if ($source === 'custom' && $imagePath === '') {
                    continue;
                }

                $entry = [
                    'type' => 'image',
                    'source' => $source,
                ];
                if ($source === 'custom') {
                    $entry['image_path'] = $imagePath;
                }

                $normalized[] = $entry;
                continue;
            }

            $text = trim((string) ($bubble['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $normalized[] = [
                'type' => 'text',
                'text' => $text,
            ];
        }

        return $normalized !== [] ? $normalized : null;
    }

    /**
     * Strip 4-digit Buddhist (25xx) or Gregorian (20xx) year segments from non-lottery article slugs
     * so URLs remain evergreen across years.
     */
    public static function stripYearFromSlug(string $slug): string
    {
        $normalized = Str::slug(trim($slug));
        if ($normalized === '') {
            return 'article';
        }

        if (LotteryResult::isLotterySlug($normalized)) {
            return $normalized;
        }

        $stripped = preg_replace('/(?:^|-)(?:20\d{2}|25\d{2})(?=-|$)/', '', $normalized) ?? $normalized;
        $stripped = trim((string) preg_replace('/-+/', '-', $stripped), '-');

        return $stripped !== '' ? $stripped : 'article';
    }

    /**
     * Build a unique, year-free slug from an article title or raw slug input.
     */
    public static function buildUniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = self::stripYearFromSlug($value);
        $slug = $base;
        $suffix = 2;

        while (
            self::query()
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
