<?php

namespace App\Services\Verdicts;

use App\Enums\CriterionResult;
use App\Enums\CriterionType;

readonly class CriterionOutcome
{
    public function __construct(
        public int $criterionId,
        public CriterionType $type,
        public CriterionResult $result,
        public float $score,
        public bool $isMandatory,
        public float $weight,
        public ?float $measuredValue,
        public string $note,
        public bool $hadRevision,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'criterion_id' => $this->criterionId,
            'type' => $this->type->value,
            'result' => $this->result->value,
            'score' => $this->score,
            'mandatory' => $this->isMandatory,
            'weight' => $this->weight,
            'measured_value' => $this->measuredValue,
            'note' => $this->note,
            'had_moved_goalposts' => $this->hadRevision,
        ];
    }
}
