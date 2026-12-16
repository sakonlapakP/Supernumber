<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\ChulalongkornDay2570ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChulalongkornDay2570ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_chulalongkorn_day_2570_article_and_updates_2027_plan(): void
    {
        ArticlePlan::query()->whereYear('publish_date', 2027)->where('topic', 'like', '%ปิยมหาราช%')->delete();

        $existingPlan = ArticlePlan::query()->create([
            'publish_date' => '2027-10-23',
            'publish_time' => '09:00',
            'type' => 'วันสำคัญ',
            'topic' => 'วันปิยมหาราช',
            'is_lottery' => false,
            'status' => ArticlePlan::STATUS_TODO,
        ]);

        (new ChulalongkornDay2570ArticleSeeder())->run();

        $article = Article::query()->where('slug', ChulalongkornDay2570ArticleSeeder::SLUG)->first();

        $this->assertNotNull($article);
        $this->assertSame(Article::LAYOUT_STANDARD, $article->getResolvedLayoutType());
        $this->assertFalse($article->is_published);
        $this->assertTrue($article->is_auto_post);
        $this->assertNull($article->published_at);

        $this->assertStringContainsString('วันปิยมหาราช', $article->title);
        $this->assertStringContainsString('พระบรมรูปทรงม้า', $article->content);
        $this->assertStringContainsString('ทำบุญตักบาตรอุทิศเป็นพระราชกุศล', $article->content);
        $this->assertNull($article->recommended_numbers_heading);
        $this->assertNull($article->recommended_number_groups);

        $this->assertSame(ChulalongkornDay2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(ChulalongkornDay2570ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(ChulalongkornDay2570ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertSame('minimal', $article->image_guidelines['frame_style'] ?? null);
        $this->assertFileExists(storage_path('app/public/' . ChulalongkornDay2570ArticleSeeder::COVER_SQUARE_PATH));
        $this->assertFileExists(storage_path('app/public/' . ChulalongkornDay2570ArticleSeeder::COVER_LANDSCAPE_PATH));
        $this->assertFileExists(storage_path('app/public/articles/2027/chulalongkorn-day-2570/raw-square.jpg'));
        $this->assertFileExists(storage_path('app/public/articles/2027/chulalongkorn-day-2570/raw-landscape.jpg'));

        $metaLength = mb_strlen((string) $article->meta_description);
        $this->assertGreaterThanOrEqual(120, $metaLength);
        $this->assertLessThanOrEqual(155, $metaLength);
        $this->assertNotEmpty($article->keywords);
        $this->assertNotEmpty($article->lsi_keywords);

        $existingPlan->refresh();
        $this->assertSame(ChulalongkornDay2570ArticleSeeder::PUBLISH_DATE, $existingPlan->publish_date->format('Y-m-d'));
        $this->assertSame(ChulalongkornDay2570ArticleSeeder::PUBLISH_TIME, $existingPlan->publish_time);
        $this->assertSame($article->id, $existingPlan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $existingPlan->status);
    }

    public function test_chulalongkorn_day_article_renders_clean_holiday_content_without_recommended_numbers(): void
    {
        (new ChulalongkornDay2570ArticleSeeder())->run();

        $article = Article::query()
            ->where('slug', ChulalongkornDay2570ArticleSeeder::SLUG)
            ->firstOrFail();

        $article->update([
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk();
        $response->assertSee('วันปิยมหาราช');
        $response->assertSee('พระบรมรูปทรงม้า');
        $response->assertSee('ทำบุญตักบาตรอุทิศเป็นพระราชกุศล');
    }
}
