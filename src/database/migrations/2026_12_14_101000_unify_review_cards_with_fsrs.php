<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_cards', function (Blueprint $table): void {
            $table->decimal('stability', 10, 4)->nullable()->change();
            $table->decimal('difficulty', 6, 4)->nullable()->change();
            $table->string('reviewable_type')->nullable()->after('user_id');
            $table->unsignedBigInteger('reviewable_id')->nullable()->after('reviewable_type');
            $table->string('state')->default('new')->after('reviewable_id');
            $table->unsignedInteger('step')->nullable()->after('state');
            $table->integer('reps')->default(0)->after('step');
            $table->timestamp('last_review_at')->nullable()->after('due_at');
            $table->timestamp('buried_until')->nullable()->after('last_review_at');
        });

        foreach (DB::table('review_cards')->orderBy('id')->get() as $card) {
            DB::table('review_cards')->where('id', $card->id)->update([
                'reviewable_type' => 'bank_question',
                'reviewable_id' => $card->bank_question_id,
                'state' => $card->last_reviewed_at !== null ? 'review' : 'new',
                'step' => 0,
                'reps' => $card->repetitions ?? 0,
                'last_review_at' => $card->last_reviewed_at,
                'updated_at' => now(),
            ]);
        }

        Schema::table('review_cards', function (Blueprint $table): void {
            $table->dropUnique('review_cards_user_id_bank_question_id_unique');
            $table->dropConstrainedForeignId('bank_question_id');
            $table->dropColumn(['ease_factor', 'interval_days', 'repetitions', 'last_reviewed_at']);
            $table->unique(['user_id', 'reviewable_type', 'reviewable_id'], 'review_cards_user_reviewable_unique');
        });

        Schema::create('review_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_card_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('state_before');
            $table->string('state_after');
            $table->decimal('stability_before', 10, 4)->nullable();
            $table->decimal('stability_after', 10, 4)->nullable();
            $table->decimal('difficulty_before', 6, 4)->nullable();
            $table->decimal('difficulty_after', 6, 4)->nullable();
            $table->unsignedInteger('elapsed_days')->default(0);
            $table->unsignedInteger('scheduled_days')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('reviewed_at');
            $table->unsignedBigInteger('session_id')->nullable()->index();
            $table->timestamp('created_at')->nullable();
            $table->index(['review_card_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_logs');

        Schema::table('review_cards', function (Blueprint $table): void {
            $table->dropUnique('review_cards_user_reviewable_unique');
            $table->foreignId('bank_question_id')->nullable()->after('user_id');
            $table->decimal('ease_factor', 4, 2)->default(2.5);
            $table->unsignedInteger('interval_days')->default(0);
            $table->unsignedInteger('repetitions')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->dropColumn(['reviewable_type', 'reviewable_id', 'state', 'step', 'reps', 'last_review_at', 'buried_until']);
        });
    }
};
