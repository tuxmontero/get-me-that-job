<?php

namespace App\Models;

use App\Contracts\HasSuccessCriteria;
use App\Models\Concerns\HasSuccessCriteriaRelation;
use Database\Factories\WeeklyObjectiveFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WeeklyObjective extends Model implements HasSuccessCriteria
{
    /** @use HasFactory<WeeklyObjectiveFactory> */
    use HasFactory, HasSuccessCriteriaRelation, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'order' => 'integer',
            'weight' => 'float',
            'locked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}
