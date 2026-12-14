<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Resource extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cost' => 'float',
            'estimated_hours' => 'float',
            'rating' => 'integer',
            'last_checked_at' => 'datetime',
        ];
    }

    /** @return BelongsToMany<PrepTask, $this> */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(PrepTask::class);
    }
}
