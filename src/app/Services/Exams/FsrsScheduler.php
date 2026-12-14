<?php

namespace App\Services\Exams;

use App\Enums\ReviewRating;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class FsrsScheduler
{
    /** @var array<int, float> */
    public const DEFAULT_PARAMETERS = [
        0.212, 1.2931, 2.3065, 8.2956, 6.4133, 0.8334, 3.0194, 0.001,
        1.8722, 0.1666, 0.796, 1.4835, 0.0614, 0.2629, 1.6483, 0.6014,
        1.8729, 0.5425, 0.0912, 0.0658, 0.1542,
    ];

    /** @var array<int, float> */
    protected array $parameters;

    protected float $decay;

    protected float $factor;

    protected float $desiredRetention;

    protected int $maximumInterval;

    protected bool $enableFuzzing;

    /** @var array<int, int> minutes */
    protected array $learningSteps;

    /** @var array<int, int> minutes */
    protected array $relearningSteps;

    protected int $dayCutoffHour;

    protected string $timezone;

    /**
     * @param  array<int, float>|null  $parameters
     * @param  array<int, int>|null  $learningSteps
     * @param  array<int, int>|null  $relearningSteps
     */
    public function __construct(
        ?array $parameters = null,
        ?float $desiredRetention = null,
        ?int $maximumInterval = null,
        ?bool $enableFuzzing = null,
        ?array $learningSteps = null,
        ?array $relearningSteps = null,
        ?int $dayCutoffHour = null,
        ?string $timezone = null,
    ) {
        $this->parameters = $parameters ?? self::DEFAULT_PARAMETERS;
        $this->desiredRetention = min(0.99, max(0.7, $desiredRetention ?? (float) config('gmtj.fsrs.desired_retention', 0.9)));
        $this->maximumInterval = max(1, $maximumInterval ?? (int) config('gmtj.fsrs.maximum_interval', 36500));
        $this->enableFuzzing = $enableFuzzing ?? (bool) config('gmtj.fsrs.enable_fuzzing', true);
        $this->learningSteps = $learningSteps ?? config('gmtj.fsrs.learning_steps', [1, 10]);
        $this->relearningSteps = $relearningSteps ?? config('gmtj.fsrs.relearning_steps', [10]);
        $this->dayCutoffHour = max(0, min(23, $dayCutoffHour ?? (int) config('gmtj.fsrs.day_cutoff_hour', 4)));
        $this->timezone = $timezone ?? (string) config('app.timezone', 'UTC');
        $this->decay = -$this->parameters[20];
        $this->factor = 0.9 ** (1 / $this->decay) - 1;
    }

    public function review(FsrsCardState $card, ReviewRating $rating, CarbonInterface|string|null $reviewedAt = null, bool $fuzz = false): FsrsReviewResult
    {
        $at = CarbonImmutable::parse($reviewedAt ?? 'now', $this->timezone);
        $ratingValue = match ($rating) {
            ReviewRating::Again => 1,
            ReviewRating::Hard => 2,
            ReviewRating::Good => 3,
            ReviewRating::Easy => 4,
        };
        $stateBefore = $card->state;
        $state = 'review';
        $interval = null;
        $stability = $card->stability;
        $difficulty = $card->difficulty;
        $step = $card->step ?? 0;
        $lapses = $card->lapses;
        $reps = $card->reps + 1;
        $elapsedDays = $card->lastReviewAt !== null ? max(0, (int) floor($card->lastReviewAt->diffInDays($at))) : 0;

        $intervalMinutes = null;

        switch ($card->state) {
            case 'new':
            case 'learning':
                if ($stability === null || $difficulty === null) {
                    $stability = $this->initialStability($ratingValue);
                    $difficulty = $this->initialDifficulty($ratingValue);
                } elseif ($card->lastReviewAt !== null && $elapsedDays < 1) {
                    $stability = $this->shortTermStability($stability, $ratingValue);
                    $difficulty = $this->nextDifficulty($difficulty, $ratingValue);
                } else {
                    $stability = $this->nextStability($stability, $difficulty, $this->retrievability($card, $at), $ratingValue);
                    $difficulty = $this->nextDifficulty($difficulty, $ratingValue);
                }

                if ($this->learningSteps === [] || ($step >= count($this->learningSteps) && $ratingValue >= 2)) {
                    $state = 'review';
                    $step = null;
                    $interval = $this->nextInterval($stability);
                } else {
                    $state = 'learning';

                    if ($ratingValue === 1) {
                        $step = 0;
                        $intervalMinutes = $this->learningSteps[0];
                    } elseif ($ratingValue === 2) {
                        if ($step === 0 && count($this->learningSteps) === 1) {
                            $intervalMinutes = (int) round($this->learningSteps[0] * 1.5);
                        } elseif ($step === 0 && count($this->learningSteps) >= 2) {
                            $intervalMinutes = (int) round(($this->learningSteps[0] + $this->learningSteps[1]) / 2);
                        } else {
                            $intervalMinutes = $this->learningSteps[$step] ?? end($this->learningSteps);
                        }
                    } elseif ($ratingValue === 3) {
                        if ($step + 1 >= count($this->learningSteps)) {
                            $state = 'review';
                            $step = null;
                            $interval = $this->nextInterval($stability);
                        } else {
                            $step++;
                            $intervalMinutes = $this->learningSteps[$step];
                        }
                    } else {
                        $state = 'review';
                        $step = null;
                        $interval = $this->nextInterval($stability);
                    }
                }

                if ($ratingValue === 1) {
                    $lapses = 0;
                }

                break;

            case 'review':
                if ($stability === null || $difficulty === null) {
                    $stability = $this->initialStability($ratingValue);
                    $difficulty = $this->initialDifficulty($ratingValue);
                } elseif ($elapsedDays < 1) {
                    $stability = $this->shortTermStability($stability, $ratingValue);
                } else {
                    $stability = $this->nextStability($stability, $difficulty, $this->retrievability($card, $at), $ratingValue);
                }

                $difficulty = $this->nextDifficulty($difficulty, $ratingValue);

                if ($ratingValue === 1) {
                    $lapses++;
                    if ($this->relearningSteps === []) {
                        $state = 'review';
                        $step = null;
                        $interval = $this->nextInterval($stability);
                    } else {
                        $state = 'relearning';
                        $step = 0;
                        $intervalMinutes = $this->relearningSteps[0];
                    }
                } else {
                    $state = 'review';
                    $step = null;
                    $interval = $this->nextInterval($stability);
                }
                break;

            case 'relearning':
                if ($stability === null || $difficulty === null) {
                    $stability = $this->initialStability($ratingValue);
                    $difficulty = $this->initialDifficulty($ratingValue);
                } elseif ($elapsedDays < 1) {
                    $stability = $this->shortTermStability($stability, $ratingValue);
                    $difficulty = $this->nextDifficulty($difficulty, $ratingValue);
                } else {
                    $stability = $this->nextStability($stability, $difficulty, $this->retrievability($card, $at), $ratingValue);
                    $difficulty = $this->nextDifficulty($difficulty, $ratingValue);
                }

                if ($this->relearningSteps === [] || ($step >= count($this->relearningSteps) && $ratingValue >= 2)) {
                    $state = 'review';
                    $step = null;
                    $interval = $this->nextInterval($stability);
                } else {
                    $state = 'relearning';

                    if ($ratingValue === 1) {
                        $step = 0;
                        $intervalMinutes = $this->relearningSteps[0];
                        $lapses++;
                    } elseif ($ratingValue === 2) {
                        if ($step === 0 && count($this->relearningSteps) === 1) {
                            $intervalMinutes = (int) round($this->relearningSteps[0] * 1.5);
                        } else {
                            $intervalMinutes = $this->relearningSteps[$step] ?? end($this->relearningSteps);
                        }
                    } elseif ($ratingValue === 3) {
                        if ($step + 1 >= count($this->relearningSteps)) {
                            $state = 'review';
                            $step = null;
                            $interval = $this->nextInterval($stability);
                        } else {
                            $step++;
                            $intervalMinutes = $this->relearningSteps[$step];
                        }
                    } else {
                        $state = 'review';
                        $step = null;
                        $interval = $this->nextInterval($stability);
                    }
                }
                break;

            default:
                $state = 'learning';
                $stability = $this->initialStability($ratingValue);
                $difficulty = $this->initialDifficulty($ratingValue);
                $step = 0;
                $intervalMinutes = $this->learningSteps[0] ?? 1;
        }

        $stability = max(0.001, $stability);
        $difficulty = max(1.0, min(10.0, $difficulty));

        if ($intervalMinutes !== null) {
            $dueAt = $at->addMinutes($intervalMinutes);
            $intervalDays = 0;
        } else {
            $intervalDays = $interval ?? $this->nextInterval($stability);
            if ($fuzz && $this->enableFuzzing) {
                $intervalDays = $this->fuzzedInterval($intervalDays);
            }
            $dueAt = $this->dueDate($at, $intervalDays);
        }

        return new FsrsReviewResult(
            state: $state,
            step: $step ?? null,
            stability: $stability,
            difficulty: $difficulty,
            dueAt: $dueAt,
            intervalDays: $intervalDays,
            elapsedDays: $elapsedDays,
            reps: $reps,
            lapses: $lapses,
            stateBefore: $stateBefore,
        );
    }

    public function retrievability(FsrsCardState $card, CarbonInterface|string|null $at = null): float
    {
        if ($card->lastReviewAt === null || $card->stability === null || $card->stability <= 0) {
            return 0.0;
        }

        $at = CarbonImmutable::parse($at ?? 'now', $this->timezone);
        $elapsed = max(0, (int) floor($card->lastReviewAt->diffInDays($at)));

        return (1 + $this->factor * $elapsed / $card->stability) ** $this->decay;
    }

    protected function initialStability(int $rating): float
    {
        return max(0.001, min(100.0, $this->parameters[$rating - 1]));
    }

    protected function initialDifficulty(int $rating): float
    {
        return max(1.0, min(10.0, $this->parameters[4] - exp($this->parameters[5] * ($rating - 1)) + 1));
    }

    protected function nextDifficulty(float $difficulty, int $rating): float
    {
        $arg1 = $this->parameters[4] - exp($this->parameters[5] * 3) + 1;
        $delta = -($this->parameters[6] * ($rating - 3));
        $arg2 = $difficulty + ((10.0 - $difficulty) * $delta / 9.0);
        $next = $this->parameters[7] * $arg1 + (1 - $this->parameters[7]) * $arg2;

        return max(1.0, min(10.0, $next));
    }

    protected function shortTermStability(float $stability, int $rating): float
    {
        $increase = exp($this->parameters[17] * ($rating - 3 + $this->parameters[18])) * ($stability ** -$this->parameters[19]);

        if ($rating >= 2) {
            $increase = max(1.0, $increase);
        }

        return max(0.001, $stability * $increase);
    }

    protected function nextStability(float $stability, float $difficulty, float $retrievability, int $rating): float
    {
        if ($rating === 1) {
            $next = min(
                $this->parameters[11]
                    * ($difficulty ** -$this->parameters[12])
                    * ((($stability + 1) ** $this->parameters[13]) - 1)
                    * exp((1 - $retrievability) * $this->parameters[14]),
                $stability / exp($this->parameters[17] * $this->parameters[18]),
            );
        } else {
            $hardPenalty = $rating === 2 ? $this->parameters[15] : 1;
            $easyBonus = $rating === 4 ? $this->parameters[16] : 1;
            $next = $stability * (1 + exp($this->parameters[8]) * (11 - $difficulty)
                * ($stability ** -$this->parameters[9])
                * (exp((1 - $retrievability) * $this->parameters[10]) - 1)
                * $hardPenalty * $easyBonus);
        }

        return max(0.001, $next);
    }

    protected function nextInterval(float $stability): int
    {
        $interval = (int) round(($stability / $this->factor) * (($this->desiredRetention ** (1 / $this->decay)) - 1));

        return max(1, min($this->maximumInterval, $interval));
    }

    protected function fuzzedInterval(int $interval): int
    {
        if ($interval < 3) {
            return $interval;
        }

        $delta = 1.0;
        foreach ([[2.5, 7.0, 0.15], [7.0, 20.0, 0.1], [20.0, INF, 0.05]] as [$start, $end, $factor]) {
            $delta += $factor * max(min((float) $interval, $end) - $start, 0.0);
        }

        $min = max(2, (int) round($interval - $delta));
        $max = min($this->maximumInterval, (int) round($interval + $delta));
        $min = min($min, $max);

        return random_int($min, $max);
    }

    protected function dueDate(CarbonImmutable $at, int $days): CarbonImmutable
    {
        $date = $at->setTimezone($this->timezone)->startOfDay()->addDays($days);

        return $date->setTime($this->dayCutoffHour, 0);
    }
}
