<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_topics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('exam_topics')->nullOnDelete();
            $table->string('slug')->unique();
            $table->jsonb('name');
            $table->jsonb('description')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_topic_skill', function (Blueprint $table): void {
            $table->foreignId('exam_topic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['exam_topic_id', 'skill_id']);
        });

        Schema::create('requirement_exam_topic', function (Blueprint $table): void {
            $table->foreignId('requirement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['requirement_id', 'exam_topic_id']);
        });

        Schema::create('question_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('url')->nullable();
            $table->string('license')->nullable();
            $table->text('license_url')->nullable();
            $table->text('attribution_text')->nullable();
            $table->boolean('redistributable')->default(false);
            $table->boolean('allows_derivatives')->default(false);
            $table->string('pinned_commit')->nullable();
            $table->timestamp('last_imported_at')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('bank_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_ref')->nullable();
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->string('type');
            $table->string('language', 5)->default('en');
            $table->longText('prompt');
            $table->jsonb('options')->nullable();
            $table->jsonb('correct_answer')->nullable();
            $table->longText('reference_answer')->nullable();
            $table->jsonb('key_points')->nullable();
            $table->longText('explanation')->nullable();
            $table->jsonb('references')->nullable();
            $table->string('answer_origin')->default('none');
            $table->string('status')->default('active');
            $table->string('content_hash', 64)->unique();
            $table->unsignedInteger('times_reported')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['difficulty', 'type', 'status']);
        });

        Schema::create('bank_question_exam_topic', function (Blueprint $table): void {
            $table->foreignId('bank_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['bank_question_id', 'exam_topic_id']);
        });

        Schema::create('question_annotations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_question_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->longText('content');
            $table->string('language', 5);
            $table->foreignId('ai_run_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('verified_by_user')->default(false);
            $table->timestamps();
        });

        Schema::create('exam_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('mode');
            $table->jsonb('topics')->nullable();
            $table->unsignedTinyInteger('difficulty_min')->default(1);
            $table->unsignedTinyInteger('difficulty_max')->default(4);
            $table->string('language', 5)->default('en');
            $table->unsignedInteger('question_count')->default(0);
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->jsonb('estimated_levels')->nullable();
            $table->boolean('ai_used')->default(false);
            $table->timestamps();
        });

        Schema::create('exam_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_question_id')->constrained()->cascadeOnDelete();
            $table->longText('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->string('self_grade')->nullable();
            $table->decimal('ai_score', 4, 2)->nullable();
            $table->jsonb('rubric_breakdown')->nullable();
            $table->jsonb('covered_points')->nullable();
            $table->jsonb('missing_points')->nullable();
            $table->jsonb('misconceptions')->nullable();
            $table->jsonb('follow_ups')->nullable();
            $table->unsignedInteger('time_spent_seconds')->nullable();
            $table->unsignedTinyInteger('difficulty_at_time')->default(2);
            $table->timestamps();
            $table->unique(['exam_session_id', 'bank_question_id']);
        });

        Schema::create('topic_mastery', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_topic_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->default(0);
            $table->unsignedTinyInteger('estimated_level')->default(1);
            $table->decimal('confidence', 4, 3)->default(0);
            $table->unsignedInteger('evidence_count')->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->unique(['user_id', 'exam_topic_id']);
        });

        Schema::create('topic_mastery_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_topic_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->unsignedTinyInteger('estimated_level');
            $table->timestamp('captured_at');
            $table->index(['user_id', 'exam_topic_id', 'captured_at']);
        });

        Schema::create('review_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_question_id')->constrained()->cascadeOnDelete();
            $table->decimal('ease_factor', 4, 2)->default(2.5);
            $table->unsignedInteger('interval_days')->default(0);
            $table->unsignedInteger('repetitions')->default(0);
            $table->decimal('stability', 8, 2)->default(0);
            $table->decimal('difficulty', 4, 2)->default(5);
            $table->timestamp('due_at')->nullable();
            $table->unsignedInteger('lapses')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'bank_question_id']);
        });

        Schema::create('question_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_question_id')->constrained()->cascadeOnDelete();
            $table->string('reason');
            $table->text('note')->nullable();
            $table->string('status')->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_reports');
        Schema::dropIfExists('review_cards');
        Schema::dropIfExists('topic_mastery_snapshots');
        Schema::dropIfExists('topic_mastery');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_sessions');
        Schema::dropIfExists('question_annotations');
        Schema::dropIfExists('bank_question_exam_topic');
        Schema::dropIfExists('bank_questions');
        Schema::dropIfExists('question_sources');
        Schema::dropIfExists('requirement_exam_topic');
        Schema::dropIfExists('exam_topic_skill');
        Schema::dropIfExists('exam_topics');
    }
};
