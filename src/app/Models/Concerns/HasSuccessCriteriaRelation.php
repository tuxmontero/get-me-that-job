<?php

namespace App\Models\Concerns;

use App\Models\SuccessCriterion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasSuccessCriteriaRelation
{
    /** @return MorphMany<SuccessCriterion, Model> */
    public function successCriteria(): MorphMany
    {
        /** @var MorphMany<SuccessCriterion, Model> $relation */
        $relation = $this->morphMany(SuccessCriterion::class, 'evaluable');

        return $relation;
    }

    public function verdictWeight(): float
    {
        $weight = $this->getAttribute('weight');

        return is_numeric($weight) && (float) $weight > 0 ? (float) $weight : 1.0;
    }

    public function verdictTitle(): string
    {
        foreach (['title', 'name'] as $attribute) {
            $value = $this->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return class_basename($this).' #'.$this->getKey();
    }
}
