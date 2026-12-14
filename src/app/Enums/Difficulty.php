<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum Difficulty: int implements HasLabel
{
    use HasEnumLabel;

    case Basic = 1;
    case Intermediate = 2;
    case Advanced = 3;
    case Expert = 4;
}
