<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->string('status', 24)->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->boolean('is_auto_post')->default(true);
            $table->string('change_note', 255)->nullable();

            $table->string('layout_type', 32)->default('standard');
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->json('card_sections')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('cover_image_landscape_path')->nullable();
            $table->string('cover_image_square_path')->nullable();
            $table->json('image_guidelines')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('keywords')->nullable();
            $table->text('lsi_keywords')->nullable();
            $table->string('recommended_numbers_heading')->nullable();
            $table->json('recommended_number_groups')->nullable();

            $table->json('snapshot_before')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'scheduled_at'], 'article_revisions_status_scheduled_idx');
            $table->index(['article_id', 'status'], 'article_revisions_article_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_revisions');
    }
};
