<?php

use App\Models\Article;
use App\Models\LotteryResult;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Remove 4-digit Buddhist (25xx) / Gregorian (20xx) year segments from non-lottery article slugs
     * so article URLs remain evergreen across years.
     */
    public function up(): void
    {
        Article::query()
            ->orderBy('id')
            ->get(['id', 'slug'])
            ->each(function (Article $article): void {
                $currentSlug = (string) $article->slug;
                if ($currentSlug === '' || LotteryResult::isLotterySlug($currentSlug)) {
                    return;
                }

                if (! preg_match('/(?:^|-)(?:20\d{2}|25\d{2})(?=-|$)/', $currentSlug)) {
                    return;
                }

                $newSlug = Article::buildUniqueSlug($currentSlug, $article->id);
                if ($newSlug !== $currentSlug) {
                    Article::query()
                        ->where('id', $article->id)
                        ->update(['slug' => $newSlug]);
                }
            });
    }

    public function down(): void
    {
        // One-way data cleanup: evergreen slugs without year suffixes are preserved.
    }
};
