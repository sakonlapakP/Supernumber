<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        $addIgPostMessage = ! Schema::hasColumn('articles', 'ig_post_message');
        $addIsAutoIgPost = ! Schema::hasColumn('articles', 'is_auto_ig_post');
        $addIgPostedAt = ! Schema::hasColumn('articles', 'ig_posted_at');

        if (! $addIgPostMessage && ! $addIsAutoIgPost && ! $addIgPostedAt) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) use ($addIgPostMessage, $addIsAutoIgPost, $addIgPostedAt): void {
            if ($addIgPostMessage) {
                $after = Schema::hasColumn('articles', 'line_broadcast_message') ? 'line_broadcast_message' : 'excerpt';
                $table->text('ig_post_message')->nullable()->after($after);
            }

            if ($addIsAutoIgPost) {
                $after = Schema::hasColumn('articles', 'is_auto_line_broadcast') ? 'is_auto_line_broadcast' : 'is_auto_post';
                $table->boolean('is_auto_ig_post')->default(false)->after($after);
            }

            if ($addIgPostedAt) {
                $after = Schema::hasColumn('articles', 'notified_at') ? 'notified_at' : 'published_at';
                $table->timestamp('ig_posted_at')->nullable()->after($after);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        $dropColumns = [];
        foreach (['ig_post_message', 'is_auto_ig_post', 'ig_posted_at'] as $column) {
            if (Schema::hasColumn('articles', $column)) {
                $dropColumns[] = $column;
            }
        }

        if ($dropColumns === []) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) use ($dropColumns): void {
            $table->dropColumn($dropColumns);
        });
    }
};
