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

class Article extends Model
{
    use HasFactory;
    use UnixTimestampSerializable;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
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
        'is_line_broadcasted',
        'published_at',
        'notified_at',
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
            'is_line_broadcasted' => 'boolean',
            'image_guidelines' => 'array',
            'recommended_number_groups' => 'array',
            'published_at' => 'datetime',
            'notified_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Article $article): void {
            $contentFields = ['title', 'content', 'excerpt', 'meta_description', 'keywords', 'lsi_keywords', 'recommended_number_groups', 'cover_image_path', 'cover_image_landscape_path', 'cover_image_square_path'];
            if ($article->isDirty($contentFields)) {
                $article->content_updated_at = now();
            }
        });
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
}
