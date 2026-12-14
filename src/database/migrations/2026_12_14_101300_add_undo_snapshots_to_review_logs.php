<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_logs', function (Blueprint $table): void {
            $table->unsignedInteger('step_before')->nullable()->after('state_after');
            $table->unsignedInteger('reps_before')->default(0)->after('step_before');
            $table->unsignedInteger('lapses_before')->default(0)->after('reps_before');
            $table->timestamp('due_at_before')->nullable()->after('lapses_before');
            $table->timestamp('last_review_at_before')->nullable()->after('due_at_before');
        });
    }

    public function down(): void
    {
        Schema::table('review_logs', function (Blueprint $table): void {
            $table->dropColumn(['step_before', 'reps_before', 'lapses_before', 'due_at_before', 'last_review_at_before']);
        });
    }
};
