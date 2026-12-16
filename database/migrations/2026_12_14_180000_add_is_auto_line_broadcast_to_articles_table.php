<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles') || Schema::hasColumn('articles', 'is_auto_line_broadcast')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('is_auto_line_broadcast')->default(false)->after('is_auto_post');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles') || ! Schema::hasColumn('articles', 'is_auto_line_broadcast')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('is_auto_line_broadcast');
        });
    }
};
