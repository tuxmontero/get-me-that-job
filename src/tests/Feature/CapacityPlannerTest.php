<?php

use App\Services\Domain\CapacityPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reports a deficit and three options when the plan does not fit', function (): void {
    $report = app(CapacityPlanner::class)->assess(
        weeklyHours: 10,
        start: '2026-01-01',
        targetDate: '2026-02-12',
        tasks: [
            ['estimated_hours' => 40],
            ['estimated_hours' => 30],
        ],
    );

    expect($report->availableHours)->toBe(60.0)
        ->and($report->requiredHours)->toBe(70.0)
        ->and($report->fits)->toBeFalse()
        ->and($report->deficitHours)->toBe(10.0)
        ->and($report->weeksNeeded)->toBe(7.0)
        ->and($report->projectedFinish?->toDateString())->toBe('2026-02-19')
        ->and($report->options)->toHaveCount(3)
        ->and($report->options[0]['type'])->toBe('move_date')
        ->and($report->options[1]['hours_to_cut'])->toBe(10.0);
});

it('reports a surplus when the plan fits', function (): void {
    $report = app(CapacityPlanner::class)->assess(
        weeklyHours: 10,
        start: '2026-01-01',
        targetDate: '2026-02-12',
        tasks: [['estimated_hours' => 40]],
    );

    expect($report->fits)->toBeTrue()
        ->and($report->surplusHours)->toBe(20.0)
        ->and($report->deficitHours)->toBe(0.0)
        ->and($report->options)->toBe([]);
});

it('handles zero weekly hours and past target dates', function (): void {
    $report = app(CapacityPlanner::class)->assess(
        weeklyHours: 0,
        start: '2026-01-10',
        targetDate: '2026-01-01',
        tasks: [['estimated_hours' => 5]],
    );

    expect($report->availableHours)->toBe(0.0)
        ->and($report->fits)->toBeFalse()
        ->and($report->deficitHours)->toBe(5.0)
        ->and($report->weeksNeeded)->toBeNull()
        ->and($report->projectedFinish)->toBeNull()
        ->and($report->options[2]['weekly_hours_needed'])->toBeNull();
});
