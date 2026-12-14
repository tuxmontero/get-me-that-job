<?php

use App\Enums\ReviewRating;
use App\Models\ReviewCard;
use App\Services\Exams\SpacedRepetitionScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('schedules a new card with one day after good', function (): void {
    $schedule = app(SpacedRepetitionScheduler::class)->schedule([], ReviewRating::Good, '2026-01-01 09:00:00');

    expect($schedule->intervalDays)->toBe(1)
        ->and($schedule->repetitions)->toBe(1)
        ->and($schedule->dueAt->toDateString())->toBe('2026-01-02');
});

it('grows intervals with repeated good reviews', function (): void {
    $scheduler = app(SpacedRepetitionScheduler::class);

    $second = $scheduler->schedule([
        'ease_factor' => 2.5,
        'interval_days' => 1,
        'repetitions' => 1,
    ], ReviewRating::Good, '2026-01-02');

    expect($second->intervalDays)->toBe(3);

    $third = $scheduler->schedule([
        'ease_factor' => 2.5,
        'interval_days' => 3,
        'repetitions' => 2,
    ], ReviewRating::Good, '2026-01-05');

    expect($third->intervalDays)->toBe(8);
});

it('resets repetitions and records a lapse after again', function (): void {
    $schedule = app(SpacedRepetitionScheduler::class)->schedule([
        'ease_factor' => 2.5,
        'interval_days' => 10,
        'repetitions' => 4,
        'lapses' => 1,
    ], ReviewRating::Again, '2026-01-10');

    expect($schedule->intervalDays)->toBe(1)
        ->and($schedule->repetitions)->toBe(0)
        ->and($schedule->lapses)->toBe(2)
        ->and($schedule->easeFactor)->toBe(2.3);
});

it('keeps ease within bounds and supports easy reviews', function (): void {
    $scheduler = app(SpacedRepetitionScheduler::class);

    $easy = $scheduler->schedule([
        'ease_factor' => 2.5,
        'interval_days' => 1,
        'repetitions' => 1,
    ], ReviewRating::Easy, '2026-01-01');

    expect($easy->intervalDays)->toBe(3)
        ->and($easy->easeFactor)->toBe(2.65);

    $floor = $scheduler->schedule(['ease_factor' => 1.35], ReviewRating::Again, '2026-01-01');
    expect($floor->easeFactor)->toBe(1.3);
});

it('applies the schedule to a review card', function (): void {
    $card = ReviewCard::factory()->create();
    $schedule = app(SpacedRepetitionScheduler::class)->apply($card, ReviewRating::Good, '2026-01-01');

    $card->refresh();

    expect($card->interval_days)->toBe(1)
        ->and($card->due_at?->toDateString())->toBe('2026-01-02')
        ->and($card->last_reviewed_at)->not->toBeNull()
        ->and($schedule->repetitions)->toBe(1);
});
