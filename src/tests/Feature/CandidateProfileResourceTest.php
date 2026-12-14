<?php

use App\Filament\Resources\CandidateProfiles\Pages\CreateCandidateProfile;
use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Models\User;
use App\Services\Profile\CandidateProfileDuplicator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
});

it('creates a profile with highlighted experiences', function (): void {
    $experience = ProfileExperience::query()->create([
        'user_id' => auth()->id(),
        'company' => 'Acme',
        'role' => 'Linux Engineer',
    ]);

    Livewire::test(CreateCandidateProfile::class)
        ->fillForm([
            'name' => 'SRE',
            'role_family' => 'sre',
            'default_language' => 'es',
            'is_default' => true,
            'color' => '#0f766e',
            'icon' => 'heroicon-o-server',
            'headline' => 'SRE with Linux depth',
            'summary' => 'Reliability and Linux.',
            'experience_ids' => [$experience->id],
            'story_ids' => [],
            'portfolio_project_ids' => [],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $profile = CandidateProfile::query()->where('user_id', auth()->id())->firstOrFail();

    expect($profile->name)->toBe('SRE')
        ->and($profile->role_family->value)->toBe('sre')
        ->and($profile->is_default)->toBeTrue()
        ->and($profile->experiences()->count())->toBe(1)
        ->and($profile->experiences()->first()?->id)->toBe($experience->id);
});

it('duplicates a profile and keeps fact references shared', function (): void {
    $profile = CandidateProfile::query()->create([
        'user_id' => auth()->id(),
        'name' => 'SRE',
        'role_family' => 'sre',
        'default_language' => 'es',
        'is_default' => true,
    ]);
    $experience = ProfileExperience::query()->create([
        'user_id' => auth()->id(),
        'company' => 'Acme',
        'role' => 'Linux Engineer',
    ]);
    $profile->experiences()->attach($experience->id, ['order' => 1, 'highlight' => true]);

    $copy = app(CandidateProfileDuplicator::class)->duplicate($profile);

    expect($copy->name)->toBe('SRE (copia)')
        ->and($copy->is_default)->toBeFalse()
        ->and($copy->experiences()->count())->toBe(1)
        ->and($copy->experiences()->first()?->id)->toBe($experience->id)
        ->and(ProfileExperience::query()->count())->toBe(1);
});
