<?php

use App\Models\Target;
use App\Services\Portability\TargetExporter;
use App\Services\Portability\TargetImporter;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('round-trips a target through the documented JSON format', function (): void {
    $this->seed(DemoSeeder::class);
    $original = Target::query()->firstOrFail();
    $payload = app(TargetExporter::class)->export($original);

    expect($payload['schema_version'])->toBe('1.0')
        ->and($payload['requirements'])->not->toBeEmpty()
        ->and($payload['plan']['phases'])->not->toBeEmpty();

    $copy = app(TargetImporter::class)->import($payload, $original->user);

    expect($copy->id)->not->toBe($original->id)
        ->and($copy->company_name)->toBe($original->company_name)
        ->and($copy->requirements()->count())->toBe($original->requirements()->count())
        ->and($copy->researchReports()->count())->toBe($original->researchReports()->count())
        ->and($copy->applications()->count())->toBe($original->applications()->count())
        ->and($copy->applicationMaterials()->count())->toBe($original->applicationMaterials()->count())
        ->and($copy->prepPlans()->count())->toBe(1);
});
