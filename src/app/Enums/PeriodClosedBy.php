<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PeriodClosedBy: string implements HasLabel
{
    use HasEnumLabel;

    case Scheduler = 'scheduler';
    case User = 'user';
}
