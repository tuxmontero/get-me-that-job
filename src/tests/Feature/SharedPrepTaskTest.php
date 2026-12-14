<?php

use App\Models\CandidateProfile;
use App\Models\PrepPhase;
use App\Models\PrepPlan;
use App\Models\PrepTask;
use App\Models\Target;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shares one prep task between two targets and reflects completion in both', function (): void {
    $user = User::factory()->create();
    $profile = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'SRE',
        'role_family' => 'sre',
        'default_language' => 'es',
        'is_default' => true,
    ]);

    $first = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id]);
    $second = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id]);

    $plan = PrepPlan::factory()->create(['target_id' => $first->id, 'user_id' => $user->id]);
    $phase = PrepPhase::factory()->create(['prep_plan_id' => $plan->id]);
    $task = PrepTask::factory()->create([
        'prep_phase_id' => $phase->id,
        'user_id' => $user->id,
        'target_id' => $first->id,
        'title' => 'Practicar Kubernetes: workloads y troubleshooting',
        'estimated_hours' => 10,
    ]);

    $task->targets()->attach([
        $first->id => ['hours_shared' => 5],
        $second->id => ['hours_shared' => 5],
    ]);

    expect($task->targets()->count())->toBe(2)
        ->and($first->prepTasks()->count())->toBe(1)
        ->and($second->prepTasks()->count())->toBe(1)
        ->and((float) $task->targets()->first()->pivot->hours_shared)->toBe(5.0);

    $task->update(['status' => 'done']);

    expect($first->prepTasks()->first()?->status->value)->toBe('done')
        ->and($second->prepTasks()->first()?->status->value)->toBe('done');
});
