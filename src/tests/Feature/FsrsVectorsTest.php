<?php

use App\Enums\ReviewRating;
use App\Services\Exams\FsrsCardState;
use App\Services\Exams\FsrsScheduler;
use Carbon\CarbonImmutable;

it('matches the py-fsrs reference vectors for state, stability, difficulty and interval', function (): void {
    $vectors = json_decode((string) file_get_contents(__DIR__.'/../fixtures/fsrs_vectors.json'), true, flags: JSON_THROW_ON_ERROR);
    $scheduler = new FsrsScheduler(enableFuzzing: false, timezone: 'UTC');

    foreach ($vectors as $vector) {
        $card = new FsrsCardState(state: 'new', step: 0, dueAt: CarbonImmutable::parse('2026-01-01 09:00:00', 'UTC'));

        $lastDue = CarbonImmutable::parse('2026-01-01 09:00:00', 'UTC');

        foreach ($vector['steps'] as $index => $expected) {
            $rating = ReviewRating::from(match ((int) $expected['rating']) {
                1 => 'again', 2 => 'hard', 3 => 'good', 4 => 'easy',
            });

            $reviewedAt = $lastDue;
            $result = $scheduler->review($card, $rating, $reviewedAt);
            $expectedDue = CarbonImmutable::parse($expected['due'], 'UTC');

            expect($result->state)->toBe($expected['state'])
                ->and($result->step)->toBe($expected['step'])
                ->and($result->stability)->toBeGreaterThanOrEqual($expected['stability'] - 0.0001)
                ->and($result->stability)->toBeLessThanOrEqual($expected['stability'] + 0.0001)
                ->and($result->difficulty)->toBeGreaterThanOrEqual($expected['difficulty'] - 0.0001)
                ->and($result->difficulty)->toBeLessThanOrEqual($expected['difficulty'] + 0.0001)
                ->and($result->dueAt->toDateString())->toBe($expectedDue->toDateString())
                ->and($result->intervalDays)->toBe($expected['interval_days']);

            $card = new FsrsCardState(
                state: $result->state,
                step: $result->step,
                stability: $result->stability,
                difficulty: $result->difficulty,
                dueAt: $result->dueAt,
                lastReviewAt: $reviewedAt,
                reps: $result->reps,
                lapses: $result->lapses,
            );

            $lastDue = $expectedDue;
        }
    }
});
