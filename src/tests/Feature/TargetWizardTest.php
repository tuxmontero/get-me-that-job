<?php

use App\Enums\TargetStatus;
use App\Filament\Pages\CreateTarget;
use App\Models\CandidateProfile;
use App\Models\Target;
use App\Models\User;
use App\Support\ActiveTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $user = User::factory()->create();
    CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'SRE',
        'role_family' => 'sre',
        'default_language' => 'es',
        'is_default' => true,
    ]);

    $this->actingAs($user);
});

it('creates a target through the wizard without AI', function (): void {
    Livewire::test(CreateTarget::class)
        ->fillForm([
            'candidate_profile_id' => auth()->user()->profile?->id,
            'company_name' => 'Acme Reliability',
            'company_website' => 'https://acme.example',
            'role_title' => 'Senior SRE',
            'role_family' => 'sre',
            'seniority' => 'senior',
            'location' => 'Amsterdam',
            'work_mode' => 'hybrid',
            'priority' => 5,
            'job_description' => 'Own reliability, Kubernetes and observability.',
            'job_posting_url' => 'https://acme.example/jobs/sre',
            'application_deadline' => '2026-01-31',
            'target_ready_date' => '2026-02-28',
            'weekly_hours_allocation' => 12,
            'process_language' => 'en',
            'salary_range' => 'EUR 80-95k',
            'source' => 'Referral',
            'referral_contact' => 'Marta',
            'known_company_notes' => 'The platform team is growing.',
            'template_key' => 'sre-devops-platform',
            'research_requested' => true,
            'focus' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $target = Target::query()->where('company_name', 'Acme Reliability')->firstOrFail();

    expect($target->user_id)->toBe(auth()->id())
        ->and($target->status)->toBe(TargetStatus::Researching)
        ->and($target->weekly_hours_allocation)->toBe(12.0)
        ->and($target->research_requested)->toBeTrue()
        ->and($target->template_key)->toBe('sre-devops-platform')
        ->and(auth()->user()->fresh()->active_target_id)->toBe($target->id);
});

it('renders the target page with tabs and empty states', function (): void {
    $target = Target::factory()->create(['user_id' => auth()->id()]);

    $this->get('/target?target='.$target->id)
        ->assertOk()
        ->assertSee('Resumen')
        ->assertSee('Investigación')
        ->assertSee('Requisitos y brechas')
        ->assertSee('Ruta')
        ->assertSee('Entrevistas')
        ->assertSee('Candidatura')
        ->assertSee('Historial')
        ->assertSee('Sin requisitos todavía');
});

it('lists targets and switches the active target safely', function (): void {
    $first = Target::factory()->create(['user_id' => auth()->id(), 'company_name' => 'First Co']);
    $second = Target::factory()->create(['user_id' => auth()->id(), 'company_name' => 'Second Co']);
    $other = Target::factory()->create();

    app(ActiveTarget::class)->set($first);

    $this->get('/targets')->assertOk()->assertSee('First Co');

    $this->get('/targets/'.$second->id.'/activate?redirect=/targets')
        ->assertRedirect('/targets');

    expect(auth()->user()->fresh()->active_target_id)->toBe($second->id);

    $this->get('/targets')->assertOk()->assertSee('Second Co');

    $this->get('/targets/'.$other->id.'/activate')->assertForbidden();
});
