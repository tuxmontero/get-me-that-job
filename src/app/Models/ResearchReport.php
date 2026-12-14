<?php

namespace App\Models;

use App\Enums\ResearchKind;
use App\Enums\ResearchReportStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ResearchKind $kind
 * @property ResearchReportStatus $status
 * @property Carbon|null $generated_at
 * @property string|null $summary
 */
class ResearchReport extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => ResearchKind::class,
            'status' => ResearchReportStatus::class,
            'generated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Target, $this> */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    /** @return BelongsTo<AiRun, $this> */
    public function aiRun(): BelongsTo
    {
        return $this->belongsTo(AiRun::class);
    }

    /** @return HasMany<ResearchFinding, $this> */
    public function findings(): HasMany
    {
        return $this->hasMany(ResearchFinding::class);
    }
}
