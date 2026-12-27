<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\ArticleRevision;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class SyncLocalArticlesToProductionSeeder extends Seeder
{
    public const DATA_FILE = __DIR__ . '/data/local_articles_sync_2026_2027.json';

    public function run(): void
    {
        if (! is_file(self::DATA_FILE)) {
            return;
        }

        $decoded = json_decode((string) file_get_contents(self::DATA_FILE), true);
        if (! is_array($decoded)) {
            return;
        }

        $this->mirrorPublicStorageImages($decoded['image_paths'] ?? []);

        if (! Schema::hasTable('articles')) {
            return;
        }

        $author = User::query()->whereIn('role', [User::ROLE_MANAGER, User::ROLE_ADMIN])->first()
            ?? User::query()->first();

        $articleColumns = array_flip(Schema::getColumnListing('articles'));
        $articlesBySlug = [];

        foreach ($decoded['articles'] ?? [] as $row) {
            if (! is_array($row) || empty($row['slug'])) {
                continue;
            }

            $slug = (string) $row['slug'];
            $payload = $this->filterColumns($row, $articleColumns);

            foreach (['is_published', 'is_pinned', 'is_auto_post', 'is_auto_line_broadcast', 'is_auto_ig_post', 'is_line_broadcasted'] as $boolCol) {
                if (array_key_exists($boolCol, $payload)) {
                    $payload[$boolCol] = (bool) ($payload[$boolCol] ?? false);
                }
            }
            if (array_key_exists('fb_post_type', $payload) && empty($payload['fb_post_type'])) {
                $payload['fb_post_type'] = Article::FB_POST_TYPE_LINK;
            }

            if (array_key_exists('published_at', $payload) && is_string($payload['published_at']) && $payload['published_at'] !== '') {
                $payload['published_at'] = Carbon::parse($payload['published_at'], 'Asia/Bangkok');
            }

            if (isset($articleColumns['author_user_id']) && ! isset($payload['author_user_id'])) {
                $payload['author_user_id'] = $author?->id;
            }

            $existing = Article::query()->where('slug', $slug)->first();

            if ($existing) {
                // Preserve live publish/notification state on existing records; only fill missing content/media.
                $updatePayload = $payload;
                unset(
                    $updatePayload['slug'],
                    $updatePayload['layout_type'],
                    $updatePayload['is_published'],
                    $updatePayload['is_auto_post'],
                    $updatePayload['is_auto_line_broadcast'],
                    $updatePayload['is_auto_ig_post'],
                    $updatePayload['is_pinned'],
                    $updatePayload['is_line_broadcasted'],
                    $updatePayload['published_at'],
                    $updatePayload['notified_at'],
                    $updatePayload['ig_posted_at'],
                    $updatePayload['author_user_id']
                );
                $existing->update($updatePayload);
                $article = $existing->fresh();
            } else {
                $article = Article::query()->create($payload);
            }

            if ($article) {
                $articlesBySlug[$slug] = $article;
            }
        }

        if (Schema::hasTable('article_plans')) {
            $hasArticleIdColumn = Schema::hasColumn('article_plans', 'article_id');
            $hasStatusColumn = Schema::hasColumn('article_plans', 'status');

            foreach ($decoded['plans'] ?? [] as $planRow) {
                if (! is_array($planRow) || empty($planRow['publish_date'])) {
                    continue;
                }

                $linkedArticle = ! empty($planRow['article_slug'])
                    ? ($articlesBySlug[$planRow['article_slug']] ?? Article::query()->where('slug', $planRow['article_slug'])->first())
                    : null;

                $existingPlan = ArticlePlan::query()
                    ->whereDate('publish_date', $planRow['publish_date'])
                    ->where('topic', $planRow['topic'])
                    ->first();

                if ($existingPlan) {
                    $planUpdate = [
                        'publish_time' => $planRow['publish_time'] ?? $existingPlan->publish_time,
                        'type' => $planRow['type'] ?? $existingPlan->type,
                        'is_lottery' => (bool) ($planRow['is_lottery'] ?? $existingPlan->is_lottery),
                    ];
                    if ($hasArticleIdColumn && $linkedArticle && ! $existingPlan->article_id) {
                        $planUpdate['article_id'] = $linkedArticle->id;
                    }
                    if ($hasStatusColumn && ! empty($planRow['status']) && $existingPlan->status !== ArticlePlan::STATUS_DONE) {
                        $planUpdate['status'] = $planRow['status'];
                    }
                    $existingPlan->update($planUpdate);
                } else {
                    $createData = [
                        'publish_date' => $planRow['publish_date'],
                        'publish_time' => $planRow['publish_time'] ?? '09:00',
                        'type' => $planRow['type'] ?? 'Evergreen',
                        'topic' => $planRow['topic'] ?? '',
                        'is_lottery' => (bool) ($planRow['is_lottery'] ?? false),
                    ];
                    if ($hasStatusColumn) {
                        $createData['status'] = $planRow['status'] ?? ArticlePlan::STATUS_TODO;
                    }
                    if ($hasArticleIdColumn && $linkedArticle) {
                        $createData['article_id'] = $linkedArticle->id;
                    }
                    ArticlePlan::query()->create($createData);
                }
            }

            if ($hasArticleIdColumn) {
                foreach ($decoded['plan_links'] ?? [] as $link) {
                    if (! is_array($link) || empty($link['publish_date']) || empty($link['article_slug'])) {
                        continue;
                    }

                    $article = $articlesBySlug[$link['article_slug']]
                        ?? Article::query()->where('slug', $link['article_slug'])->first();

                    if (! $article) {
                        continue;
                    }

                    $plan = ArticlePlan::query()
                        ->whereDate('publish_date', $link['publish_date'])
                        ->where(function ($q) use ($article) {
                            $q->whereNull('article_id')->orWhere('article_id', $article->id);
                        })
                        ->orderBy('id')
                        ->first();

                    if ($plan) {
                        $update = ['article_id' => $article->id];
                        if ($hasStatusColumn && ($link['status'] ?? null) === ArticlePlan::STATUS_DONE) {
                            $update['status'] = ArticlePlan::STATUS_DONE;
                        }
                        $plan->update($update);
                    }
                }
            }
        }

        if (Schema::hasTable('article_revisions')) {
            $revisionColumns = array_flip(Schema::getColumnListing('article_revisions'));

            foreach ($decoded['revisions'] ?? [] as $revRow) {
                if (! is_array($revRow) || empty($revRow['article_slug']) || empty($revRow['scheduled_at'])) {
                    continue;
                }

                $parent = $articlesBySlug[$revRow['article_slug']]
                    ?? Article::query()->where('slug', $revRow['article_slug'])->first();

                if (! $parent) {
                    continue;
                }

                $scheduledAt = Carbon::parse($revRow['scheduled_at'], 'Asia/Bangkok');

                $alreadyExists = ArticleRevision::query()
                    ->where('article_id', $parent->id)
                    ->where('scheduled_at', $scheduledAt)
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }

                $payload = $this->filterColumns($revRow, $revisionColumns);
                $payload['article_id'] = $parent->id;
                $payload['scheduled_at'] = $scheduledAt;
                if (isset($revisionColumns['created_by_user_id'])) {
                    $payload['created_by_user_id'] = $author?->id;
                }

                ArticleRevision::query()->create($payload);
            }
        }
    }

    /**
     * When hosting (e.g. shared FTP) uses a plain directory at public/storage instead of a symlink,
     * mirror committed article images from storage/app/public into public/storage so every cover renders.
     *
     * @param  array<int, string>  $relativePaths
     */
    public function mirrorPublicStorageImages(array $relativePaths): void
    {
        $publicStorage = public_path('storage');
        if (is_link($publicStorage)) {
            return;
        }

        foreach ($relativePaths as $relativePath) {
            if (! is_string($relativePath) || $relativePath === '' || str_contains($relativePath, '..')) {
                continue;
            }

            $source = storage_path('app/public/' . ltrim($relativePath, '/'));
            if (! is_file($source)) {
                continue;
            }

            $destination = $publicStorage . '/' . ltrim($relativePath, '/');
            if (is_file($destination) && filesize($destination) === filesize($source)) {
                continue;
            }

            $dir = dirname($destination);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            @copy($source, $destination);
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $validColumns
     * @return array<string, mixed>
     */
    private function filterColumns(array $row, array $validColumns): array
    {
        $filtered = [];
        foreach ($row as $key => $value) {
            if (isset($validColumns[$key])) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }
}
