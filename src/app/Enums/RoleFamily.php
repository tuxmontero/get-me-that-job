<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum RoleFamily: string implements HasLabel
{
    use HasEnumLabel;

    case Sre = 'sre';
    case Devops = 'devops';
    case Platform = 'platform';
    case Linux = 'linux';
    case Generic = 'generic';
}
