<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Services\FacebookPagePoster;
use App\Services\InstagramPoster;
use App\Services\LineNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PublishScheduledArticles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:publish-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish scheduled articles and send notifications';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $hasAutoLineBroadcastColumn = Schema::hasColumn('articles', 'is_auto_line_broadcast');
        $hasAutoIgPostColumn = Schema::hasColumn('articles', 'is_auto_ig_post')
            && Schema::hasColumn('articles', 'ig_posted_at');

        $articles = Article::query()
            ->where(function ($query) use ($hasAutoLineBroadcastColumn, $hasAutoIgPostColumn) {
                $query->where(function ($autoPost) {
                    $autoPost->where('is_auto_post', true)
                        ->whereNull('notified_at');
                });

                if ($hasAutoLineBroadcastColumn) {
                    $query->orWhere(function ($autoBroadcast) {
                        $autoBroadcast->where('is_auto_line_broadcast', true)
                            ->where('is_line_broadcasted', false);
                    });
                }

                if ($hasAutoIgPostColumn) {
                    $query->orWhere(function ($autoIg) {
                        $autoIg->where('is_auto_ig_post', true)
                            ->whereNull('ig_posted_at');
                    });
                }
            })
            ->where(function ($query) {
                // Case 1: Already marked as published, just needs notification/auto-posting/broadcast
                $query->where(function ($q) {
                    $q->where('is_published', true)
                        ->where(function ($inner) {
                            $inner->whereNull('published_at')
                                ->orWhere('published_at', '<=', now('Asia/Bangkok'));
                        });
                })
                // Case 2: Still a Draft but scheduled time has reached -> Flip to Published
                ->orWhere(function ($q) {
                    $q->where('is_published', false)
                        ->whereNotNull('published_at')
                        ->where('published_at', '<=', now('Asia/Bangkok'));
                });
            })
            ->get();

        if ($articles->isEmpty()) {
            $this->info('No new articles to publish at this time.');
        }

        foreach ($articles as $article) {
            try {
                $claimedAutoPost = false;
                $claimedAutoBroadcast = false;
                $claimedAutoIgPost = false;

                // Step 1a: Atomically claim auto-post (web publish + Facebook + admin LINE group)
                if ($article->is_auto_post && $article->notified_at === null) {
                    $updateData = [
                        'notified_at' => now('Asia/Bangkok'),
                        'updated_at' => now('Asia/Bangkok'),
                    ];

                    if (! $article->is_published) {
                        $updateData['is_published'] = true;
                    }

                    $updated = \Illuminate\Support\Facades\DB::table('articles')
                        ->where('id', $article->id)
                        ->whereNull('notified_at')
                        ->update($updateData);

                    $claimedAutoPost = (bool) $updated;
                }

                // Step 1b: Atomically claim LINE OA Broadcast before external API call to prevent duplicates
                if ($hasAutoLineBroadcastColumn && $article->is_auto_line_broadcast && ! $article->is_line_broadcasted) {
                    $broadcastUpdate = [
                        'is_line_broadcasted' => true,
                        'updated_at' => now('Asia/Bangkok'),
                    ];

                    if (! $article->is_published) {
                        $broadcastUpdate['is_published'] = true;
                    }

                    $broadcastUpdated = \Illuminate\Support\Facades\DB::table('articles')
                        ->where('id', $article->id)
                        ->where('is_line_broadcasted', false)
                        ->update($broadcastUpdate);

                    $claimedAutoBroadcast = (bool) $broadcastUpdated;
                }

                // Step 1c: Atomically claim Instagram Auto-post before external API call to prevent duplicates
                if ($hasAutoIgPostColumn && $article->is_auto_ig_post && $article->ig_posted_at === null) {
                    $igUpdate = [
                        'ig_posted_at' => now('Asia/Bangkok'),
                        'updated_at' => now('Asia/Bangkok'),
                    ];

                    if (! $article->is_published) {
                        $igUpdate['is_published'] = true;
                    }

                    $igUpdated = \Illuminate\Support\Facades\DB::table('articles')
                        ->where('id', $article->id)
                        ->whereNull('ig_posted_at')
                        ->update($igUpdate);

                    $claimedAutoIgPost = (bool) $igUpdated;
                }

                if (! $claimedAutoPost && ! $claimedAutoBroadcast && ! $claimedAutoIgPost) {
                    continue; // Another process already handled this article
                }

                $article->refresh();

                $this->info("Publishing article: {$article->title}");

                // Step 2: External API calls after DB is committed — failures here won't un-publish the article
                $fbRes = null;
                if ($claimedAutoPost) {
                    $fbRes = app(FacebookPagePoster::class)->postArticle($article);
                }

                $broadcastRes = null;
                if ($claimedAutoBroadcast) {
                    $broadcastRes = app(LineNotifier::class)->broadcastArticle($article);
                }

                $igRes = null;
                if ($claimedAutoIgPost) {
                    $igRes = app(InstagramPoster::class)->postArticle($article);
                }

                $lineMessage = "📢 เผยแพร่บทความใหม่แล้ว!\n\n";
                $lineMessage .= "หัวข้อ: {$article->title}\n";
                if ($fbRes !== null) {
                    $lineMessage .= "แชร์ไปที่ Facebook Page: " . ($fbRes['success'] ? "สำเร็จ ✅" : "ไม่สำเร็จ ❌") . "\n";
                    if (! $fbRes['success']) {
                        $lineMessage .= "สาเหตุ: " . ($fbRes['error'] ?? 'Unknown Error') . "\n";
                    }
                }
                if ($broadcastRes !== null) {
                    $lineMessage .= "Broadcast LINE OA: " . ($broadcastRes['success'] ? "สำเร็จ ✅" : "ไม่สำเร็จ ❌") . "\n";
                    if (! $broadcastRes['success']) {
                        $lineMessage .= "สาเหตุ Broadcast: " . ($broadcastRes['error'] ?? 'Unknown Error') . "\n";
                    }
                }
                if ($igRes !== null) {
                    $lineMessage .= "แชร์ไปที่ Instagram: " . ($igRes['success'] ? "สำเร็จ ✅" : "ไม่สำเร็จ ❌") . "\n";
                    if (! $igRes['success']) {
                        $lineMessage .= "สาเหตุ Instagram: " . ($igRes['error'] ?? 'Unknown Error') . "\n";
                    }
                }
                $lineMessage .= "\n" . route('articles.show', ['slug' => $article->slug]);

                app(LineNotifier::class)->queueText(
                    'article_published',
                    $lineMessage,
                    $article
                );

                $this->info("Successfully processed: {$article->title}");
            } catch (\Throwable $e) {
                $this->error("Error publishing article {$article->id}: " . $e->getMessage());
                Log::error("Scheduled publish error for article {$article->id}: " . $e->getMessage());
            }
        }

        $this->processScheduledRevisions();

        $this->info('Scheduled publishing completed.');
    }

    protected function processScheduledRevisions(): void
    {
        if (! Schema::hasTable('article_revisions')) {
            return;
        }

        $revisions = ArticleRevision::query()
            ->with('article')
            ->due()
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        if ($revisions->isEmpty()) {
            return;
        }

        foreach ($revisions as $revision) {
            try {
                $updatedArticle = $revision->applyToArticle();
                if (! $updatedArticle) {
                    continue; // Already applied by another worker or missing target article
                }

                $this->info("Applied scheduled revision #{$revision->id} to article: {$updatedArticle->slug}");

                if ($revision->is_auto_post) {
                    $revision->update(['notified_at' => now('Asia/Bangkok')]);

                    $fbRes = app(FacebookPagePoster::class)->postArticle($updatedArticle);

                    $lineMessage = "อัปเดตบทความลง URL เดิมเรียบร้อยแล้ว!\n\n";
                    $lineMessage .= "หัวข้อใหม่: {$updatedArticle->title}\n";
                    if (! empty($revision->change_note)) {
                        $lineMessage .= "บันทึกการอัปเดต: {$revision->change_note}\n";
                    }
                    $lineMessage .= "แชร์ไปที่ Facebook Page: " . ($fbRes['success'] ? 'สำเร็จ' : 'ไม่สำเร็จ') . "\n";
                    if (! $fbRes['success']) {
                        $lineMessage .= 'สาเหตุ: ' . ($fbRes['error'] ?? 'Unknown Error') . "\n";
                    }
                    $lineMessage .= "\n" . route('articles.show', ['slug' => $updatedArticle->slug]);

                    app(LineNotifier::class)->queueText(
                        'article_updated',
                        $lineMessage,
                        $updatedArticle
                    );
                }
            } catch (\Throwable $e) {
                $this->error("Error applying revision {$revision->id}: " . $e->getMessage());
                Log::error("Scheduled revision error for revision {$revision->id}: " . $e->getMessage());
            }
        }
    }
}
