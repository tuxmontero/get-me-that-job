<?php

namespace App\Contracts;

use App\Models\SuccessCriterion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

interface HasSuccessCriteria
{
    /** @return MorphMany<SuccessCriterion, Model> */
    public function successCriteria(): MorphMany;

    public function verdictWeight(): float;

    public function verdictTitle(): string;
}
