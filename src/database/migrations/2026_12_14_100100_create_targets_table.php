<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('company_name');
            $table->string('company_website')->nullable();
            $table->string('role_title');
            $table->string('role_family')->default('generic');
            $table->string('seniority')->nullable();
            $table->string('location')->nullable();
            $table->string('work_mode')->default('remote');
            $table->longText('job_posting_url')->nullable();
            $table->longText('job_description');
            $table->string('salary_range')->nullable();
            $table->string('source')->nullable();
            $table->string('referral_contact')->nullable();
            $table->string('process_language', 5)->default('en');
            $table->date('application_deadline')->nullable();
            $table->date('target_ready_date')->nullable();
            $table->unsignedTinyInteger('priority')->default(3);
            $table->string('status')->default('researching');
            $table->decimal('readiness_index', 5, 2)->nullable();
            $table->decimal('ai_budget_usd', 8, 2)->nullable();
            $table->string('template_key')->nullable();
            $table->longText('known_company_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('targets');
    }
};
