<?php

use App\Models\Target;
use App\Services\Dashboard\DashboardMetrics;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('computes every dashboard percentage from the demo seeder', function (): void {
    $this->seed(DemoSeeder::class);

    $target = Target::query()->firstOrFail();
    $metrics = app(DashboardMetrics::class)->forTarget($target);

    expect($metrics['indicators'])->toHaveCount(13)
        ->and(array_column($metrics['indicators'], 'key'))->toBe([
            'time_progress', 'must_haves', 'gaps_closed', 'plan_vs_real', 'hours', 'research_reviewed',
            'narrative', 'mocks', 'topic_mastery', 'srs', 'exams', 'consistency', 'global_readiness',
        ]);

    foreach ($metrics['indicators'] as $indicator) {
        expect($indicator['percent'])->toBeNumeric()
            ->and((float) $indicator['percent'])->toBeGreaterThanOrEqual(0.0)
            ->and((float) $indicator['percent'])->toBeLessThanOrEqual(100.0)
            ->and($indicator['label'])->not->toBe('');
    }

    expect($metrics['readiness']['index'])->toBeGreaterThan(0)
        ->and($metrics['verdicts']['yesterday']['verdict'])->not->toBeNull()
        ->and($metrics['ai']['percent'])->toBeNumeric()
        ->and($metrics['targets'])->toHaveCount(1)
        ->and($metrics['topics'])->not->toBeEmpty();
});

it('reports the demo readiness, research and plan indicators with real values', function (): void {
    $this->seed(DemoSeeder::class);

    $target = Target::query()->firstOrFail();
    $metrics = app(DashboardMetrics::class)->forTarget($target);
    $byKey = collect($metrics['indicators'])->keyBy('key');

    expect($byKey['research_reviewed']['percent'])->toBe(100.0)
        ->and($byKey['time_progress']['detail']['total'])->toBeGreaterThan(0)
        ->and($byKey['plan_vs_real']['detail']['due'])->toBeGreaterThan(0)
        ->and($byKey['global_readiness']['percent'])->toBe($metrics['readiness']['index']);
});
