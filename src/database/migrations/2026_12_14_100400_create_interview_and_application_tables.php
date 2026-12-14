<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_experience_id')->nullable()->constrained('profile_experiences')->nullOnDelete();
            $table->string('title');
            $table->longText('situation')->nullable();
            $table->longText('task')->nullable();
            $table->longText('action')->nullable();
            $table->longText('result')->nullable();
            $table->string('metric')->nullable();
            $table->unsignedTinyInteger('strength')->default(3);
            $table->jsonb('company_values')->nullable();
            $table->date('last_practiced_on')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('story_requirement', function (Blueprint $table): void {
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requirement_id')->constrained()->cascadeOnDelete();
            $table->primary(['story_id', 'requirement_id']);
        });

        Schema::create('story_skill', function (Blueprint $table): void {
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['story_id', 'skill_id']);
        });

        Schema::create('interview_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('requirement_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category');
            $table->longText('question');
            $table->jsonb('expected_points')->nullable();
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->string('source')->default('user');
            $table->string('language', 5)->default('en');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practice_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('interview_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->longText('answer');
            $table->decimal('ai_score', 4, 2)->nullable();
            $table->jsonb('rubric_breakdown')->nullable();
            $table->longText('feedback')->nullable();
            $table->jsonb('unsupported_claims')->nullable();
            $table->foreignId('ai_run_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mock_interviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('language', 5)->default('en');
            $table->unsignedInteger('duration_minutes')->default(20);
            $table->jsonb('transcript')->nullable();
            $table->jsonb('scorecard')->nullable();
            $table->jsonb('ai_run_ids')->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('applied_on')->nullable();
            $table->string('channel')->nullable();
            $table->foreignId('cv_version_id')->nullable()->constrained('candidate_cvs')->nullOnDelete();
            $table->longText('cover_letter')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('interview_rounds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('round_type');
            $table->timestamp('scheduled_at')->nullable();
            $table->jsonb('interviewers')->nullable();
            $table->jsonb('prep_checklist')->nullable();
            $table->jsonb('debrief')->nullable();
            $table->string('outcome')->nullable();
            $table->date('follow_up_sent_on')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('application_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('language', 5);
            $table->longText('content')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->jsonb('keyword_coverage')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['target_id', 'type', 'language', 'version']);
        });

        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('position')->nullable();
            $table->string('relationship')->nullable();
            $table->string('channel')->nullable();
            $table->date('last_interaction_on')->nullable();
            $table->longText('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('application_materials');
        Schema::dropIfExists('interview_rounds');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('mock_interviews');
        Schema::dropIfExists('practice_attempts');
        Schema::dropIfExists('interview_questions');
        Schema::dropIfExists('story_skill');
        Schema::dropIfExists('story_requirement');
        Schema::dropIfExists('stories');
    }
};
