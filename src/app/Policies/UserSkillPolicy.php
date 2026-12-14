<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserSkill;

class UserSkillPolicy
{
    public function view(User $user, UserSkill $skill): bool
    {
        return $skill->user_id === $user->id;
    }

    public function update(User $user, UserSkill $skill): bool
    {
        return $skill->user_id === $user->id;
    }

    public function delete(User $user, UserSkill $skill): bool
    {
        return $skill->user_id === $user->id;
    }
}
