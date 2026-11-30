<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensure articles.content_updated_at is a TIMESTAMP column on environments
 * where the earlier 2026_07_06_120000 migration was skipped or overwritten
 * by a database restore. Safe and idempotent on both MySQL and SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        if (! Schema::hasColumn('articles', 'content_updated_at')) {
            Schema::table('articles', function (Blueprint $table): void {
                $table->timestamp('content_updated_at')->nullable()->after('published_at');
                $table->index('content_updated_at');
            });

            return;
        }

        $columnType = $this->resolveColumnType();

        if (str_starts_with($columnType, 'timestamp') || str_starts_with($columnType, 'datetime')) {
            return;
        }

        if (Schema::hasColumn('articles', 'content_updated_at_new')) {
            Schema::table('articles', function (Blueprint $table): void {
                $table->dropColumn('content_updated_at_new');
            });
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->timestamp('content_updated_at_new')->nullable()->after('content_updated_at');
        });

        DB::table('articles')
            ->whereNotNull('content_updated_at')
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $converted = $this->normalizeTimestampValue($row->content_updated_at);

                    if ($converted !== null) {
                        DB::table('articles')
                            ->where('id', $row->id)
                            ->update(['content_updated_at_new' => $converted]);
                    }
                }
            });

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
        // Intentionally no-op: reverting to bigInteger would break Article datetime writes.
    }

    private function resolveColumnType(): string
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $column = DB::selectOne("SHOW COLUMNS FROM `articles` LIKE 'content_updated_at'");
            if ($column && isset($column->Type)) {
                return strtolower((string) $column->Type);
            }
        }

        return strtolower((string) Schema::getColumnType('articles', 'content_updated_at'));
    }

    private function normalizeTimestampValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        $timezone = config('app.timezone', 'Asia/Bangkok');

        if (is_numeric($trimmed)) {
            $timestamp = (int) $trimmed;

            if ($timestamp > 9999999999) {
                $timestamp = (int) floor($timestamp / 1000);
            }

            if ($timestamp < 1 || $timestamp > 2147483647) {
                return null;
            }

            return Carbon::createFromTimestamp($timestamp, 'UTC')
                ->timezone($timezone)
                ->format('Y-m-d H:i:s');
        }

        try {
            $parsed = Carbon::parse($trimmed, $timezone);
            $timestamp = $parsed->getTimestamp();

            if ($timestamp < 1 || $timestamp > 2147483647) {
                return null;
            }

            return $parsed->timezone($timezone)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
};
