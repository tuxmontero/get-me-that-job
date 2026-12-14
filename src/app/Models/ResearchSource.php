<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ResearchSource extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['retrieved_at' => 'datetime'];
    }

    /** @return BelongsToMany<ResearchFinding, $this> */
    public function findings(): BelongsToMany
    {
        return $this->belongsToMany(ResearchFinding::class);
    }
}
