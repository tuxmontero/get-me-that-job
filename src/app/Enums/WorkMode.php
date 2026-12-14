<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum WorkMode: string implements HasLabel
{
    use HasEnumLabel;

    case Onsite = 'onsite';
    case Hybrid = 'hybrid';
    case Remote = 'remote';
}
