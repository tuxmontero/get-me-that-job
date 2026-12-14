<?php

namespace App\Models;

use Database\Factories\CriterionRevisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CriterionRevision extends Model
{
    /** @use HasFactory<CriterionRevisionFactory> */
    use HasFactory;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'revised_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SuccessCriterion, $this> */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(SuccessCriterion::class, 'success_criterion_id');
    }
}
