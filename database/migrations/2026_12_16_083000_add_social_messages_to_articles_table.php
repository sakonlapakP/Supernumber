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

        $addFbPostMessage = ! Schema::hasColumn('articles', 'fb_post_message');
        $addLineBroadcastMessage = ! Schema::hasColumn('articles', 'line_broadcast_message');

        if (! $addFbPostMessage && ! $addLineBroadcastMessage) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) use ($addFbPostMessage, $addLineBroadcastMessage): void {
            if ($addFbPostMessage) {
                $table->text('fb_post_message')->nullable()->after('excerpt');
            }

            if ($addLineBroadcastMessage) {
                $table->text('line_broadcast_message')->nullable()->after('fb_post_message');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        $dropColumns = [];
        if (Schema::hasColumn('articles', 'fb_post_message')) {
            $dropColumns[] = 'fb_post_message';
        }
        if (Schema::hasColumn('articles', 'line_broadcast_message')) {
            $dropColumns[] = 'line_broadcast_message';
        }

        if ($dropColumns === []) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) use ($dropColumns): void {
            $table->dropColumn($dropColumns);
        });
    }
};
