<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('api_key')->nullable();
            $table->string('model_investigation')->nullable();
            $table->string('model_planning')->nullable();
            $table->string('model_fast')->nullable();
            $table->boolean('web_search_enabled')->default(true);
            $table->unsignedTinyInteger('web_search_max_results')->default(5);
            $table->string('web_search_engine')->default('auto');
            $table->jsonb('web_search_include_domains')->nullable();
            $table->jsonb('web_search_exclude_domains')->nullable();
            $table->boolean('provider_privacy_only')->default(true);
            $table->decimal('monthly_budget_usd', 8, 2)->nullable();
            $table->string('output_locale', 5)->nullable();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('target_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('task');
            $table->string('model')->nullable();
            $table->string('prompt_version')->nullable();
            $table->string('input_hash', 64)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->jsonb('web_results')->nullable();
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->string('status')->default('queued');
            $table->text('error')->nullable();
            $table->jsonb('response')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'task', 'input_hash']);
            $table->index(['target_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('ai_settings');
    }
};
