<?php

namespace App\Models;

use App\Enums\PeriodClosedBy;
use App\Enums\PeriodType;
use App\Enums\Verdict;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property Verdict $verdict
 * @property float $score
 * @property string $period_key
 */
class PeriodVerdict extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_type' => PeriodType::class,
            'score' => 'float',
            'verdict' => Verdict::class,
            'breakdown' => 'array',
            'closed_at' => 'datetime',
            'closed_by' => PeriodClosedBy::class,
            'is_override' => 'boolean',
            'had_moved_goalposts' => 'boolean',
            'reopened_count' => 'integer',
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

    /** @return BelongsToMany<Target, $this> */
    public function targets(): BelongsToMany
    {
        return $this->belongsToMany(Target::class, 'period_verdict_target')->withPivot('weight');
    }
}
