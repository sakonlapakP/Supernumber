<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Services\LineNotifier;
use Database\Seeders\QueenMotherRemembranceArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QueenMotherRemembranceArticleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_syncs_images_and_creates_article_scheduled_at_09_49_bangkok(): void
    {
        Storage::fake('public');

        $seeder = app(QueenMotherRemembranceArticleSeeder::class);
        $seeder->run();
        $seeder->run(); // idempotent

        $articles = Article::query()->where('slug', QueenMotherRemembranceArticleSeeder::SLUG)->get();
        $this->assertCount(1, $articles);

        $article = $articles->first();
        $this->assertSame(
            '2026-12-16 09:49:00',
            $article->published_at?->copy()->timezone('Asia/Bangkok')->format('Y-m-d H:i:s')
        );
        $this->assertTrue((bool) $article->is_auto_post);
        $this->assertTrue((bool) $article->is_auto_line_broadcast);
        $this->assertNotEmpty($article->fb_post_message);
        $this->assertCount(2, $article->line_broadcast_bubbles ?? []);

        Storage::disk('public')->assertExists(QueenMotherRemembranceArticleSeeder::COVER_LANDSCAPE_PATH);
        Storage::disk('public')->assertExists(QueenMotherRemembranceArticleSeeder::COVER_SQUARE_PATH);

        $messages = app(LineNotifier::class)->buildArticleBroadcastMessages($article);
        $this->assertCount(2, $messages);
        $this->assertSame('image', $messages[0]['type'] ?? null);
        $this->assertSame('text', $messages[1]['type'] ?? null);
        $this->assertStringContainsString('สถิตในดวงใจตราบนิจนิรันดร์', (string) ($messages[1]['text'] ?? ''));
    }
}
