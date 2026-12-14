<?php

use App\Filament\Pages\HoursAllocation;
use App\Models\CandidateProfile;
use App\Models\Target;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows the allocation page and saves a valid split', function (): void {
    $user = User::factory()->create(['weekly_hours_available' => 10]);
    $profile = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'SRE',
        'role_family' => 'sre',
        'is_default' => true,
    ]);
    $one = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id, 'weekly_hours_allocation' => 5]);
    $two = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $profile->id, 'weekly_hours_allocation' => 4]);

    $this->actingAs($user);

    $this->get(HoursAllocation::getUrl())->assertOk()->assertSee('Reparto de horas');

    Livewire::test(HoursAllocation::class)
        ->set('allocations.'.$one->id, 6)
        ->set('allocations.'.$two->id, 4)
        ->call('save')
        ->assertHasNoErrors();

    expect($one->fresh()->weekly_hours_allocation)->toBe(6.0)
        ->and($two->fresh()->weekly_hours_allocation)->toBe(4.0);
});

it('blocks saving an overallocated split', function (): void {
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

    $this->actingAs($user);

    Livewire::test(HoursAllocation::class)
        ->set('allocations.'.$one->id, 5)
        ->set('allocations.'.$two->id, 4)
        ->set('allocations.'.$three->id, 3)
        ->call('save');

    expect($three->fresh()->weekly_hours_allocation)->toBe(3.0);
});
