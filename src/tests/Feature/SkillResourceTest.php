<?php

use App\Filament\Resources\UserSkills\Pages\CreateUserSkill;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use App\Services\Skills\SkillSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->artisan('gmtj:taxonomy:sync')->assertSuccessful();
    $this->actingAs(User::factory()->create());
});

it('synchronises the taxonomy from templates idempotently', function (): void {
    $count = Skill::query()->count();

    $this->artisan('gmtj:taxonomy:sync')->assertSuccessful();

    expect(Skill::query()->count())->toBe($count)
        ->and(Skill::query()->where('slug', 'containers.kubernetes')->exists())->toBeTrue()
        ->and(Skill::query()->where('slug', 'iac.terraform')->exists())->toBeTrue()
        ->and(Skill::query()->where('slug', 'iac.terraform')->first()?->parent?->slug)->toBe('iac');
});

it('finds skills through aliases', function (): void {
    $results = app(SkillSearch::class)->search('k8s');

    expect($results->pluck('slug')->all())->toContain('containers.kubernetes');
});

it('creates a user skill with level and evidence', function (): void {
    $skill = Skill::query()->where('slug', 'containers.kubernetes')->firstOrFail();

    Livewire::test(CreateUserSkill::class)
        ->fillForm([
            'skill_id' => $skill->id,
            'level' => 3,
            'evidence' => 'https://github.com/example/k8s-incident',
            'last_assessed_on' => '2026-12-14',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $userSkill = UserSkill::query()->where('user_id', auth()->id())->firstOrFail();

    expect($userSkill->skill_id)->toBe($skill->id)
        ->and($userSkill->level)->toBe(3)
        ->and($userSkill->source)->toBe('self')
        ->and($userSkill->evidence)->toContain('github.com');
});
