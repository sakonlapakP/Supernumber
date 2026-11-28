<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GenerateHolidayArticlesCommandTest extends TestCase
{
    use RefreshDatabase;

    /** Plan-defined slug for the 2026-01-01 entry inside the command. */
    private const PLAN_SLUG = 'new-year-blessings-2569';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.inferstack.api_key' => 'test-key']);

        Storage::fake('public');

        User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function createNewYearPlan(): ArticlePlan
    {
        return ArticlePlan::create([
            'publish_date' => '2026-01-01',
            'topic' => 'วันปีใหม่: คำอวยพรปีใหม่',
            'type' => 'วันสำคัญ',
            'status' => ArticlePlan::STATUS_TODO,
        ]);
    }

    private function fakeInferstack(): void
    {
        Http::fake([
            'api.inferstack.net/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => 'คำอวยพรปีใหม่ 2569 ความหมายดี',
                            'slug' => 'ai-invented-slug-differs-every-run',
                            'excerpt' => 'รวมคำอวยพรปีใหม่ความหมายดี',
                            'content' => '<h2>คำอวยพรปีใหม่</h2><p>สวัสดีปีใหม่ ขอให้มีความสุข</p>',
                            'meta_description' => 'รวมคำอวยพรปีใหม่ความหมายดีสำหรับส่งต่อความสุข',
                            'keywords' => ['ปีใหม่', 'คำอวยพร'],
                            'lsi_keywords' => 'ส.ค.ส., ของขวัญปีใหม่',
                            'is_published' => false,
                            'published_at' => '${formattedDate}',
                            'is_auto_post' => true,
                            'image_guidelines' => [
                                'landscape_prompt' => 'new year celebration, 16:9',
                                'square_prompt' => 'new year celebration, 1:1',
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);
    }

    public function test_command_creates_article_using_plan_slug(): void
    {
        $this->fakeInferstack();
        $plan = $this->createNewYearPlan();

        $this->artisan('articles:generate-holidays')->assertExitCode(0);

        $article = Article::where('slug', self::PLAN_SLUG)->first();

        $this->assertNotNull($article, 'Article must be saved under the plan slug, not the AI-generated slug');
        $this->assertFalse((bool) $article->is_published);
        $this->assertTrue((bool) $article->is_auto_post);
        $this->assertIsArray($article->image_guidelines);
        $this->assertSame('new year celebration, 16:9', $article->image_guidelines['landscape_prompt']);

        // Covers must use the space-free public-disk paths so asset('storage/...')
        // URLs resolve, and the files must actually exist on the public disk.
        $this->assertSame('images/article-template-square.png', $article->cover_image_square_path);
        $this->assertSame('images/article-template-landscape.png', $article->cover_image_landscape_path);
        Storage::disk('public')->assertExists('images/article-template-square.png');
        Storage::disk('public')->assertExists('images/article-template-landscape.png');

        $plan->refresh();
        $this->assertSame(ArticlePlan::STATUS_DONE, $plan->status);
        $this->assertSame($article->id, $plan->article_id);
    }

    public function test_rerun_without_force_does_not_duplicate_or_call_api(): void
    {
        $this->fakeInferstack();
        $this->createNewYearPlan();

        $this->artisan('articles:generate-holidays')->assertExitCode(0);
        $this->artisan('articles:generate-holidays')->assertExitCode(0);

        $this->assertSame(1, Article::count());
        Http::assertSentCount(1);
    }

    public function test_it_skips_article_when_ai_response_is_missing_required_keys(): void
    {
        Http::fake([
            'api.inferstack.net/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => 'มีแค่ title',
                            // content / excerpt / meta_description ฯลฯ หายไป
                        ]),
                    ],
                ]],
            ]),
        ]);
        $this->createNewYearPlan();

        $this->artisan('articles:generate-holidays')
            ->expectsOutputToContain('missing keys')
            ->assertExitCode(0);

        $this->assertSame(0, Article::count());
    }

    public function test_command_aborts_when_api_key_missing(): void
    {
        config(['services.inferstack.api_key' => null]);
        Http::fake();
        $this->createNewYearPlan();

        $this->artisan('articles:generate-holidays')->assertExitCode(0);

        Http::assertNothingSent();
        $this->assertSame(0, Article::count());
    }
}
