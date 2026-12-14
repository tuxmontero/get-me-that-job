<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('web_search_max_uses')->default(2)->after('web_search_engine');
            $table->boolean('provider_zdr')->default(false)->after('provider_privacy_only');
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status')->nullable();
        });

        Schema::table('ai_runs', function (Blueprint $table): void {
            $table->jsonb('payload')->nullable()->after('input_hash');
            $table->decimal('estimated_cost_usd', 10, 6)->default(0)->after('cost_usd');
            $table->boolean('cached')->default(false)->after('status');
            $table->foreignId('cache_source_id')->nullable()->after('cached')->constrained('ai_runs')->nullOnDelete();
            $table->boolean('used_web_search')->default(false)->after('web_results');
        });

        Schema::create('profile_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_run_id')->nullable()->constrained('ai_runs')->nullOnDelete();
            $table->string('kind');
            $table->jsonb('payload');
            $table->string('status')->default('proposed');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_suggestions');

        Schema::table('ai_runs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cache_source_id');
            $table->dropColumn(['payload', 'estimated_cost_usd', 'cached', 'used_web_search']);
        });

        Schema::table('ai_settings', function (Blueprint $table): void {
            $table->dropColumn(['web_search_max_uses', 'provider_zdr', 'last_tested_at', 'last_test_status']);
        });
    }
};
