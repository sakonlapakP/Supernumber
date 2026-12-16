<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles') || Schema::hasColumn('articles', 'fb_post_type')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->string('fb_post_type', 20)->default('link')->after('fb_post_message');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles') || ! Schema::hasColumn('articles', 'fb_post_type')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('fb_post_type');
        });
    }
};
