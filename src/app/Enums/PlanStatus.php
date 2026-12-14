<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PlanStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Draft = 'draft';
    case Committed = 'committed';
    case Superseded = 'superseded';
    case Archived = 'archived';
}
