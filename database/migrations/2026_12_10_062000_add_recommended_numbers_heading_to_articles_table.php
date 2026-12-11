<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('articles', 'recommended_numbers_heading')) {
            Schema::table('articles', function (Blueprint $table): void {
                $table->string('recommended_numbers_heading', 255)
                    ->nullable()
                    ->after('lsi_keywords');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('articles', 'recommended_numbers_heading')) {
            Schema::table('articles', function (Blueprint $table): void {
                $table->dropColumn('recommended_numbers_heading');
            });
        }
    }
};
