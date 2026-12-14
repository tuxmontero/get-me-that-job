<?php

namespace App\Models;

use App\Enums\CriterionComparison;
use App\Enums\CriterionResult;
use App\Enums\CriterionType;
use Carbon\Carbon;
use Database\Factories\SuccessCriterionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property CriterionType $type
 * @property CriterionResult $result
 * @property CriterionComparison $comparison
 * @property Carbon|null $deadline_at
 * @property float|null $measured_value
 * @property float|null $target_value
 */
class SuccessCriterion extends Model
{
    /** @use HasFactory<SuccessCriterionFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => CriterionType::class,
            'is_mandatory' => 'boolean',
            'weight' => 'float',
            'target_value' => 'float',
            'partial_value' => 'float',
            'comparison' => CriterionComparison::class,
            'deadline_at' => 'datetime',
            'count_query' => 'array',
            'settings' => 'array',
            'locked_at' => 'datetime',
            'result' => CriterionResult::class,
            'measured_value' => 'float',
            'evaluated_at' => 'datetime',
        ];
    }

    public function typeValue(): CriterionType
    {
        $value = $this->getAttribute('type');

        return $value instanceof CriterionType ? $value : CriterionType::from((string) $value);
    }

    public function resultValue(): CriterionResult
    {
        $value = $this->getAttribute('result');

        return $value instanceof CriterionResult ? $value : CriterionResult::from((string) $value);
    }

    public function comparisonValue(): CriterionComparison
    {
        $value = $this->getAttribute('comparison');

        return $value instanceof CriterionComparison ? $value : CriterionComparison::from((string) $value);
    }

    /** @return array<string, mixed>|null */
    public function countQueryData(): ?array
    {
        $value = $this->getAttribute('count_query');

        return is_array($value) ? $value : null;
    }

    /** @return MorphTo<Model, $this> */
    public function evaluable(): MorphTo
    {
        return $this->morphTo();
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

    /** @return HasMany<CriterionEvidence, $this> */
    public function evidence(): HasMany
    {
        return $this->hasMany(CriterionEvidence::class);
    }

    /** @return HasMany<CriterionRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(CriterionRevision::class);
    }

    public function hasEvidence(): bool
    {
        return $this->evidence()->exists();
    }

    public function hasConfirmation(): bool
    {
        return $this->evidence()
            ->where('type', 'confirmation')
            ->whereNotNull('confirmed_by')
            ->exists();
    }
}
