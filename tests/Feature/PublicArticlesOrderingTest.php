<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    public function test_ensure_content_updated_at_migration_converts_bigint_and_is_idempotent(): void
    {
        // Simulate a production table whose content_updated_at is still bigInteger.
        foreach (Schema::getIndexes('articles') as $index) {
            if (in_array('content_updated_at', $index['columns'] ?? [], true)) {
                Schema::table('articles', function (Blueprint $table) use ($index): void {
                    $table->dropIndex($index['name']);
                });
            }
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('content_updated_at');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->bigInteger('content_updated_at')->nullable()->after('published_at');
            $table->index('content_updated_at');
        });

        $validEpoch = Carbon::create(2026, 11, 16, 16, 30, 0, 'Asia/Bangkok')->getTimestamp();

        $idValid = DB::table('articles')->insertGetId([
            'title' => 'Valid Epoch Article',
            'slug' => 'valid-epoch-article',
            'content' => '<p>Body</p>',
            'is_published' => true,
            'published_at' => '2026-11-16 16:00:00',
            'content_updated_at' => $validEpoch,
            'created_at' => '2026-11-16 16:00:00',
            'updated_at' => '2026-11-16 16:00:00',
        ]);

        $idZero = DB::table('articles')->insertGetId([
            'title' => 'Zero Epoch Article',
            'slug' => 'zero-epoch-article',
            'content' => '<p>Body</p>',
            'is_published' => true,
            'published_at' => '2026-11-16 16:00:00',
            'content_updated_at' => 0,
            'created_at' => '2026-11-16 16:00:00',
            'updated_at' => '2026-11-16 16:00:00',
        ]);

        $migration = require database_path('migrations/2026_11_30_120000_ensure_content_updated_at_is_timestamp_in_articles_table.php');
        $migration->up();

        $columnType = strtolower((string) Schema::getColumnType('articles', 'content_updated_at'));
        $this->assertTrue(
            str_starts_with($columnType, 'timestamp') || str_starts_with($columnType, 'datetime'),
            "Expected timestamp/datetime column, got: {$columnType}"
        );

        $this->assertSame(
            '2026-11-16 16:30:00',
            DB::table('articles')->where('id', $idValid)->value('content_updated_at')
        );
        $this->assertNull(
            DB::table('articles')->where('id', $idZero)->value('content_updated_at')
        );

        // Running a second time must be a safe no-op.
        $migration->up();

        $this->assertSame(
            '2026-11-16 16:30:00',
            DB::table('articles')->where('id', $idValid)->value('content_updated_at')
        );
    }

    public function test_admin_utils_migrate_shows_migrate_output_and_column_type(): void
    {
        $manager = User::factory()->create([
            'username' => 'manager-migrate-check',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $response = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $manager->id,
            ])
            ->get('/admin/utils/migrate');

        $response->assertOk();
        $response->assertSee('=== migrate ===', false);
        $response->assertSee('articles.content_updated_at:', false);
    }
}
