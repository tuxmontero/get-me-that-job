<?php

namespace App\Models;

use App\Enums\PlanStatus;
use Carbon\Carbon;
use Database\Factories\PrepPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property Carbon|null $start_date
 * @property Carbon|null $target_ready_date
 * @property PlanStatus $status
 * @property int $version
 * @property float|null $weekly_hours
 */
class PrepPlan extends Model
{
    /** @use HasFactory<PrepPlanFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
            'weekly_hours' => 'float',
            'start_date' => 'date',
            'target_ready_date' => 'date',
            'focus' => 'array',
            'snapshot' => 'array',
            'committed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PrepPhase, $this> */
    public function phases(): HasMany
    {
        return $this->hasMany(PrepPhase::class);
    }

    /** @return HasMany<PlanVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PlanVersion::class);
    }
}
