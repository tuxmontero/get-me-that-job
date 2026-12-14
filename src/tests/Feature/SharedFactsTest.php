<?php

use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Models\Story;
use App\Models\Target;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps experiences as one user fact shared by many profiles', function (): void {
    $user = User::factory()->create();
    $sre = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'SRE',
        'role_family' => 'sre',
        'is_default' => true,
    ]);
    $platform = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'Platform',
        'role_family' => 'platform',
        'is_default' => false,
    ]);

    $experience = ProfileExperience::query()->create([
        'user_id' => $user->id,
        'company' => 'Acme',
        'role' => 'Linux Engineer',
        'description' => 'Original',
    ]);

    $sre->experiences()->attach($experience->id, ['order' => 1, 'highlight' => true]);
    $platform->experiences()->attach($experience->id, ['order' => 1, 'highlight' => true]);

    expect(ProfileExperience::query()->count())->toBe(1)
        ->and($sre->experiences()->first()?->id)->toBe($experience->id)
        ->and($platform->experiences()->first()?->id)->toBe($experience->id);

    $experience->update(['description' => 'Edited once']);

    expect($sre->experiences()->first()?->description)->toBe('Edited once')
        ->and($platform->experiences()->first()?->description)->toBe('Edited once');

    $story = Story::factory()->create([
        'user_id' => $user->id,
        'title' => 'Incident story',
        'result' => 'Original result',
    ]);

    $sre->stories()->attach($story->id, ['order' => 1, 'highlight' => true]);
    $platform->stories()->attach($story->id, ['order' => 1, 'highlight' => true]);

    $story->update(['result' => 'Edited result']);

    expect($sre->stories()->first()?->result)->toBe('Edited result')
        ->and($platform->stories()->first()?->result)->toBe('Edited result')
        ->and(Story::query()->count())->toBe(1);
});

it('allows a user to own multiple profiles and targets under each', function (): void {
    $user = User::factory()->create();
    $a = CandidateProfile::query()->create(['user_id' => $user->id, 'name' => 'A', 'role_family' => 'sre', 'is_default' => true]);
    $b = CandidateProfile::query()->create(['user_id' => $user->id, 'name' => 'B', 'role_family' => 'platform', 'is_default' => false]);

    Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $a->id]);
    Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $a->id]);
    Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $b->id]);
    Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $b->id]);

    expect($user->profiles()->count())->toBe(2)
        ->and($a->targets()->count())->toBe(2)
        ->and($b->targets()->count())->toBe(2);
});
