<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum Confidence: string implements HasLabel
{
    use HasEnumLabel;

    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
}
