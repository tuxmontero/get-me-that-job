<?php

use App\Models\DailyCommitment;
use App\Models\PeriodVerdict;
use App\Models\Target;
use App\Models\User;
use App\Models\WeeklyObjective;
use App\Services\Periods\PeriodCloser;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('closes old daily commitments idempotently', function (): void {
    config(['gmtj.periods.grace_hours' => 0]);
    $user = User::factory()->create(['timezone' => 'UTC']);
    $target = Target::factory()->create(['user_id' => $user->id]);
    $day = now()->subDays(3)->startOfDay();

    $commitment = DailyCommitment::query()->create([
        'user_id' => $user->id,
        'target_id' => $target->id,
        'commit_date' => $day->toDateString(),
        'title' => 'Close the loop',
        'order' => 1,
        'weight' => 1,
    ]);
    $commitment->successCriteria()->create([
        'user_id' => $user->id,
        'target_id' => $target->id,
        'description' => 'Done',
        'type' => 'checklist',
        'result' => 'pass',
        'weight' => 1,
        'measured_value' => 100,
        'target_value' => 100,
    ]);

    $closer = app(PeriodCloser::class);

    expect($closer->closeDaily($user))->toBe(1)
        ->and($closer->closeDaily($user))->toBe(0)
        ->and(PeriodVerdict::query()->where('period_type', 'day')->where('period_key', $day->toDateString())->count())->toBe(1);
});

it('closes old weekly objectives with a verdict', function (): void {
    config(['gmtj.periods.grace_hours' => 0]);
    $user = User::factory()->create(['timezone' => 'UTC']);
    $target = Target::factory()->create(['user_id' => $user->id]);
    $weekStart = now()->subWeeks(2)->startOfWeek();

    $objective = WeeklyObjective::query()->create([
        'user_id' => $user->id,
        'target_id' => $target->id,
        'week_start' => $weekStart->toDateString(),
        'title' => 'Weekly objective',
        'order' => 1,
        'weight' => 1,
    ]);
    $objective->successCriteria()->create([
        'user_id' => $user->id,
        'target_id' => $target->id,
        'description' => 'Done',
        'type' => 'checklist',
        'result' => 'pass',
        'weight' => 1,
        'measured_value' => 100,
        'target_value' => 100,
    ]);

    expect(app(PeriodCloser::class)->closeWeekly($user))->toBe(1)
        ->and(PeriodVerdict::query()->where('period_type', 'week')->where('period_key', $weekStart->toDateString())->exists())->toBeTrue();
});
