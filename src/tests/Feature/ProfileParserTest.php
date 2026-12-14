<?php

use App\Jobs\ParseProfileJob;
use App\Models\AiSetting;
use App\Models\CandidateProfile;
use App\Models\ProfileSuggestion;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use App\Services\Ai\AiRunner;
use App\Services\Ai\LlmGateway;
use App\Services\Ai\LlmResponse;
use App\Services\Ai\ProfileParser;
use App\Services\Ai\ProfileSuggestionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FakeLlmGateway;

uses(RefreshDatabase::class);

it('queues, parses and applies CV suggestions without touching the profile', function (): void {
    Queue::fake();
    Cache::flush();

    $user = User::factory()->create(['locale' => 'en']);
    AiSetting::query()->create([
        'user_id' => $user->id,
        'api_key' => 'sk-test',
        'model_fast' => 'openrouter/auto',
    ]);

    $fake = new FakeLlmGateway;
    $fake->chatResponses[] = new LlmResponse(json_encode([
        'headline' => 'Linux engineer',
        'summary' => 'Six years of Linux operations.',
        'experiences' => [[
            'company' => 'Acme Hosting',
            'role' => 'Linux Systems Engineer',
            'start_date' => '2020-01-01',
            'end_date' => '2025-12-31',
            'description' => 'Ran Linux fleets.',
            'achievements' => 'Reduced failures.',
            'technologies' => ['Linux', 'Ansible'],
        ]],
        'skills' => [[
            'name' => 'Kubernetes',
            'level' => 2,
            'evidence' => 'Built a k3d lab with Prometheus.',
            'category' => 'tool',
        ]],
        'warnings' => [],
    ], JSON_THROW_ON_ERROR), 'openrouter/auto', 100, 80, 0.01, []);
    app()->instance(LlmGateway::class, $fake);

    $run = app(ProfileParser::class)->queue($user, 'CV text');
    Queue::assertPushedOn('ai', ParseProfileJob::class);

    $run = app(AiRunner::class)->execute($run);
    $count = app(ProfileParser::class)->apply($run);

    expect($count)->toBe(2)
        ->and(ProfileSuggestion::query()->where('user_id', $user->id)->where('status', 'proposed')->count())->toBe(2)
        ->and(CandidateProfile::query()->where('user_id', $user->id)->exists())->toBeFalse();

    $experience = ProfileSuggestion::query()->where('kind', 'experience')->firstOrFail();
    $skill = ProfileSuggestion::query()->where('kind', 'skill')->firstOrFail();

    app(ProfileSuggestionManager::class)->accept($experience);
    app(ProfileSuggestionManager::class)->accept($skill);

    expect(CandidateProfile::query()->where('user_id', $user->id)->firstOrFail()->experiences()->count())->toBe(1)
        ->and(Skill::query()->where('slug', 'kubernetes')->exists())->toBeTrue()
        ->and(UserSkill::query()->where('user_id', $user->id)->where('level', 2)->exists())->toBeTrue()
        ->and($experience->fresh()->status)->toBe('accepted');
});

it('discards suggestions without applying them', function (): void {
    $user = User::factory()->create();
    $suggestion = ProfileSuggestion::query()->create([
        'user_id' => $user->id,
        'kind' => 'skill',
        'payload' => ['name' => 'Nomad', 'level' => 1, 'evidence' => 'Read the docs.', 'category' => 'tool'],
        'status' => 'proposed',
    ]);

    app(ProfileSuggestionManager::class)->discard($suggestion);

    expect($suggestion->fresh()->status)->toBe('discarded')
        ->and(Skill::query()->where('slug', 'nomad')->exists())->toBeFalse();
});
