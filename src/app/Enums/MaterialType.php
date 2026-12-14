<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum MaterialType: string implements HasLabel
{
    use HasEnumLabel;

    case Cv = 'cv';
    case CoverLetter = 'cover_letter';
    case LinkedinSummary = 'linkedin_summary';
    case Email = 'email';
    case ElevatorPitch = 'elevator_pitch';
}
