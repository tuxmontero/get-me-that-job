<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum ResearchReportStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Proposed = 'proposed';
    case Reviewed = 'reviewed';
}
