<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum Seniority: string implements HasLabel
{
    use HasEnumLabel;

    case Junior = 'junior';
    case Mid = 'mid';
    case Senior = 'senior';
    case Staff = 'staff';
    case Principal = 'principal';
    case Lead = 'lead';
}
