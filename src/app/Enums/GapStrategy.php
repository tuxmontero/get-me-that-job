<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum GapStrategy: string implements HasLabel
{
    use HasEnumLabel;

    case Learn = 'learn';
    case Practice = 'practice';
    case BuildProject = 'build_project';
    case Certify = 'certify';
    case ReframeExistingExperience = 'reframe_existing_experience';
    case AcceptRisk = 'accept_risk';
}
