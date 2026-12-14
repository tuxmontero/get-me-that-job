<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->foreignId('ai_run_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('summary')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->string('status')->default('proposed');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('research_sources', function (Blueprint $table): void {
            $table->id();
            $table->text('url');
            $table->string('title')->nullable();
            $table->string('publisher')->nullable();
            $table->timestamp('retrieved_at')->nullable();
            $table->text('snippet')->nullable();
            $table->timestamps();
            $table->index('url');
        });

        Schema::create('research_findings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('research_report_id')->constrained()->cascadeOnDelete();
            $table->text('statement');
            $table->string('category')->nullable();
            $table->string('confidence')->default('low');
            $table->string('user_verdict')->default('pending');
            $table->text('user_note')->nullable();
            $table->unsignedTinyInteger('relevance')->default(3);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['research_report_id', 'user_verdict']);
        });

        Schema::create('research_finding_research_source', function (Blueprint $table): void {
            $table->foreignId('research_finding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('research_source_id')->constrained()->cascadeOnDelete();
            $table->primary(['research_finding_id', 'research_source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_finding_research_source');
        Schema::dropIfExists('research_findings');
        Schema::dropIfExists('research_sources');
        Schema::dropIfExists('research_reports');
    }
};
