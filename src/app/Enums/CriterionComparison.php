<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum CriterionComparison: string implements HasLabel
{
    use HasEnumLabel;

    case Gte = 'gte';
    case Lte = 'lte';
    case Eq = 'eq';
}
