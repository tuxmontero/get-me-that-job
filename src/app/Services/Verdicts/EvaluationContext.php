<?php

namespace App\Services\Verdicts;

use App\Models\Target;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

readonly class EvaluationContext
{
    public function __construct(
        public User $user,
        public ?Target $target,
        public CarbonImmutable $now,
        public CarbonImmutable $periodStart,
        public CarbonImmutable $periodEnd,
    ) {}

    public static function make(
        User $user,
        ?Target $target = null,
        CarbonInterface|string|null $now = null,
        CarbonInterface|string|null $periodStart = null,
        CarbonInterface|string|null $periodEnd = null,
    ): self {
        $timezone = (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::parse($now ?? 'now', $timezone)->startOfDay();
        $start = $periodStart !== null
            ? CarbonImmutable::parse($periodStart, $timezone)->startOfDay()
            : $now;
        $end = $periodEnd !== null
            ? CarbonImmutable::parse($periodEnd, $timezone)->endOfDay()
            : $now->endOfDay();

        return new self(
            user: $user,
            target: $target,
            now: $now,
            periodStart: $start,
            periodEnd: $end,
        );
    }

    public function timezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }
}
