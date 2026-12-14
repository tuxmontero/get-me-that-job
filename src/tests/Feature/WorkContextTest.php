<?php

use App\Models\CandidateProfile;
use App\Models\Requirement;
use App\Models\Target;
use App\Models\User;
use App\Support\WorkContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

function contextFixture(): array
{
    $user = User::factory()->create(['weekly_hours_available' => 10]);

    $sre = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'SRE',
        'role_family' => 'sre',
        'default_language' => 'es',
        'is_default' => true,
    ]);

    $platform = CandidateProfile::query()->create([
        'user_id' => $user->id,
        'name' => 'Platform',
        'role_family' => 'platform',
        'default_language' => 'en',
        'is_default' => false,
    ]);

    $sreOne = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $sre->id, 'company_name' => 'SRE One']);
    $sreTwo = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $sre->id, 'company_name' => 'SRE Two']);
    $platformOne = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $platform->id, 'company_name' => 'Platform One']);
    $platformTwo = Target::factory()->create(['user_id' => $user->id, 'candidate_profile_id' => $platform->id, 'company_name' => 'Platform Two']);

    return compact('user', 'sre', 'platform', 'sreOne', 'sreTwo', 'platformOne', 'platformTwo');
}

it('filters targets and target-owned data by profile and focus', function (): void {
    $fixture = contextFixture();
    $this->actingAs($fixture['user']);

    foreach ([$fixture['sreOne'], $fixture['sreTwo'], $fixture['platformOne'], $fixture['platformTwo']] as $index => $target) {
        Requirement::query()->create([
            'target_id' => $target->id,
            'description' => 'Requirement '.$index,
            'type' => 'must_have',
            'origin' => 'job_description',
            'target_level' => 2,
            'weight' => 1,
            'status' => 'accepted',
        ]);
    }

    $context = app(WorkContext::class);
    expect($context->isGlobal())->toBeTrue()
        ->and($context->targetIds())->toHaveCount(4);

    $context->setProfile($fixture['sre']);

    expect($context->isProfileOnly())->toBeTrue()
        ->and($context->targetIds())->toBe([$fixture['sreOne']->id, $fixture['sreTwo']->id])
        ->and($fixture['user']->fresh()->active_profile_id)->toBe($fixture['sre']->id)
        ->and($fixture['user']->fresh()->active_target_id)->toBeNull();

    $context->setTarget($fixture['sreTwo']);

    expect($context->isFocus())->toBeTrue()
        ->and($context->targetIds())->toBe([$fixture['sreTwo']->id])
        ->and($fixture['user']->fresh()->active_target_id)->toBe($fixture['sreTwo']->id);

    $context->setTarget(null);

    expect($context->isProfileOnly())->toBeTrue()
        ->and($context->targetIds())->toBe([$fixture['sreOne']->id, $fixture['sreTwo']->id])
        ->and($fixture['user']->fresh()->active_profile_id)->toBe($fixture['sre']->id);

    $context->setTarget($fixture['sreTwo']);

    expect($context->applyTargetScope(Requirement::query())->count())->toBe(1);
});

it('returns to the global view and remembers the context in users table', function (): void {
    $fixture = contextFixture();
    $this->actingAs($fixture['user']);

    $context = app(WorkContext::class);
    $context->setTarget($fixture['platformOne']);

    $fresh = app(WorkContext::class);
    $fresh->refresh();

    expect($fresh->profile()?->id)->toBe($fixture['platform']->id)
        ->and($fresh->target()?->id)->toBe($fixture['platformOne']->id);

    $fresh->clear();

    expect($fresh->isGlobal())->toBeTrue()
        ->and($fixture['user']->fresh()->active_profile_id)->toBeNull()
        ->and($fixture['user']->fresh()->active_target_id)->toBeNull();
});

it('persists context changes through the topbar routes', function (): void {
    $fixture = contextFixture();
    $this->actingAs($fixture['user']);

    $this->get(route('work-context.profile', ['profile' => $fixture['platform']->id, 'redirect' => '/targets']))
        ->assertRedirect('/targets');

    expect($fixture['user']->fresh()->active_profile_id)->toBe($fixture['platform']->id)
        ->and($fixture['user']->fresh()->active_target_id)->toBeNull();

    $this->get(route('work-context.target', ['target' => $fixture['platformTwo']->id, 'redirect' => '/targets']))
        ->assertRedirect('/targets');

    expect($fixture['user']->fresh()->active_target_id)->toBe($fixture['platformTwo']->id);

    $this->get(route('work-context.profile', ['redirect' => '/targets']))
        ->assertRedirect('/targets');

    expect($fixture['user']->fresh()->active_profile_id)->toBeNull()
        ->and($fixture['user']->fresh()->active_target_id)->toBeNull();
});

it('rejects a profile that belongs to another user', function (): void {
    $fixture = contextFixture();
    $other = User::factory()->create();
    $foreign = CandidateProfile::query()->create([
        'user_id' => $other->id,
        'name' => 'Foreign',
        'role_family' => 'generic',
        'default_language' => 'es',
        'is_default' => true,
    ]);

    $this->actingAs($fixture['user']);

    expect(fn () => app(WorkContext::class)->setProfile($foreign))
        ->toThrow(HttpException::class);
});
