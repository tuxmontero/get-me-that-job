<?php

namespace App\Services\Periods;

use App\Enums\PeriodClosedBy;
use App\Enums\TargetStatus;
use App\Models\DailyCommitment;
use App\Models\PeriodVerdict;
use App\Models\Target;
use App\Models\User;
use App\Models\WeeklyObjective;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\VerdictEngine;
use Carbon\CarbonImmutable;

class PeriodCloser
{
    public function __construct(protected VerdictEngine $engine) {}

    public function closeAll(?User $onlyUser = null): int
    {
        $users = $onlyUser !== null ? collect([$onlyUser]) : User::query()->orderBy('id')->get();
        $closed = 0;

        foreach ($users as $user) {
            $closed += $this->closeDaily($user);
            $closed += $this->closeWeekly($user);
        }

        return $closed;
    }

    public function closeDaily(User $user): int
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::now($timezone);
        $grace = max(0, (int) config('gmtj.periods.grace_hours', 24));
        $closed = 0;

        $targets = Target::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', [
                TargetStatus::Accepted->value, TargetStatus::Rejected->value, TargetStatus::Withdrawn->value,
            ])
            ->get();

        foreach ($targets as $target) {
            $dates = DailyCommitment::query()
                ->where('target_id', $target->id)
                ->where('commit_date', '<', $now->toDateString())
                ->distinct()
                ->orderBy('commit_date')
                ->pluck('commit_date');

            foreach ($dates as $date) {
                $day = CarbonImmutable::parse($date, $timezone)->startOfDay();
                $closesAt = $day->endOfDay()->addHours($grace);

                if ($now->lt($closesAt)) {
                    continue;
                }

                $key = ['user_id' => $user->id, 'target_id' => $target->id, 'period_type' => 'day', 'period_key' => $day->toDateString()];

                if (PeriodVerdict::query()->where($key)->exists()) {
                    continue;
                }

                $commitments = DailyCommitment::query()
                    ->where('target_id', $target->id)
                    ->whereDate('commit_date', $day->toDateString())
                    ->get();

                if ($commitments->isEmpty()) {
                    continue;
                }

                $outcome = $this->engine->evaluateItems(
                    $commitments,
                    EvaluationContext::make($user, $target, now: $day->endOfDay(), periodStart: $day, periodEnd: $day->endOfDay()),
                );

                PeriodVerdict::query()->updateOrCreate($key, [
                    'score' => $outcome->score,
                    'verdict' => $outcome->verdict,
                    'breakdown' => $outcome->toArray(),
                    'closed_at' => $closesAt,
                    'closed_by' => PeriodClosedBy::Scheduler,
                ]);

                $closed++;
            }
        }

        return $closed;
    }

    public function closeWeekly(User $user): int
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::now($timezone);
        $grace = max(0, (int) config('gmtj.periods.grace_hours', 24));
        $closed = 0;

        $targets = Target::query()->where('user_id', $user->id)->get();

        foreach ($targets as $target) {
            $weeks = WeeklyObjective::query()
                ->where('target_id', $target->id)
                ->distinct()
                ->orderBy('week_start')
                ->pluck('week_start');

            foreach ($weeks as $weekStartRaw) {
                $weekStart = CarbonImmutable::parse($weekStartRaw, $timezone)->startOfWeek();
                $weekEnd = $weekStart->endOfWeek();
                $closesAt = $weekEnd->addHours($grace);

                if ($now->lt($closesAt)) {
                    continue;
                }

                $key = ['user_id' => $user->id, 'target_id' => $target->id, 'period_type' => 'week', 'period_key' => $weekStart->toDateString()];

                if (PeriodVerdict::query()->where($key)->exists()) {
                    continue;
                }

                $objectives = WeeklyObjective::query()
                    ->where('target_id', $target->id)
                    ->whereDate('week_start', $weekStart->toDateString())
                    ->get();

                if ($objectives->isEmpty()) {
                    continue;
                }

                $outcome = $this->engine->evaluateItems(
                    $objectives,
                    EvaluationContext::make($user, $target, now: $weekEnd, periodStart: $weekStart, periodEnd: $weekEnd),
                );

                PeriodVerdict::query()->updateOrCreate($key, [
                    'score' => $outcome->score,
                    'verdict' => $outcome->verdict,
                    'breakdown' => $outcome->toArray(),
                    'closed_at' => $closesAt,
                    'closed_by' => PeriodClosedBy::Scheduler,
                ]);

                $closed++;
            }
        }

        return $closed;
    }
}
