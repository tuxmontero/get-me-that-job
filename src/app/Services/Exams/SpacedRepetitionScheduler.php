<?php

namespace App\Services\Exams;

use App\Enums\ReviewRating;
use App\Models\ReviewCard;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class SpacedRepetitionScheduler
{
    public function review(ReviewCard $card, ReviewRating $rating, CarbonInterface|string|null $now = null): ReviewSchedule
    {
        return $this->schedule([
            'ease_factor' => (float) $card->ease_factor,
            'interval_days' => (int) $card->interval_days,
            'repetitions' => (int) $card->repetitions,
            'difficulty' => (float) $card->difficulty,
            'lapses' => (int) $card->lapses,
        ], $rating, $now);
    }

    /** @param array<string, mixed> $state */
    public function schedule(array $state, ReviewRating $rating, CarbonInterface|string|null $now = null): ReviewSchedule
    {
        $timezone = (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::parse($now ?? 'now', $timezone);

        $ease = (float) ($state['ease_factor'] ?? config('gmtj.spaced_repetition.initial_ease', 2.5));
        $interval = max(0, (int) ($state['interval_days'] ?? 0));
        $repetitions = max(0, (int) ($state['repetitions'] ?? 0));
        $difficulty = (float) ($state['difficulty'] ?? 5);
        $lapses = max(0, (int) ($state['lapses'] ?? 0));

        $minEase = (float) config('gmtj.spaced_repetition.minimum_ease', 1.3);
        $hardMultiplier = (float) config('gmtj.spaced_repetition.hard_multiplier', 1.2);
        $easyBonus = (float) config('gmtj.spaced_repetition.easy_bonus', 1.3);

        switch ($rating) {
            case ReviewRating::Again:
                $interval = (int) config('gmtj.spaced_repetition.again_interval_days', 1);
                $repetitions = 0;
                $ease -= 0.2;
                $difficulty += 1;
                $lapses++;
                break;
            case ReviewRating::Hard:
                $interval = max(1, (int) round(max($interval, 1) * $hardMultiplier));
                $repetitions++;
                $ease -= 0.15;
                $difficulty += 0.5;
                break;
            case ReviewRating::Good:
                if ($repetitions === 0) {
                    $interval = 1;
                } elseif ($repetitions === 1) {
                    $interval = 3;
                } else {
                    $interval = max(1, (int) round(max($interval, 1) * $ease));
                }
                $repetitions++;
                break;
            case ReviewRating::Easy:
                $interval = max(3, (int) round(max($interval, 1) * $ease * $easyBonus));
                $repetitions++;
                $ease += 0.15;
                $difficulty -= 0.5;
                break;
        }

        $ease = max($minEase, min(3.0, $ease));
        $difficulty = max(1.0, min(10.0, $difficulty));

        return new ReviewSchedule(
            easeFactor: $ease,
            intervalDays: $interval,
            repetitions: $repetitions,
            stability: (float) $interval,
            difficulty: $difficulty,
            dueAt: $now->addDays($interval),
            lapses: $lapses,
        );
    }

    public function apply(ReviewCard $card, ReviewRating $rating, CarbonInterface|string|null $now = null): ReviewSchedule
    {
        $schedule = $this->review($card, $rating, $now);

        $card->update([
            'ease_factor' => $schedule->easeFactor,
            'interval_days' => $schedule->intervalDays,
            'repetitions' => $schedule->repetitions,
            'stability' => $schedule->stability,
            'difficulty' => $schedule->difficulty,
            'due_at' => $schedule->dueAt,
            'lapses' => $schedule->lapses,
            'last_reviewed_at' => $now ?? now(),
        ]);

        return $schedule;
    }
}
