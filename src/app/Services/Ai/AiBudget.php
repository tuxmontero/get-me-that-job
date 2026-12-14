<?php

namespace App\Services\Ai;

use App\Models\AiRun;
use App\Models\AiSetting;
use App\Models\Target;
use App\Models\User;
use App\Services\Ai\Exceptions\BudgetExceededException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class AiBudget
{
    public function monthlySpend(User $user, CarbonInterface|string|null $now = null): float
    {
        $now = CarbonImmutable::parse($now ?? 'now', (string) config('app.timezone'));

        return (float) AiRun::query()
            ->where('user_id', $user->id)
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('cost_usd');
    }

    public function targetSpend(User $user, Target $target): float
    {
        return (float) AiRun::query()
            ->where('user_id', $user->id)
            ->where('target_id', $target->id)
            ->sum('cost_usd');
    }

    public function monthlyLimit(User $user): ?float
    {
        $setting = AiSetting::query()->where('user_id', $user->id)->first();
        $value = data_get($setting, 'monthly_budget_usd', config('gmtj.ai.monthly_budget_usd'));

        return is_numeric($value) ? (float) $value : null;
    }

    public function assertCanSpend(User $user, ?Target $target, float $estimatedCost): void
    {
        $monthlyLimit = $this->monthlyLimit($user);

        if ($monthlyLimit !== null && $monthlyLimit > 0) {
            $spent = $this->monthlySpend($user);

            if ($spent + $estimatedCost > $monthlyLimit + 0.000001) {
                throw new BudgetExceededException(__('ai.errors.monthly_budget_exceeded', [
                    'limit' => number_format($monthlyLimit, 2),
                    'spent' => number_format($spent, 2),
                ]));
            }
        }

        if ($target !== null && $target->ai_budget_usd !== null && (float) $target->ai_budget_usd > 0) {
            $spent = $this->targetSpend($user, $target);

            if ($spent + $estimatedCost > (float) $target->ai_budget_usd + 0.000001) {
                throw new BudgetExceededException(__('ai.errors.target_budget_exceeded', [
                    'limit' => number_format((float) $target->ai_budget_usd, 2),
                    'spent' => number_format($spent, 2),
                ]));
            }
        }
    }

    /** @return array<string, float|bool|null> */
    public function status(User $user, ?Target $target = null): array
    {
        $limit = $this->monthlyLimit($user);
        $spent = $this->monthlySpend($user);
        $ratio = $limit !== null && $limit > 0 ? $spent / $limit : null;

        return [
            'monthly_limit' => $limit,
            'monthly_spend' => $spent,
            'monthly_remaining' => $limit !== null ? max(0.0, $limit - $spent) : null,
            'monthly_ratio' => $ratio,
            'warning' => $ratio !== null && $ratio >= (float) config('gmtj.ai.budget_warning_ratio', 0.8),
            'target_limit' => $target?->ai_budget_usd !== null ? (float) $target->ai_budget_usd : null,
            'target_spend' => $target !== null ? $this->targetSpend($user, $target) : null,
        ];
    }
}
