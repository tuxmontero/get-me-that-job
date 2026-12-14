<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('targets', function (Blueprint $table): void {
            $table->timestamp('closed_at')->nullable();
            $table->jsonb('retrospective')->nullable();
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->date('follow_up_sent_on')->nullable();
        });

        Schema::table('contacts', function (Blueprint $table): void {
            $table->string('next_action')->nullable();
            $table->date('next_action_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('targets', function (Blueprint $table): void {
            $table->dropColumn(['closed_at', 'retrospective']);
        });

        Schema::table('applications', function (Blueprint $table): void {
            $table->dropColumn('follow_up_sent_on');
        });

        Schema::table('contacts', function (Blueprint $table): void {
            $table->dropColumn(['next_action', 'next_action_on']);
        });
    }
};
