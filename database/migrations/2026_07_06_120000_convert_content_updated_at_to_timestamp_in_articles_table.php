<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * articles.content_updated_at was a bigInteger holding a Unix timestamp while
 * published_at / created_at are datetime columns. MySQL resolves
 * COALESCE(content_updated_at, published_at) over mixed types as a string
 * comparison, so '2026-...' always sorted above '17xxxxxxxx' and recently
 * edited articles sank to the bottom of the public /articles listing.
 * Convert the column to a timestamp so the types match.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->timestamp('content_updated_at_new')->nullable()->after('content_updated_at');
        });

        // Convert row-by-row in PHP so the epoch → wall-clock conversion uses the
        // app timezone regardless of the DB session timezone (UNIX_TIMESTAMP /
        // FROM_UNIXTIME depend on it) and works on both MySQL and SQLite.
        DB::table('articles')
            ->whereNotNull('content_updated_at')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $value = $row->content_updated_at;

                    $converted = is_numeric($value)
                        ? Carbon::createFromTimestamp((int) $value, 'UTC')
                            ->timezone(config('app.timezone', 'Asia/Bangkok'))
                            ->format('Y-m-d H:i:s')
                        : (string) $value;

                    DB::table('articles')
                        ->where('id', $row->id)
                        ->update(['content_updated_at_new' => $converted]);
                }
            });

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex(['content_updated_at']);
            $table->dropColumn('content_updated_at');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->timestamp('content_updated_at')->nullable()->after('published_at');
        });

        DB::statement('UPDATE articles SET content_updated_at = content_updated_at_new');

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('content_updated_at_new');
            $table->index('content_updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->bigInteger('content_updated_at_old')->nullable()->after('content_updated_at');
        });

        DB::table('articles')
            ->whereNotNull('content_updated_at')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $timestamp = Carbon::parse(
                        (string) $row->content_updated_at,
                        config('app.timezone', 'Asia/Bangkok')
                    )->getTimestamp();

                    DB::table('articles')
                        ->where('id', $row->id)
                        ->update(['content_updated_at_old' => $timestamp]);
                }
            });

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropIndex(['content_updated_at']);
            $table->dropColumn('content_updated_at');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->bigInteger('content_updated_at')->nullable()->after('published_at');
        });

        DB::statement('UPDATE articles SET content_updated_at = content_updated_at_old');

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('content_updated_at_old');
            $table->index('content_updated_at');
        });
    }
};
