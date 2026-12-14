<?php

namespace App\Models;

use App\Enums\CriterionEvidenceType;
use Database\Factories\CriterionEvidenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CriterionEvidence extends Model
{
    /** @use HasFactory<CriterionEvidenceFactory> */
    use HasFactory;

    protected $table = 'criterion_evidence';

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => CriterionEvidenceType::class,
            'attached_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SuccessCriterion, $this> */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(SuccessCriterion::class, 'success_criterion_id');
    }

    /** @return BelongsTo<Contact, $this> */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'confirmed_by');
    }
}
