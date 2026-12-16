<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('article_plans')
            ->where('publish_date', '2026-12-16')
            ->where('is_lottery', true)
            ->update([
                'publish_date' => '2026-12-17',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('article_plans')
            ->where('publish_date', '2026-12-17')
            ->where('is_lottery', true)
            ->update([
                'publish_date' => '2026-12-16',
                'updated_at' => now(),
            ]);
    }
};
