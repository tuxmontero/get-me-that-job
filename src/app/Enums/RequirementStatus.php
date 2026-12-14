<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum RequirementStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Proposed = 'proposed';
    case Accepted = 'accepted';
    case Dismissed = 'dismissed';
}
