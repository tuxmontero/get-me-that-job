<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum CriterionResult: string implements HasLabel
{
    use HasEnumLabel;

    case Pending = 'pending';
    case Pass = 'pass';
    case Partial = 'partial';
    case Fail = 'fail';
}
