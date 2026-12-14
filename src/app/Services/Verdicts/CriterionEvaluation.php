<?php

namespace App\Services\Verdicts;

use App\Enums\CriterionResult;

readonly class CriterionEvaluation
{
    public function __construct(
        public CriterionResult $result,
        public ?float $measuredValue = null,
        public string $note = '',
    ) {}
}
