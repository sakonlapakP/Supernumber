<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\LeaveOldLoveBehindCharmNumbers2026ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveOldLoveBehindCharmNumbers2026ArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_charm_numbers_2026_article_and_plan(): void
    {
        $this->seed(LeaveOldLoveBehindCharmNumbers2026ArticleSeeder::class);

        $article = Article::query()
            ->where('slug', LeaveOldLoveBehindCharmNumbers2026ArticleSeeder::SLUG)
            ->first();

        $this->assertNotNull($article);
        $this->assertSame('ทิ้งคนเก่าไว้กับปีเก่า เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่ ด้วยกลุ่มเลขเสน่ห์', $article->title);
        $this->assertSame(LeaveOldLoveBehindCharmNumbers2026ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_path);
        $this->assertSame(LeaveOldLoveBehindCharmNumbers2026ArticleSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);
        $this->assertSame(LeaveOldLoveBehindCharmNumbers2026ArticleSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);

        foreach (['23', '32', '24', '42', '36', '63', '46', '64'] as $pair) {
            $this->assertStringContainsString($pair, $article->content);
        }

        $plan = ArticlePlan::query()
            ->whereDate('publish_date', LeaveOldLoveBehindCharmNumbers2026ArticleSeeder::PUBLISH_DATE)
            ->first();

        $this->assertNotNull($plan);
        $this->assertSame($article->id, $plan->article_id);
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
    }
}
