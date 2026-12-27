<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\ArticleRevision;
use Database\Seeders\ArticlePlanSeeder;
use Database\Seeders\SyncLocalArticlesToProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncLocalArticlesToProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_seeds_all_15_missing_articles_3_plans_and_pending_revision_idempotently(): void
    {
        $expectedSlugs = [
            'kings-birthday-blessings',
            'chinese-new-year-wealth-numbers-16-28-56',
            'princess-sirindhorn-birthday-blessings',
            'coronation-day-blessings',
            'valentine-lucky-numbers',
            'makha-bucha-day',
            'february-love-charm-lucky-numbers',
            'accident-numbers-37-73-travel-safety',
            'love-success-vs-heartbreak-36-63-03-30-02-20',
            'gossip-betrayal-numbers-18-81',
            'bad-numbers-broke-and-heartbroken-27-72-38-83',
            'asalha-bucha-day-auspicious-numbers',
            'good-numbers-for-mom',
            'world-famous-cursed-numbers',
            'march-lucky-numbers',
        ];

        // Seed base plans first (as Production has), then re-run sync seeder to verify linking & idempotency.
        (new ArticlePlanSeeder())->run();
        (new SyncLocalArticlesToProductionSeeder())->run();

        foreach ($expectedSlugs as $slug) {
            $article = Article::query()->where('slug', $slug)->first();
            $this->assertNotNull($article, "Expected synced article [{$slug}] to exist.");
            $this->assertNotEmpty($article->cover_image_landscape_path);
            $this->assertNotEmpty($article->cover_image_square_path);
        }

        // Verify multi_card articles preserved layout_type and card_sections
        foreach (['good-numbers-for-mom', 'world-famous-cursed-numbers', 'march-lucky-numbers'] as $multiCardSlug) {
            $article = Article::query()->where('slug', $multiCardSlug)->firstOrFail();
            $this->assertSame(Article::LAYOUT_MULTI_CARD, $article->layout_type);
            $this->assertIsArray($article->card_sections);
            $this->assertNotEmpty($article->card_sections);
        }

        // Verify the 3 extra 2027 plans exist
        $this->assertTrue(ArticlePlan::query()->whereDate('publish_date', '2027-01-02')->where('is_lottery', true)->exists());
        $this->assertTrue(ArticlePlan::query()->whereDate('publish_date', '2027-05-02')->where('is_lottery', true)->exists());
        $feb3Plan = ArticlePlan::query()->whereDate('publish_date', '2027-02-03')->first();
        $this->assertNotNull($feb3Plan);
        $this->assertSame(
            Article::query()->where('slug', 'february-love-charm-lucky-numbers')->value('id'),
            $feb3Plan->article_id
        );

        // Verify Valentine 2028 pending revision exists and is linked to valentine-lucky-numbers
        $valentine = Article::query()->where('slug', 'valentine-lucky-numbers')->firstOrFail();
        $revisions = ArticleRevision::query()->where('article_id', $valentine->id)->get();
        $this->assertCount(1, $revisions);
        $this->assertSame(ArticleRevision::STATUS_PENDING, $revisions->first()->status);
        $this->assertSame(Article::LAYOUT_MULTI_CARD, $revisions->first()->layout_type);

        // Re-running seeder must be completely idempotent (no duplicates)
        $articleCountBefore = Article::query()->count();
        $planCountBefore = ArticlePlan::query()->count();
        $revisionCountBefore = ArticleRevision::query()->count();

        (new SyncLocalArticlesToProductionSeeder())->run();

        $this->assertSame($articleCountBefore, Article::query()->count());
        $this->assertSame($planCountBefore, ArticlePlan::query()->count());
        $this->assertSame($revisionCountBefore, ArticleRevision::query()->count());
    }

    public function test_cron_migrate_endpoint_requires_valid_secret_and_runs_successfully(): void
    {
        config(['app.cron_secret' => 'test-secret-123']);

        $this->get('/cron/migrate/wrong-secret')->assertStatus(403);

        $response = $this->get('/cron/migrate/test-secret-123');
        $response->assertStatus(200);
        $response->assertSee('SUCCESS: Migrations and cache clear completed.');
    }
}
