<?php

namespace App\Services\Planning;

use App\Models\Target;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WeeklyHoursAllocator
{
    /** @var array<int, string> */
    public const RELEASED_STATUSES = ['on_hold', 'rejected', 'withdrawn', 'accepted'];

    public function total(User $user): float
    {
        return max(0.0, (float) ($user->weekly_hours_available ?? 0));
    }

    /** @return Collection<int, Target> */
    public function activeTargets(User $user): Collection
    {
        return $user->targets()
            ->whereNotIn('status', self::RELEASED_STATUSES)
            ->orderBy('id')
            ->get();
    }

    public function allocated(User $user, ?Target $excluding = null): float
    {
        return (float) $this->activeTargets($user)
            ->when($excluding !== null, fn (Collection $targets): Collection => $targets->where('id', '!=', $excluding->id))
            ->sum(fn (Target $target): float => (float) ($target->weekly_hours_allocation ?? 0));
    }

    public function sharedHours(User $user): float
    {
        return (float) DB::table('prep_task_target')
            ->join('targets', 'targets.id', '=', 'prep_task_target.target_id')
            ->where('targets.user_id', $user->id)
            ->whereNotIn('targets.status', self::RELEASED_STATUSES)
            ->sum('prep_task_target.hours_shared');
    }

    public function assertCanAllocate(User $user, Target $target, float $hours): void
    {
        $total = $this->total($user);

        if ($total <= 0) {
            return;
        }

        $allocated = $this->allocated($user, $target);

        if ($allocated + max(0.0, $hours) > $total + 0.0001) {
            throw new AllocationExceededException(__('work_context.hours.errors.over_allocated', [
                'total' => number_format($total, 1),
                'allocated' => number_format($allocated + max(0.0, $hours), 1),
            ]));
        }
    }

    public function setAllocation(User $user, Target $target, float $hours): void
    {
        $this->assertCanAllocate($user, $target, $hours);

        $target->update([
            'weekly_hours_allocation' => max(0.0, $hours),
            'weekly_hours' => max(0.0, $hours),
        ]);
    }

    /** @return array<string, mixed> */
    public function summary(User $user): array
    {
        $targets = $this->activeTargets($user);
        $total = $this->total($user);
        $allocated = (float) $targets->sum(fn (Target $target): float => (float) ($target->weekly_hours_allocation ?? 0));
        $shared = $this->sharedHours($user);

        return [
            'total' => $total,
            'allocated' => $allocated,
            'shared' => $shared,
            'remaining' => max(0.0, $total - $allocated),
            'over' => $total > 0 && $allocated > $total + 0.0001,
            'over_by' => max(0.0, $allocated - $total),
            'targets' => $targets,
            'released' => $user->targets()->whereIn('status', self::RELEASED_STATUSES)->get(),
            'suggestion' => $targets->isNotEmpty() && $total > 0
                ? round(max(0.0, $total - $allocated) / max(1, $targets->count()), 2)
                : null,
        ];
    }
}
