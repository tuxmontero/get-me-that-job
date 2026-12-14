<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('decks')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('exam_topic_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->jsonb('settings')->nullable();
            $table->string('source')->default('user');
            $table->string('license')->nullable();
            $table->boolean('redistributable')->default(false);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'archived_at']);
        });

        Schema::create('flashcards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_flashcard_id')->nullable()->constrained('flashcards')->nullOnDelete();
            $table->string('type')->default('basic');
            $table->longText('front');
            $table->longText('back');
            $table->longText('extra')->nullable();
            $table->jsonb('media')->nullable();
            $table->jsonb('tags')->nullable();
            $table->string('language', 5)->default('en');
            $table->string('origin')->default('user');
            $table->string('status')->default('active');
            $table->string('flag')->nullable();
            $table->string('cloze_key')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['deck_id', 'status']);
        });

        Schema::create('study_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->jsonb('decks')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('cards_seen')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamps();
        });

        Schema::create('fsrs_parameter_sets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deck_id')->nullable()->constrained()->cascadeOnDelete();
            $table->jsonb('parameters');
            $table->string('source')->default('default');
            $table->decimal('log_loss_before', 8, 6)->nullable();
            $table->decimal('log_loss_after', 8, 6)->nullable();
            $table->decimal('rmse_before', 8, 6)->nullable();
            $table->decimal('rmse_after', 8, 6)->nullable();
            $table->unsignedInteger('reviews_used')->default(0);
            $table->boolean('active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fsrs_parameter_sets');
        Schema::dropIfExists('study_sessions');
        Schema::dropIfExists('flashcards');
        Schema::dropIfExists('decks');
    }
};
