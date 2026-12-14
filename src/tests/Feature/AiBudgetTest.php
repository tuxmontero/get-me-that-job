<?php

use App\Models\AiRun;
use App\Models\AiSetting;
use App\Models\Target;
use App\Models\User;
use App\Services\Ai\AiBudget;
use App\Services\Ai\Exceptions\BudgetExceededException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('blocks a run that would exceed the monthly budget', function (): void {
    $user = User::factory()->create();
    AiSetting::query()->create(['user_id' => $user->id, 'monthly_budget_usd' => 1]);

    AiRun::query()->create([
        'user_id' => $user->id,
        'task' => 'Test',
        'model' => 'test/model',
        'status' => 'completed',
        'cost_usd' => 0.85,
        'created_at' => now(),
    ]);

    $budget = app(AiBudget::class);

    expect($budget->status($user)['warning'])->toBeTrue()
        ->and($budget->monthlySpend($user))->toBe(0.85);

    expect(fn () => $budget->assertCanSpend($user, null, 0.2))
        ->toThrow(BudgetExceededException::class);

    $budget->assertCanSpend($user, null, 0.1);
    expect(true)->toBeTrue();
});

it('enforces the target budget separately', function (): void {
    $user = User::factory()->create();
    $target = Target::factory()->create(['user_id' => $user->id, 'ai_budget_usd' => 0.5]);

    AiRun::query()->create([
        'user_id' => $user->id,
        'target_id' => $target->id,
        'task' => 'Test',
        'model' => 'test/model',
        'status' => 'completed',
        'cost_usd' => 0.4,
        'created_at' => now(),
    ]);

    expect(fn () => app(AiBudget::class)->assertCanSpend($user, $target, 0.2))
        ->toThrow(BudgetExceededException::class);
});
