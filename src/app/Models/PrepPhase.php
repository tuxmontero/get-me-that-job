<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PrepPhaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property string $name
 * @property int $order
 */
class PrepPhase extends Model
{
    /** @use HasFactory<PrepPhaseFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'exit_criteria' => 'array',
            'order' => 'integer',
        ];
    }

    /** @return BelongsTo<PrepPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PrepPlan::class, 'prep_plan_id');
    }

    /** @return HasMany<PrepTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(PrepTask::class);
    }

    /** @return HasOne<PhaseGate, $this> */
    public function gate(): HasOne
    {
        return $this->hasOne(PhaseGate::class);
    }
}
