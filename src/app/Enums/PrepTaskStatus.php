<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PrepTaskStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Proposed = 'proposed';
    case Committed = 'committed';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Dropped = 'dropped';
}
