<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum RequirementOrigin: string implements HasLabel
{
    use HasEnumLabel;

    case JobDescription = 'job_description';
    case Research = 'research';
    case User = 'user';
}
