<?php

namespace App\Models;

use App\Contracts\HasSuccessCriteria;
use App\Enums\PhaseGateStatus;
use App\Models\Concerns\HasSuccessCriteriaRelation;
use Database\Factories\PhaseGateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property PhaseGateStatus $status
 */
class PhaseGate extends Model implements HasSuccessCriteria
{
    /** @use HasFactory<PhaseGateFactory> */
    use HasFactory, HasSuccessCriteriaRelation, SoftDeletes;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PhaseGateStatus::class,
            'reviewed_on' => 'date',
        ];
    }

    /** @return BelongsTo<PrepPhase, $this> */
    public function phase(): BelongsTo
    {
        return $this->belongsTo(PrepPhase::class, 'prep_phase_id');
    }

    public function verdictTitle(): string
    {
        return (string) ($this->phase()->value('name') ?? 'Phase').' gate';
    }
}
