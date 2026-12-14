<?php

use App\Enums\ReviewRating;
use App\Services\Exams\FsrsCardState;
use App\Services\Exams\FsrsScheduler;
use Carbon\CarbonImmutable;

it('schedules a new good review in learning with a ten minute step', function (): void {
    $scheduler = new FsrsScheduler(enableFuzzing: false);
    $result = $scheduler->review(new FsrsCardState(state: 'new'), ReviewRating::Good, '2026-01-01 09:00:00');

    expect($result->state)->toBe('learning')
        ->and($result->step)->toBe(1)
        ->and($result->intervalDays)->toBe(0)
        ->and($result->dueAt->toDateTimeString())->toBe('2026-01-01 09:10:00')
        ->and($result->stability)->toBe(2.3065)
        ->and($result->reps)->toBe(1);
});

it('resets to the first learning step on again', function (): void {
    $scheduler = new FsrsScheduler(enableFuzzing: false);
    $result = $scheduler->review(new FsrsCardState(state: 'new'), ReviewRating::Again, '2026-01-01 09:00:00');

    expect($result->state)->toBe('learning')
        ->and($result->step)->toBe(0)
        ->and($result->dueAt->toDateTimeString())->toBe('2026-01-01 09:01:00')
        ->and($result->stability)->toBe(0.212);
});

it('graduates to review on easy and schedules a multi-day interval', function (): void {
    $scheduler = new FsrsScheduler(enableFuzzing: false);
    $result = $scheduler->review(new FsrsCardState(state: 'new'), ReviewRating::Easy, '2026-01-01 09:00:00');

    expect($result->state)->toBe('review')
        ->and($result->step)->toBeNull()
        ->and($result->intervalDays)->toBeGreaterThan(3)
        ->and($result->dueAt->hour)->toBe(4)
        ->and($result->stability)->toBe(8.2956);
});

it('increases stability for a successful review after several days', function (): void {
    $scheduler = new FsrsScheduler(enableFuzzing: false);
    $card = new FsrsCardState(
        state: 'review',
        step: null,
        stability: 5.0,
        difficulty: 5.0,
        dueAt: CarbonImmutable::parse('2026-01-01 04:00:00'),
        lastReviewAt: CarbonImmutable::parse('2026-01-01 09:00:00'),
        reps: 3,
    );

    $result = $scheduler->review($card, ReviewRating::Good, '2026-01-10 09:00:00');

    expect($result->state)->toBe('review')
        ->and($result->stability)->toBeGreaterThan(5.0)
        ->and($result->elapsedDays)->toBe(9)
        ->and($result->intervalDays)->toBeGreaterThan(1);
});

it('increases lapses and enters relearning on a failed review', function (): void {
    $scheduler = new FsrsScheduler(enableFuzzing: false);
    $card = new FsrsCardState(
        state: 'review',
        step: null,
        stability: 10.0,
        difficulty: 5.0,
        lastReviewAt: CarbonImmutable::parse('2026-01-01 09:00:00'),
        reps: 3,
        lapses: 1,
    );

    $result = $scheduler->review($card, ReviewRating::Again, '2026-01-10 09:00:00');

    expect($result->state)->toBe('relearning')
        ->and($result->step)->toBe(0)
        ->and($result->lapses)->toBe(2)
        ->and($result->dueAt->toDateTimeString())->toBe('2026-01-10 09:10:00');
});
