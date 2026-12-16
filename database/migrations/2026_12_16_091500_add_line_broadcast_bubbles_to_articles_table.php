<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles') || Schema::hasColumn('articles', 'line_broadcast_bubbles')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->json('line_broadcast_bubbles')->nullable()->after('line_broadcast_message');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles') || ! Schema::hasColumn('articles', 'line_broadcast_bubbles')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('line_broadcast_bubbles');
        });
    }
};
