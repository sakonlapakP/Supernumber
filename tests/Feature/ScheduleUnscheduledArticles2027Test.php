<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use Database\Seeders\ArticlePlanSeeder;
use Database\Seeders\ScheduleUnscheduledArticles2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleUnscheduledArticles2027Test extends TestCase
{
    use RefreshDatabase;

    public function test_all_eight_previously_undated_articles_are_scheduled_and_linked_idempotently(): void
    {
        (new ArticlePlanSeeder())->run();
        (new ScheduleUnscheduledArticles2027Seeder())->run();

        foreach (ScheduleUnscheduledArticles2027Seeder::scheduleMap() as $slug => $slot) {
            $article = Article::query()->where('slug', $slug)->first();
            $this->assertNotNull($article, "Expected article [{$slug}] to exist.");
            $this->assertNotNull($article->published_at, "Expected article [{$slug}] to have published_at set.");
            $this->assertSame(
                $slot['published_at'],
                $article->published_at->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'),
                "Unexpected published_at for [{$slug}]."
            );

            $plan = ArticlePlan::query()->where('article_id', $article->id)->first();
            $this->assertNotNull($plan, "Expected article [{$slug}] to be linked to an ArticlePlan.");
            $this->assertSame($slot['date'], $plan->publish_date->format('Y-m-d'));
            $this->assertSame($slot['time'], $plan->publish_time);
            $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
        }

        // Fixed holiday article must be on exact Asalha Bucha Day 2570 (18 July 2027)
        $asalhaExtra = Article::query()->where('slug', 'asalha-bucha-day-auspicious-numbers')->firstOrFail();
        $this->assertSame('2027-07-18 15:09:00', $asalhaExtra->published_at->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s'));

        // Re-running seeder must be strictly idempotent
        $planCountBefore = ArticlePlan::query()->count();
        (new ScheduleUnscheduledArticles2027Seeder())->run();
        $this->assertSame($planCountBefore, ArticlePlan::query()->count());
    }
}
