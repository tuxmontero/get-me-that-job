<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PhaseGateStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Open = 'open';
    case Passed = 'passed';
    case PassedWithDebt = 'passed_with_debt';
    case Extended = 'extended';
}
