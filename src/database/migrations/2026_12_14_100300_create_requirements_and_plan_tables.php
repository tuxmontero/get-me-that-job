<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('description');
            $table->string('type')->default('must_have');
            $table->string('origin')->default('job_description');
            $table->text('evidence_quote')->nullable();
            $table->unsignedTinyInteger('target_level')->default(2);
            $table->decimal('weight', 5, 2)->default(1);
            $table->string('status')->default('proposed');
            $table->unsignedTinyInteger('current_level')->nullable();
            $table->string('current_level_source')->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['target_id', 'status']);
        });

        Schema::create('gaps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('requirement_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('current_level')->default(0);
            $table->unsignedTinyInteger('target_level')->default(0);
            $table->decimal('gap_score', 8, 2)->default(0);
            $table->unsignedInteger('priority_rank')->default(1);
            $table->string('strategy')->default('learn');
            $table->decimal('estimated_hours', 7, 2)->nullable();
            $table->boolean('accepted_risk')->default(false);
            $table->timestamps();
        });

        Schema::create('prep_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('draft');
            $table->decimal('weekly_hours', 5, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('target_ready_date')->nullable();
            $table->jsonb('focus')->nullable();
            $table->jsonb('snapshot')->nullable();
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['target_id', 'version']);
        });

        Schema::create('plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prep_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->jsonb('snapshot');
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['prep_plan_id', 'version']);
        });

        Schema::create('prep_phases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prep_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('order')->default(1);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->longText('focus')->nullable();
            $table->jsonb('exit_criteria')->nullable();
            $table->timestamps();
        });

        Schema::create('prep_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prep_phase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('requirement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('gap_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('title');
            $table->longText('description')->nullable();
            $table->decimal('estimated_hours', 7, 2)->nullable();
            $table->decimal('actual_hours', 7, 2)->nullable();
            $table->date('due_date')->nullable();
            $table->string('status')->default('proposed');
            $table->string('source')->default('user');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['prep_phase_id', 'status']);
        });

        Schema::create('resources', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('url');
            $table->string('type');
            $table->decimal('cost', 8, 2)->nullable();
            $table->decimal('estimated_hours', 6, 2)->nullable();
            $table->string('language', 5)->nullable();
            $table->string('link_status')->default('unchecked');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('prep_task_resource', function (Blueprint $table): void {
            $table->foreignId('prep_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->primary(['prep_task_id', 'resource_id']);
        });

        Schema::create('portfolio_projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->text('repo_url')->nullable();
            $table->text('demo_url')->nullable();
            $table->longText('write_up')->nullable();
            $table->string('status')->default('idea');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('portfolio_project_requirement', function (Blueprint $table): void {
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requirement_id')->constrained()->cascadeOnDelete();
            $table->primary(['portfolio_project_id', 'requirement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_project_requirement');
        Schema::dropIfExists('portfolio_projects');
        Schema::dropIfExists('prep_task_resource');
        Schema::dropIfExists('resources');
        Schema::dropIfExists('prep_tasks');
        Schema::dropIfExists('prep_phases');
        Schema::dropIfExists('plan_versions');
        Schema::dropIfExists('prep_plans');
        Schema::dropIfExists('gaps');
        Schema::dropIfExists('requirements');
    }
};
