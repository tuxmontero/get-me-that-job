<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanVersion extends Model
{
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'version' => 'integer'];
    }

    /** @return BelongsTo<PrepPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PrepPlan::class, 'prep_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
