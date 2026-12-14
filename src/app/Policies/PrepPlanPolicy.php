<?php

namespace App\Policies;

use App\Models\PrepPlan;
use App\Models\User;

class PrepPlanPolicy
{
    public function view(User $user, PrepPlan $plan): bool
    {
        return $plan->user_id === $user->id;
    }

    public function update(User $user, PrepPlan $plan): bool
    {
        return $plan->user_id === $user->id;
    }

    public function delete(User $user, PrepPlan $plan): bool
    {
        return $plan->user_id === $user->id;
    }
}
