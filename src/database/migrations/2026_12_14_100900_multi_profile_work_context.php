<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('active_profile_id')->nullable();
            $table->unsignedBigInteger('active_target_id')->nullable();
            $table->decimal('weekly_hours_available', 5, 2)->nullable();
        });

        Schema::table('candidate_profiles', function (Blueprint $table): void {
            $table->string('name')->nullable()->after('user_id');
            $table->string('role_family')->default('generic')->after('name');
            $table->string('default_language', 5)->default('es')->after('summary');
            $table->boolean('is_default')->default(false)->after('default_language');
            $table->timestamp('archived_at')->nullable();
            $table->string('color')->nullable();
            $table->string('icon')->nullable();
            $table->dropUnique('candidate_profiles_user_id_unique');
            $table->index(['user_id', 'is_default']);
        });

        Schema::table('targets', function (Blueprint $table): void {
            $table->foreignId('candidate_profile_id')->nullable()->after('user_id');
            $table->decimal('weekly_hours_allocation', 5, 2)->nullable()->after('weekly_hours');
        });

        Schema::table('profile_experiences', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->after('id');
        });

        $now = now();

        foreach (DB::table('candidate_profiles')->orderBy('id')->get() as $profile) {
            $firstTarget = DB::table('targets')->where('user_id', $profile->user_id)->orderBy('id')->first();

            DB::table('candidate_profiles')->where('id', $profile->id)->update([
                'name' => $profile->name ?: ($profile->headline ?: 'Perfil principal'),
                'role_family' => $firstTarget->role_family ?? 'generic',
                'is_default' => true,
                'updated_at' => $now,
            ]);

            DB::table('users')->where('id', $profile->user_id)->update([
                'active_profile_id' => $profile->id,
                'weekly_hours_available' => $profile->weekly_hours_available,
                'updated_at' => $now,
            ]);
        }

        $userIdsWithTargets = DB::table('targets')->select('user_id')->distinct()->pluck('user_id');

        foreach ($userIdsWithTargets as $userId) {
            $profile = DB::table('candidate_profiles')->where('user_id', $userId)->orderBy('id')->first();

            if ($profile === null) {
                $firstTarget = DB::table('targets')->where('user_id', $userId)->orderBy('id')->first();
                $profileId = DB::table('candidate_profiles')->insertGetId([
                    'user_id' => $userId,
                    'name' => 'Perfil principal',
                    'role_family' => $firstTarget->role_family ?? 'generic',
                    'headline' => null,
                    'summary' => null,
                    'default_language' => 'es',
                    'is_default' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $profile = (object) ['id' => $profileId, 'user_id' => $userId];
            }

            DB::table('users')->where('id', $userId)->update([
                'active_profile_id' => $profile->id,
                'updated_at' => $now,
            ]);
        }

        $defaultProfiles = DB::table('candidate_profiles')
            ->where('is_default', true)
            ->orderBy('id')
            ->get()
            ->keyBy('user_id');

        foreach (DB::table('targets')->orderBy('id')->get() as $target) {
            $profile = $defaultProfiles->get($target->user_id)
                ?? DB::table('candidate_profiles')->where('user_id', $target->user_id)->orderBy('id')->first();

            if ($profile !== null) {
                DB::table('targets')->where('id', $target->id)->update([
                    'candidate_profile_id' => $profile->id,
                    'weekly_hours_allocation' => $target->weekly_hours,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (DB::table('profile_experiences')->orderBy('id')->get() as $experience) {
            $userId = DB::table('candidate_profiles')->where('id', $experience->candidate_profile_id)->value('user_id');

            if ($userId !== null) {
                DB::table('profile_experiences')->where('id', $experience->id)->update(['user_id' => $userId]);
            }
        }

        Schema::table('profile_experiences', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('candidate_profile_id');
        });

        Schema::table('profile_experiences', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable(false)->change();
        });

        Schema::table('targets', function (Blueprint $table): void {
            $table->foreignId('candidate_profile_id')->nullable(false)->change();
            $table->foreign('candidate_profile_id')->references('id')->on('candidate_profiles')->cascadeOnDelete();
        });

        Schema::table('profile_experiences', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('active_profile_id')->references('id')->on('candidate_profiles')->nullOnDelete();
            $table->foreign('active_target_id')->references('id')->on('targets')->nullOnDelete();
        });

        Schema::create('candidate_profile_experience', function (Blueprint $table): void {
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_experience_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->default(1);
            $table->boolean('highlight')->default(false);
            $table->primary(['candidate_profile_id', 'profile_experience_id'], 'candidate_profile_experience_primary');
        });

        Schema::create('candidate_profile_story', function (Blueprint $table): void {
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->default(1);
            $table->boolean('highlight')->default(false);
            $table->primary(['candidate_profile_id', 'story_id'], 'candidate_profile_story_primary');
        });

        Schema::create('candidate_profile_portfolio_project', function (Blueprint $table): void {
            $table->foreignId('candidate_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->default(1);
            $table->boolean('highlight')->default(false);
            $table->primary(['candidate_profile_id', 'portfolio_project_id'], 'candidate_profile_project_primary');
        });

        Schema::create('prep_task_target', function (Blueprint $table): void {
            $table->foreignId('prep_task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->decimal('hours_shared', 6, 2)->nullable();
            $table->primary(['prep_task_id', 'target_id']);
        });

        Schema::create('period_verdict_target', function (Blueprint $table): void {
            $table->foreignId('period_verdict_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->decimal('weight', 5, 2)->default(1);
            $table->primary(['period_verdict_id', 'target_id']);
        });

        Schema::create('daily_commitment_target', function (Blueprint $table): void {
            $table->foreignId('daily_commitment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->primary(['daily_commitment_id', 'target_id']);
        });

        Schema::create('weekly_objective_target', function (Blueprint $table): void {
            $table->foreignId('weekly_objective_id')->constrained()->cascadeOnDelete();
            $table->foreignId('target_id')->constrained()->cascadeOnDelete();
            $table->primary(['weekly_objective_id', 'target_id']);
        });

        foreach (DB::table('candidate_profiles')->orderBy('id')->get() as $profile) {
            $experiences = DB::table('profile_experiences')->where('user_id', $profile->user_id)->orderBy('id')->pluck('id')->values();

            foreach ($experiences as $index => $experienceId) {
                DB::table('candidate_profile_experience')->insertOrIgnore([
                    'candidate_profile_id' => $profile->id,
                    'profile_experience_id' => $experienceId,
                    'order' => $index + 1,
                    'highlight' => true,
                ]);
            }

            $stories = DB::table('stories')->where('user_id', $profile->user_id)->orderBy('id')->pluck('id')->values();

            foreach ($stories as $index => $storyId) {
                DB::table('candidate_profile_story')->insertOrIgnore([
                    'candidate_profile_id' => $profile->id,
                    'story_id' => $storyId,
                    'order' => $index + 1,
                    'highlight' => true,
                ]);
            }

            $projects = DB::table('portfolio_projects')->where('user_id', $profile->user_id)->orderBy('id')->pluck('id')->values();

            foreach ($projects as $index => $projectId) {
                DB::table('candidate_profile_portfolio_project')->insertOrIgnore([
                    'candidate_profile_id' => $profile->id,
                    'portfolio_project_id' => $projectId,
                    'order' => $index + 1,
                    'highlight' => true,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_objective_target');
        Schema::dropIfExists('daily_commitment_target');
        Schema::dropIfExists('period_verdict_target');
        Schema::dropIfExists('prep_task_target');
        Schema::dropIfExists('candidate_profile_portfolio_project');
        Schema::dropIfExists('candidate_profile_story');
        Schema::dropIfExists('candidate_profile_experience');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['active_profile_id']);
            $table->dropForeign(['active_target_id']);
            $table->dropColumn(['active_profile_id', 'active_target_id', 'weekly_hours_available']);
        });

        Schema::table('targets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('candidate_profile_id');
            $table->dropColumn('weekly_hours_allocation');
        });

        Schema::table('profile_experiences', function (Blueprint $table): void {
            $table->foreignId('candidate_profile_id')->nullable()->after('id');
        });

        DB::statement('update profile_experiences set candidate_profile_id = (select id from candidate_profiles where candidate_profiles.user_id = profile_experiences.user_id limit 1)');

        Schema::table('profile_experiences', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('candidate_profiles', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'is_default']);
            $table->dropColumn(['name', 'role_family', 'default_language', 'is_default', 'archived_at', 'color', 'icon']);
            $table->unique('user_id');
        });
    }
};
