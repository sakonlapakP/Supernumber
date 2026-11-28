<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicArticlesOrderingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_recently_edited_article_sorts_above_newer_unedited_article(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 1, 12, 0, 0, 'Asia/Bangkok'));

        $old = Article::query()->create([
            'title' => 'Old But Freshly Edited',
            'slug' => 'old-but-freshly-edited',
            'content' => '<p>Original</p>',
            'is_published' => true,
            'published_at' => Carbon::create(2026, 1, 1, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        Article::query()->create([
            'title' => 'Newer Untouched Article',
            'slug' => 'newer-untouched-article',
            'content' => '<p>Content</p>',
            'is_published' => true,
            'published_at' => Carbon::create(2026, 6, 1, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        // Editing content stamps content_updated_at = now (2026-07-01),
        // which must outrank the other article's published_at (2026-06-01).
        $old->update(['content' => '<p>Refreshed</p>']);

        $response = $this->get(route('articles.index'));

        $response->assertOk();
        $response->assertSeeInOrder(['Old But Freshly Edited', 'Newer Untouched Article']);
    }

    public function test_editing_content_stamps_content_updated_at_as_datetime(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 1, 12, 0, 0, 'Asia/Bangkok'));

        $article = Article::query()->create([
            'title' => 'Stamp Check',
            'slug' => 'stamp-check',
            'content' => '<p>Original</p>',
            'is_published' => true,
            'published_at' => Carbon::create(2026, 1, 1, 9, 0, 0, 'Asia/Bangkok'),
        ]);

        $this->assertNull($article->content_updated_at);

        $article->update(['content' => '<p>Changed</p>']);
        $article->refresh();

        $this->assertSame(
            '2026-07-01 12:00:00',
            $article->content_updated_at?->format('Y-m-d H:i:s')
        );
        $this->assertSame(
            '2026-07-01 12:00:00',
            $article->getEffectiveUpdatedAt()->format('Y-m-d H:i:s')
        );

        // Raw storage must be a datetime string, not a Unix integer, so
        // COALESCE(content_updated_at, published_at) compares like types.
        $this->assertFalse(is_numeric($article->getRawOriginal('content_updated_at')));
    }
}
