<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSkillLevel extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<UserSkill, $this> */
    public function userSkill(): BelongsTo
    {
        return $this->belongsTo(UserSkill::class);
    }
}
