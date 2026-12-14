<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline')->nullable();
            $table->longText('summary')->nullable();
            $table->decimal('years_experience', 4, 1)->nullable();
            $table->string('current_role')->nullable();
            $table->string('location')->nullable();
            $table->string('work_authorization')->nullable();
            $table->jsonb('links')->nullable();
            $table->decimal('weekly_hours_available', 5, 2)->nullable();
            $table->jsonb('preferred_study_days')->nullable();
            $table->jsonb('languages')->nullable();
            $table->longText('cv_text')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('candidate_cvs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->longText('extracted_text')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['candidate_profile_id', 'version']);
        });

        Schema::create('profile_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->string('company');
            $table->string('role');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->longText('description')->nullable();
            $table->longText('achievements')->nullable();
            $table->jsonb('technologies')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->jsonb('name');
            $table->string('category');
            $table->foreignId('parent_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->jsonb('aliases')->nullable();
            $table->timestamps();
        });

        Schema::create('user_skills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level')->default(0);
            $table->text('evidence')->nullable();
            $table->date('last_assessed_on')->nullable();
            $table->string('source')->default('self');
            $table->timestamps();
            $table->unique(['user_id', 'skill_id']);
        });

        Schema::create('user_skill_levels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->text('evidence')->nullable();
            $table->string('source')->default('self');
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_skill_levels');
        Schema::dropIfExists('user_skills');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('profile_experiences');
        Schema::dropIfExists('candidate_cvs');
        Schema::dropIfExists('candidate_profiles');
    }
};
