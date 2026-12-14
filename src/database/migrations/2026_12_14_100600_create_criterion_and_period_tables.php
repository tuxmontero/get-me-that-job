<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('success_criteria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('evaluable_type');
            $table->unsignedBigInteger('evaluable_id');
            $table->string('template_key')->nullable();
            $table->string('type');
            $table->longText('description');
            $table->boolean('is_mandatory')->default(false);
            $table->decimal('weight', 5, 2)->default(1);
            $table->decimal('target_value', 14, 4)->nullable();
            $table->decimal('partial_value', 14, 4)->nullable();
            $table->string('comparison')->default('gte');
            $table->string('unit')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->jsonb('count_query')->nullable();
            $table->jsonb('settings')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->string('result')->default('pending');
            $table->decimal('measured_value', 14, 4)->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->longText('evaluation_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['evaluable_type', 'evaluable_id']);
            $table->index(['user_id', 'target_id']);
            $table->unique(['evaluable_type', 'evaluable_id', 'template_key']);
        });

        Schema::create('criterion_evidence', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('success_criterion_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->longText('value');
            $table->foreignId('confirmed_by')->nullable()->constrained('contacts')->nullOnDelete();
            $table->timestamp('attached_at')->nullable();
            $table->timestamps();
        });

        Schema::create('criterion_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('success_criterion_id')->constrained()->cascadeOnDelete();
            $table->jsonb('before');
            $table->jsonb('after');
            $table->longText('reason');
            $table->timestamp('revised_at')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('log_date');
            $table->decimal('hours_spent', 5, 2)->default(0);
            $table->longText('learned')->nullable();
            $table->longText('blockers')->nullable();
            $table->unsignedTinyInteger('energy')->nullable();
            $table->boolean('is_rest_day')->default(false);
            $table->jsonb('tags')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'log_date']);
        });

        Schema::create('daily_commitments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('prep_task_id')->nullable()->constrained()->nullOnDelete();
            $table->date('commit_date');
            $table->string('title');
            $table->unsignedInteger('order')->default(1);
            $table->decimal('weight', 5, 2)->default(1);
            $table->timestamp('locked_at')->nullable();
            $table->string('template_key')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'commit_date', 'order']);
        });

        Schema::create('weekly_objectives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('prep_phase_id')->nullable()->constrained()->nullOnDelete();
            $table->date('week_start');
            $table->string('title');
            $table->unsignedInteger('order')->default(1);
            $table->decimal('weight', 5, 2)->default(1);
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'week_start', 'order']);
        });

        Schema::create('weekly_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->longText('summary')->nullable();
            $table->longText('what_worked')->nullable();
            $table->longText('what_didnt')->nullable();
            $table->jsonb('cause_analysis')->nullable();
            $table->longText('adjustments')->nullable();
            $table->jsonb('next_week_top3')->nullable();
            $table->boolean('replan_triggered')->default(false);
            $table->foreignId('plan_version_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'week_start']);
        });

        Schema::create('phase_gates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prep_phase_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->default('open');
            $table->string('outcome')->nullable();
            $table->date('reviewed_on')->nullable();
            $table->longText('review_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('period_verdicts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('period_type');
            $table->string('period_key');
            $table->decimal('score', 5, 4)->default(0);
            $table->string('verdict');
            $table->jsonb('breakdown')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->string('closed_by')->nullable();
            $table->boolean('is_override')->default(false);
            $table->longText('override_reason')->nullable();
            $table->boolean('had_moved_goalposts')->default(false);
            $table->unsignedInteger('reopened_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'target_id', 'period_type', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_verdicts');
        Schema::dropIfExists('phase_gates');
        Schema::dropIfExists('weekly_reviews');
        Schema::dropIfExists('weekly_objectives');
        Schema::dropIfExists('daily_commitments');
        Schema::dropIfExists('daily_logs');
        Schema::dropIfExists('criterion_revisions');
        Schema::dropIfExists('criterion_evidence');
        Schema::dropIfExists('success_criteria');
    }
};
