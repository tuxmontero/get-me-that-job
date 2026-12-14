<?php

use App\Models\Application;
use App\Models\Contact;
use App\Models\Target;
use App\Services\Ai\JsonSchemaValidator;
use App\Services\Portability\First90Exporter;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exports a First 90 payload that validates against the documented schema', function (): void {
    $this->seed(DemoSeeder::class);
    $target = Target::query()->firstOrFail();

    Contact::query()->create([
        'user_id' => $target->user_id,
        'target_id' => $target->id,
        'name' => 'Maya Chen',
        'position' => 'Platform lead',
        'relationship' => 'Referral',
    ]);

    $application = Application::query()->where('target_id', $target->id)->firstOrFail();
    $application->rounds()->create([
        'round_type' => 'hiring_manager',
        'scheduled_at' => now()->subDays(3),
        'interviewers' => [['name' => 'Ravi Patel', 'role' => 'Engineering manager']],
        'debrief' => ['notes' => 'The team expects ownership of SLOs and on-call.'],
        'outcome' => 'advanced',
    ]);

    $payload = app(First90Exporter::class)->export($target);
    $schema = json_decode((string) file_get_contents(base_path('../docs/first90-export.schema.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(app(JsonSchemaValidator::class)->validate($payload, $schema))->toBe([])
        ->and($payload['company']['confirmed_research'])->not->toBeEmpty()
        ->and($payload['stakeholders'])->toHaveCount(2)
        ->and($payload['learning_goals'])->not->toBeEmpty()
        ->and($payload['role_expectations'][0]['notes'])->toContain('SLOs')
        ->and($payload['stack'])->not->toBeEmpty();
});
