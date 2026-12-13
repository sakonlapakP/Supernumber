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

        Schema::table('articles', function (Blueprint $table): void {
            if (! Schema::hasColumn('articles', 'layout_type')) {
                $table->string('layout_type', 32)->default('standard')->after('slug');
            }

            if (! Schema::hasColumn('articles', 'card_sections')) {
                $table->json('card_sections')->nullable()->after('content');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        Schema::table('articles', function (Blueprint $table): void {
            $columns = [];
            if (Schema::hasColumn('articles', 'card_sections')) {
                $columns[] = 'card_sections';
            }
            if (Schema::hasColumn('articles', 'layout_type')) {
                $columns[] = 'layout_type';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
