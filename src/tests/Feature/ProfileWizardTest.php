<?php

use App\Filament\Pages\Profile;
use App\Models\CandidateCv;
use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->actingAs(User::factory()->create());
});

it('saves the profile and its experiences through the wizard', function (): void {
    Livewire::test(Profile::class)
        ->fillForm([
            'headline' => 'Linux engineer moving into SRE',
            'summary' => 'Six years keeping Linux systems alive.',
            'current_role' => 'Linux Systems Engineer',
            'years_experience' => 6,
            'location' => 'Amsterdam',
            'work_authorization' => 'EU citizen',
            'weekly_hours_available' => 10,
            'preferred_study_days' => ['tuesday', 'thursday'],
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/example']],
            'languages' => [['code' => 'en', 'level' => 'advanced']],
            'experiences' => [[
                'company' => 'Acme Hosting',
                'role' => 'Linux Systems Engineer',
                'start_date' => '2020-01-01',
                'end_date' => '2025-12-31',
                'description' => 'Ran Linux fleets and backups.',
                'achievements' => 'Reduced backup failures by 80%.',
                'technologies' => ['Linux', 'Ansible'],
            ]],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $profile = CandidateProfile::query()->where('user_id', auth()->id())->firstOrFail();

    expect($profile->headline)->toBe('Linux engineer moving into SRE')
        ->and(auth()->user()->fresh()->weekly_hours_available)->toBe(10.0)
        ->and($profile->preferred_study_days)->toBe(['tuesday', 'thursday'])
        ->and($profile->links[0]['label'])->toBe('GitHub')
        ->and($profile->experiences()->count())->toBe(1)
        ->and($profile->experiences()->first()?->company)->toBe('Acme Hosting');
});

it('stores and versions an uploaded CV with extracted text', function (): void {
    $first = UploadedFile::fake()->createWithContent('cv.md', "# Jane Doe\n\nLinux and Kubernetes engineer.");
    $second = UploadedFile::fake()->createWithContent('cv-v2.md', "# Jane Doe v2\n\nSRE with Terraform.");

    Livewire::test(Profile::class)
        ->fillForm([
            'headline' => 'Linux engineer',
            'weekly_hours_available' => 8,
            'preferred_study_days' => [],
            'cv' => $first,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $profile = CandidateProfile::query()->where('user_id', auth()->id())->firstOrFail();

    expect($profile->cvs()->count())->toBe(1)
        ->and($profile->cv_text)->toContain('Linux and Kubernetes engineer');

    $cv = CandidateCv::query()->firstOrFail();
    expect($cv->version)->toBe(1)
        ->and($cv->is_primary)->toBeTrue()
        ->and($cv->extracted_text)->toContain('Linux and Kubernetes engineer');

    Livewire::test(Profile::class)
        ->fillForm([
            'headline' => 'Linux engineer',
            'weekly_hours_available' => 8,
            'preferred_study_days' => [],
            'cv' => $second,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($profile->cvs()->count())->toBe(2)
        ->and($profile->cvs()->where('is_primary', true)->count())->toBe(1)
        ->and($profile->fresh()->cv_text)->toContain('SRE with Terraform')
        ->and($profile->cvs()->max('version'))->toBe(2);
});

it('renders the profile page in Spanish', function (): void {
    $this->get('/profile')->assertOk()->assertSee('Mi perfil');
});
