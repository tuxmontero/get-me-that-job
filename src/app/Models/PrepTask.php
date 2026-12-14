<?php

namespace App\Models;

use App\Contracts\HasSuccessCriteria;
use App\Enums\PrepTaskStatus;
use App\Enums\PrepTaskType;
use App\Models\Concerns\HasSuccessCriteriaRelation;
use Carbon\Carbon;
use Database\Factories\PrepTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property PrepTaskStatus $status
 * @property PrepTaskType $type
 * @property Carbon|null $due_date
 * @property float|null $estimated_hours
 * @property float|null $actual_hours
 * @property string $title
 * @property int|null $prep_phase_id
 */
class PrepTask extends Model implements HasSuccessCriteria
{
    /** @use HasFactory<PrepTaskFactory> */
    use HasFactory, HasSuccessCriteriaRelation, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => PrepTaskType::class,
            'status' => PrepTaskStatus::class,
            'estimated_hours' => 'float',
            'actual_hours' => 'float',
            'due_date' => 'date',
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

    /** @return BelongsTo<PrepPhase, $this> */
    public function phase(): BelongsTo
    {
        return $this->belongsTo(PrepPhase::class, 'prep_phase_id');
    }

    /** @return BelongsTo<Requirement, $this> */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Requirement::class);
    }

    /** @return BelongsTo<Gap, $this> */
    public function gap(): BelongsTo
    {
        return $this->belongsTo(Gap::class);
    }

    /** @return BelongsToMany<Target, $this> */
    public function targets(): BelongsToMany
    {
        return $this->belongsToMany(Target::class, 'prep_task_target')->withPivot('hours_shared');
    }

    /** @return BelongsToMany<\App\Models\Resource, $this> */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class);
    }
}
