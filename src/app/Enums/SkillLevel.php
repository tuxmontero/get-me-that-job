<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum SkillLevel: int implements HasLabel
{
    use HasEnumLabel;

    case None = 0;
    case Aware = 1;
    case Lab = 2;
    case Production = 3;
    case Design = 4;
}
