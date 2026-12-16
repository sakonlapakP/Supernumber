<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\HolidayArticles2570Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayArticles2570SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_all_9_remaining_2570_holiday_articles_and_links_plans(): void
    {
        $definitions = HolidayArticles2570Seeder::definitions();
        $this->assertCount(9, $definitions);

        foreach ($definitions as $item) {
            $articleSpec = $item['article'];
            $planSpec = $item['plan'];
            $folderSlug = $articleSpec['slug'];
            $slug = Article::stripYearFromSlug($folderSlug);

            $article = Article::query()->where('slug', $slug)->first();
            $this->assertNotNull($article, "Missing seeded article: {$slug}");
            $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
            $this->assertFalse($article->is_published);
            $this->assertTrue($article->is_auto_post);
            $this->assertNull($article->published_at, "Publish date must stay unset for {$slug}");

            $this->assertNull($article->recommended_numbers_heading);
            $this->assertNull($article->recommended_number_groups);
            $this->assertSame('minimal', $article->image_guidelines['frame_style'] ?? null);
            $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', (string) $article->content);

            $metaLen = mb_strlen((string) $article->meta_description);
            $this->assertGreaterThanOrEqual(120, $metaLen, "meta_description too short for {$slug}: {$metaLen}");
            $this->assertLessThanOrEqual(155, $metaLen, "meta_description too long for {$slug}: {$metaLen}");
            $this->assertNotEmpty($article->keywords);
            $this->assertNotEmpty($article->lsi_keywords);

            $this->assertFileExists(storage_path('app/public/' . $article->cover_image_square_path));
            $this->assertFileExists(storage_path('app/public/' . $article->cover_image_landscape_path));
            $this->assertFileExists(storage_path("app/public/articles/2027/{$folderSlug}/raw-square.jpg"));
            $this->assertFileExists(storage_path("app/public/articles/2027/{$folderSlug}/raw-landscape.jpg"));

            $plan = ArticlePlan::query()
                ->whereYear('publish_date', 2027)
                ->where('article_id', $article->id)
                ->first();

            $this->assertNotNull($plan, "Missing linked ArticlePlan for {$slug}");
            $this->assertSame($planSpec['publish_date'], $plan->publish_date->format('Y-m-d'));
            $this->assertSame('วันสำคัญ', $plan->type);
            $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
        }
    }

    public function test_seeded_holiday_articles_render_cleanly_when_published(): void
    {
        foreach (['fathers-day', 'constitution-day', 'loy-krathong-day'] as $slug) {
            $article = Article::query()->where('slug', $slug)->firstOrFail();
            $article->update([
                'is_published' => true,
                'published_at' => now()->subMinute(),
            ]);

            $response = $this->get(route('articles.show', $article->slug));
            $response->assertOk();
            $response->assertSee($article->title);
        }
    }
}
