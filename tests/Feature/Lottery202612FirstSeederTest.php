<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\LotteryResult;
use Database\Seeders\Lottery202612FirstSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Lottery202612FirstSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_december_1_lottery_result_article_plan_and_images(): void
    {
        Storage::fake('public');

        $plan = ArticlePlan::query()->create([
            'publish_date' => '2026-12-01',
            'publish_time' => '09:00',
            'type' => 'หวย',
            'topic' => 'คอนเทนต์หวย',
            'is_lottery' => true,
            'status' => ArticlePlan::STATUS_TODO,
        ]);

        (new Lottery202612FirstSeeder())->run();

        $result = LotteryResult::query()->whereDate('draw_date', '2026-12-01')->firstOrFail();
        $this->assertTrue($result->is_complete);
        $this->assertSame(6, $result->prizes()->count());
        $this->assertDatabaseHas('lottery_result_prizes', [
            'lottery_result_id' => $result->id,
            'prize_name' => 'รางวัลที่ 1',
            'prize_number' => '272375',
        ]);

        $article = Article::query()->where('slug', Lottery202612FirstSeeder::SLUG)->firstOrFail();
        $this->assertTrue($article->is_published);
        $this->assertSame(Lottery202612FirstSeeder::COVER_LANDSCAPE_PATH, $article->cover_image_landscape_path);
        $this->assertSame(Lottery202612FirstSeeder::COVER_SQUARE_PATH, $article->cover_image_square_path);

        Storage::disk('public')->assertExists(Lottery202612FirstSeeder::COVER_LANDSCAPE_PATH);
        Storage::disk('public')->assertExists(Lottery202612FirstSeeder::COVER_SQUARE_PATH);
        Storage::disk('public')->assertExists(Lottery202612FirstSeeder::NEXT_COVER_LANDSCAPE_PATH);
        Storage::disk('public')->assertExists(Lottery202612FirstSeeder::NEXT_RESULT_BLANK_PATH);

        $plan->refresh();
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
        $this->assertSame($article->id, $plan->article_id);
    }
}
