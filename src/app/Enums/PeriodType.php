<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PeriodType: string implements HasLabel
{
    use HasEnumLabel;

    case Day = 'day';
    case Week = 'week';
    case Phase = 'phase';
    case Target = 'target';
}
