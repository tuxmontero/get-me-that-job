<?php

namespace App\Services\Domain;

use App\Models\Target;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class CapacityPlanner
{
    /**
     * @param  iterable<int, mixed>  $tasks
     */
    public function assess(
        float $weeklyHours,
        CarbonInterface|string $start,
        CarbonInterface|string $targetDate,
        iterable $tasks,
    ): CapacityReport {
        $timezone = (string) config('app.timezone', 'UTC');
        $start = CarbonImmutable::parse($start, $timezone)->startOfDay();
        $targetDate = CarbonImmutable::parse($targetDate, $timezone)->startOfDay();
        $weeklyHours = max(0.0, $weeklyHours);

        $taskHours = [];
        $requiredHours = 0.0;

        foreach ($tasks as $task) {
            $hours = $this->hoursFor($task);
            $taskHours[] = $hours;
            $requiredHours += $hours;
        }

        $availableDays = max(0.0, (float) $start->diffInDays($targetDate, false));
        $availableWeeks = $availableDays / 7;
        $availableHours = $availableWeeks * $weeklyHours;
        $fits = $requiredHours <= $availableHours + 0.0001;
        $surplus = max(0.0, $availableHours - $requiredHours);
        $deficit = max(0.0, $requiredHours - $availableHours);
        $weeksNeeded = $weeklyHours > 0 ? $requiredHours / $weeklyHours : null;
        $projectedFinish = $weeksNeeded === null
            ? null
            : $start->addDays((int) ceil($weeksNeeded * 7));

        $options = [];

        if (! $fits) {
            $options[] = [
                'type' => 'move_date',
                'projected_date' => $projectedFinish?->toDateString(),
                'extra_days' => $projectedFinish !== null ? max(0, (int) $start->diffInDays($projectedFinish, false) - (int) $availableDays) : null,
            ];

            $options[] = [
                'type' => 'reduce_scope',
                'hours_to_cut' => round($deficit, 2),
            ];

            $options[] = [
                'type' => 'increase_hours',
                'weekly_hours_needed' => $availableWeeks > 0 ? round($requiredHours / $availableWeeks, 2) : null,
            ];
        }

        return new CapacityReport(
            weeklyHours: $weeklyHours,
            requiredHours: $requiredHours,
            availableHours: $availableHours,
            availableWeeks: $availableWeeks,
            fits: $fits,
            surplusHours: $surplus,
            deficitHours: $deficit,
            weeksNeeded: $weeksNeeded,
            projectedFinish: $projectedFinish,
            options: $options,
            taskHours: $taskHours,
        );
    }

    /** @param iterable<int, mixed> $tasks */
    public function forTarget(Target $target, iterable $tasks, CarbonInterface|string|null $start = null): CapacityReport
    {
        return $this->assess(
            weeklyHours: (float) ($target->weekly_hours_allocation ?? 0),
            start: $start ?? now(),
            targetDate: $target->target_ready_date ?? now(),
            tasks: $tasks,
        );
    }

    protected function hoursFor(mixed $task): float
    {
        if (is_array($task)) {
            return max(0.0, (float) ($task['estimated_hours'] ?? $task['hours'] ?? 0));
        }

        if (is_object($task) && isset($task->estimated_hours)) {
            return max(0.0, (float) $task->estimated_hours);
        }

        return 0.0;
    }
}
