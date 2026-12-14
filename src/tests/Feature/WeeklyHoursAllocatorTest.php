<?php

use App\Models\CandidateProfile;
use App\Models\Target;
use App\Models\User;
use App\Services\Planning\AllocationExceededException;
use App\Services\Planning\WeeklyHoursAllocator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function hoursFixture(): array
{
    $user = User::factory()->create(['weekly_hours_available' => 10]);
    $profile = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'SRE',
        'role_family' => 'sre',
        'is_default' => true,
    ]);

    $one = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id, 'weekly_hours_allocation' => 5]);
    $two = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id, 'weekly_hours_allocation' => 4]);
    $three = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id, 'weekly_hours_allocation' => 3]);

    return compact('user', 'profile', 'one', 'two', 'three');
}

it('detects an overallocation and blocks committing it', function (): void {
    $fixture = hoursFixture();
    $allocator = app(WeeklyHoursAllocator::class);

    $summary = $allocator->summary($fixture['user']);

    expect($summary['total'])->toBe(10.0)
        ->and($summary['allocated'])->toBe(12.0)
        ->and($summary['over'])->toBeTrue()
        ->and($summary['over_by'])->toBe(2.0);

    expect(fn () => $allocator->setAllocation($fixture['user'], $fixture['three'], 3))
        ->toThrow(AllocationExceededException::class);
});

it('releases hours when a target is paused and suggests redistribution', function (): void {
    $fixture = hoursFixture();
    $fixture['three']->update(['status' => 'on_hold']);

    $allocator = app(WeeklyHoursAllocator::class);
    $summary = $allocator->summary($fixture['user']);

    expect($summary['allocated'])->toBe(9.0)
        ->and($summary['remaining'])->toBe(1.0)
        ->and($summary['released'])->toHaveCount(1)
        ->and($summary['suggestion'])->toBe(0.5);

    $allocator->setAllocation($fixture['user'], $fixture['three'], 0);
    expect($fixture['three']->fresh()->weekly_hours_allocation)->toBe(0.0);
});

it('accepts a valid allocation after freeing hours', function (): void {
    $fixture = hoursFixture();
    $fixture['two']->update(['weekly_hours_allocation' => 2]);
    $fixture['three']->update(['weekly_hours_allocation' => 0]);

    app(WeeklyHoursAllocator::class)->setAllocation($fixture['user'], $fixture['three'], 3);

    expect($fixture['three']->fresh()->weekly_hours_allocation)->toBe(3.0);
});
