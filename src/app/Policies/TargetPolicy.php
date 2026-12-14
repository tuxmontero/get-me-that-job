<?php

namespace App\Policies;

use App\Models\Target;
use App\Models\User;

class TargetPolicy
{
    public function view(User $user, Target $target): bool
    {
        return $target->user_id === $user->id;
    }

    public function update(User $user, Target $target): bool
    {
        return $target->user_id === $user->id;
    }

    public function delete(User $user, Target $target): bool
    {
        return $target->user_id === $user->id;
    }
}
