<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class ArticleRevision extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'article_id',
        'status',
        'scheduled_at',
        'applied_at',
        'notified_at',
        'is_auto_post',
        'change_note',
        'layout_type',
        'title',
        'excerpt',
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
        'snapshot_before',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_auto_post' => 'boolean',
            'card_sections' => 'array',
            'image_guidelines' => 'array',
            'recommended_number_groups' => 'array',
            'snapshot_before' => 'array',
            'scheduled_at' => 'datetime',
            'applied_at' => 'datetime',
            'notified_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeDue(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PENDING)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now('Asia/Bangkok'));
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApplied(): bool
    {
        return $this->status === self::STATUS_APPLIED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isMultiCard(): bool
    {
        return Article::normalizeLayoutType($this->layout_type) === Article::LAYOUT_MULTI_CARD;
    }

    public function layoutBadgeLabel(): string
    {
        return $this->isMultiCard() ? 'หลายรูป' : '1 รูป';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'รออัปเดต URL เดิม',
            self::STATUS_APPLIED => 'อัปเดตแล้ว',
            self::STATUS_CANCELLED => 'ยกเลิกแล้ว',
            default => (string) $this->status,
        };
    }

    /**
     * Build an unsaved Article model representing how the target URL will look
     * once this revision is applied.
     */
    public function toPreviewArticle(): Article
    {
        $target = $this->article;

        $preview = new Article();
        $preview->id = $target?->id ?? 0;
        $preview->slug = $target?->slug ?? 'preview-article';
        $preview->layout_type = Article::normalizeLayoutType($this->layout_type);
        $preview->title = $this->title;
        $preview->excerpt = $this->excerpt;
        $preview->content = $this->content ?? '';
        $preview->card_sections = $this->card_sections;
        $preview->cover_image_path = $this->cover_image_path;
        $preview->cover_image_landscape_path = $this->cover_image_landscape_path;
        $preview->cover_image_square_path = $this->cover_image_square_path;
        $preview->image_guidelines = $this->image_guidelines;
        $preview->meta_description = $this->meta_description;
        $preview->keywords = $this->keywords;
        $preview->lsi_keywords = $this->lsi_keywords;
        $preview->recommended_numbers_heading = $this->recommended_numbers_heading;
        $preview->recommended_number_groups = $this->recommended_number_groups;
        $preview->is_published = true;
        $preview->view_count = $target?->view_count ?? 0;
        $preview->published_at = $target?->published_at ?? now('Asia/Bangkok');
        $preview->content_updated_at = $this->scheduled_at ?? now('Asia/Bangkok');
        $preview->created_at = $target?->created_at ?? now('Asia/Bangkok');
        $preview->updated_at = $this->updated_at ?? now('Asia/Bangkok');

        return $preview;
    }

    /**
     * Capture the current state of an Article for rollback safety.
     *
     * @return array<string, mixed>
     */
    public static function captureArticleSnapshot(Article $article): array
    {
        return [
            'layout_type' => $article->getResolvedLayoutType(),
            'title' => $article->title,
            'excerpt' => $article->excerpt,
            'content' => $article->content,
            'card_sections' => $article->card_sections,
            'cover_image_path' => $article->cover_image_path,
            'cover_image_landscape_path' => $article->cover_image_landscape_path,
            'cover_image_square_path' => $article->cover_image_square_path,
            'image_guidelines' => $article->image_guidelines,
            'meta_description' => $article->meta_description,
            'keywords' => $article->keywords,
            'lsi_keywords' => $article->lsi_keywords,
            'recommended_numbers_heading' => $article->recommended_numbers_heading,
            'recommended_number_groups' => $article->recommended_number_groups,
            'content_updated_at' => $article->content_updated_at?->toIso8601String(),
        ];
    }

    /**
     * Atomically apply this pending revision onto its target Article,
     * preserving the existing slug (URL) and storing a rollback snapshot.
     */
    public function applyToArticle(): ?Article
    {
        return DB::transaction(function (): ?Article {
            $now = now('Asia/Bangkok');

            $claimed = DB::table('article_revisions')
                ->where('id', $this->id)
                ->where('status', self::STATUS_PENDING)
                ->update([
                    'status' => self::STATUS_APPLIED,
                    'applied_at' => $now,
                    'updated_at' => $now,
                ]);

            if (! $claimed) {
                return null;
            }

            $this->refresh();
            $article = $this->article()->lockForUpdate()->first();
            if (! $article) {
                return null;
            }

            $snapshot = self::captureArticleSnapshot($article);
            $this->snapshot_before = $snapshot;
            $this->save();

            $targetLayout = Article::normalizeLayoutType($this->layout_type);

            Article::allowingLayoutTypeChange(function () use ($article, $targetLayout, $now): void {
                $article->layout_type = $targetLayout;
                $article->title = $this->title;
                $article->excerpt = $this->excerpt;
                $article->content = $this->content ?? '';
                $article->card_sections = $targetLayout === Article::LAYOUT_MULTI_CARD
                    ? $this->card_sections
                    : null;
                $article->cover_image_path = $this->cover_image_path;
                $article->cover_image_landscape_path = $this->cover_image_landscape_path;
                $article->cover_image_square_path = $this->cover_image_square_path;
                $article->image_guidelines = $this->image_guidelines;
                $article->meta_description = $this->meta_description;
                $article->keywords = $this->keywords;
                $article->lsi_keywords = $this->lsi_keywords;
                $article->recommended_numbers_heading = $this->recommended_numbers_heading;
                $article->recommended_number_groups = $targetLayout === Article::LAYOUT_STANDARD
                    ? $this->recommended_number_groups
                    : null;
                $article->is_published = true;
                if ($article->published_at === null) {
                    $article->published_at = $now;
                }
                $article->content_updated_at = $now;
                $article->save();
            });

            return $article->refresh();
        });
    }

    /**
     * Roll back an applied revision using its stored snapshot_before.
     */
    public function rollbackArticle(): ?Article
    {
        if (! $this->isApplied() || ! is_array($this->snapshot_before) || $this->snapshot_before === []) {
            return null;
        }

        return DB::transaction(function (): ?Article {
            $article = $this->article()->lockForUpdate()->first();
            if (! $article) {
                return null;
            }

            $snapshot = $this->snapshot_before;
            $targetLayout = Article::normalizeLayoutType((string) ($snapshot['layout_type'] ?? Article::LAYOUT_STANDARD));

            Article::allowingLayoutTypeChange(function () use ($article, $snapshot, $targetLayout): void {
                $article->layout_type = $targetLayout;
                $article->title = (string) ($snapshot['title'] ?? $article->title);
                $article->excerpt = $snapshot['excerpt'] ?? null;
                $article->content = (string) ($snapshot['content'] ?? '');
                $article->card_sections = $snapshot['card_sections'] ?? null;
                $article->cover_image_path = $snapshot['cover_image_path'] ?? null;
                $article->cover_image_landscape_path = $snapshot['cover_image_landscape_path'] ?? null;
                $article->cover_image_square_path = $snapshot['cover_image_square_path'] ?? null;
                $article->image_guidelines = $snapshot['image_guidelines'] ?? null;
                $article->meta_description = $snapshot['meta_description'] ?? null;
                $article->keywords = $snapshot['keywords'] ?? null;
                $article->lsi_keywords = $snapshot['lsi_keywords'] ?? null;
                $article->recommended_numbers_heading = $snapshot['recommended_numbers_heading'] ?? null;
                $article->recommended_number_groups = $snapshot['recommended_number_groups'] ?? null;
                $article->content_updated_at = ! empty($snapshot['content_updated_at'])
                    ? \Illuminate\Support\Carbon::parse($snapshot['content_updated_at'])
                    : null;
                $article->save();
            });

            $this->status = self::STATUS_CANCELLED;
            $this->save();

            return $article->refresh();
        });
    }
}
