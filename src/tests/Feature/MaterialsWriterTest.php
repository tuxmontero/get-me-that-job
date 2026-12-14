<?php

use App\Enums\MaterialType;
use App\Models\ApplicationMaterial;
use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Models\Requirement;
use App\Models\Target;
use App\Models\User;
use App\Services\Materials\CvFactGuard;
use App\Services\Materials\MaterialsWriter;
use App\Services\Materials\PdfExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function controlledTarget(): Target
{
    $user = User::factory()->create(['name' => 'Jane Doe']);
    $profile = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'Principal',
        'role_family' => 'sre',
        'default_language' => 'en',
        'headline' => 'Linux and Kubernetes engineer',
        'summary' => 'Six years running Linux fleets and Kubernetes platforms.',
        'years_experience' => 6,
        'current_role' => 'Linux Systems Engineer',
        'location' => 'Amsterdam',
        'links' => [['label' => 'GitHub', 'url' => 'https://github.com/janedoe']],
        'languages' => [['code' => 'en', 'level' => 'advanced']],
    ]);

    $experience = ProfileExperience::query()->create([
        'user_id' => $user->id,
        'company' => 'Acme Hosting',
        'role' => 'Linux Systems Engineer',
        'start_date' => '2020-01-01',
        'end_date' => '2025-12-31',
        'description' => 'Ran Linux fleets and backups.',
        'achievements' => 'Reduced backup failures by 80 percent.',
        'technologies' => ['Linux', 'Kubernetes', 'Terraform'],
    ]);
    $profile->experiences()->attach($experience->id, ['order' => 1, 'highlight' => true]);

    $target = Target::factory()->create([
        'user_id' => $user->id,
        'candidate_profile_id' => $profile->id,
        'company_name' => 'Beta Cloud',
        'role_title' => 'Senior SRE',
        'process_language' => 'en',
    ]);

    Requirement::factory()->create([
        'target_id' => $target->id,
        'description' => 'Kubernetes and Terraform experience',
        'status' => 'accepted',
    ]);
    Requirement::factory()->create([
        'target_id' => $target->id,
        'description' => 'Ceph storage operations',
        'status' => 'accepted',
    ]);

    return $target->refresh();
}

it('builds an adapted CV only from profile facts', function (): void {
    $target = controlledTarget();
    $material = app(MaterialsWriter::class)->generate($target, MaterialType::Cv, 'en');

    expect($material->content)->toContain('Acme Hosting')
        ->and($material->content)->toContain('Linux Systems Engineer')
        ->and($material->content)->toContain('Kubernetes')
        ->and($material->content)->toContain('2020')
        ->and($material->content)->not->toContain('Google')
        ->and($material->content)->not->toContain('12 years')
        ->and(app(CvFactGuard::class)->violations((string) $material->content, $target))->toBe([])
        ->and($material->keyword_coverage['percent'])->toBeGreaterThan(0)
        ->and($material->keyword_coverage['must_have_percent'])->toBeGreaterThan(0);
});

it('rejects invented companies and numbers with the fact guard', function (): void {
    $target = controlledTarget();

    expect(app(CvFactGuard::class)->violations('Google engineer with 17 years of experience.', $target))
        ->toContain('Google')
        ->toContain('17');
});

it('versions materials and reports missing requirements honestly', function (): void {
    $target = controlledTarget();
    $writer = app(MaterialsWriter::class);

    $first = $writer->generate($target, MaterialType::Cv, 'en');
    $second = $writer->generate($target, MaterialType::Cv, 'en');

    expect($second->version)->toBe($first->version + 1)
        ->and(ApplicationMaterial::query()->where('target_id', $target->id)->count())->toBe(2)
        ->and($second->keyword_coverage['missing'][0]['suggestion'])->not->toBe('');
});

it('exports a PDF from the stored material', function (): void {
    $target = controlledTarget();
    $material = app(MaterialsWriter::class)->generate($target, MaterialType::Cv, 'en');
    $pdf = app(PdfExporter::class)->render((string) $material->content, 'CV');

    expect($pdf)->toStartWith('%PDF');
});

it('generates the other materials without inventing employer facts', function (): void {
    $target = controlledTarget();
    $writer = app(MaterialsWriter::class);

    foreach ([MaterialType::CoverLetter, MaterialType::LinkedinSummary, MaterialType::ElevatorPitch, MaterialType::Email] as $type) {
        $content = $writer->content($target, $type, 'en');
        expect($content)->toContain('Beta Cloud')
            ->and($content)->not->toContain('Google');
    }
});
