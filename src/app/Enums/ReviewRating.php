<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum ReviewRating: string implements HasLabel
{
    use HasEnumLabel;

    case Again = 'again';
    case Hard = 'hard';
    case Good = 'good';
    case Easy = 'easy';
}
