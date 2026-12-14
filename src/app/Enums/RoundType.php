<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum RoundType: string implements HasLabel
{
    use HasEnumLabel;

    case Recruiter = 'recruiter';
    case HiringManager = 'hiring_manager';
    case Technical = 'technical';
    case LiveCoding = 'live_coding';
    case SystemDesign = 'system_design';
    case Behavioral = 'behavioral';
    case TakeHome = 'take_home';
    case Onsite = 'onsite';
    case Final = 'final';
}
