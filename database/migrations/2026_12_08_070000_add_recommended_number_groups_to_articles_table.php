<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('articles') || Schema::hasColumn('articles', 'recommended_number_groups')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->json('recommended_number_groups')->nullable()->after('lsi_keywords');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles') || ! Schema::hasColumn('articles', 'recommended_number_groups')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('recommended_number_groups');
        });
    }
};
