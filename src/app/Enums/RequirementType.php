<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum RequirementType: string implements HasLabel
{
    use HasEnumLabel;

    case MustHave = 'must_have';
    case NiceToHave = 'nice_to_have';
    case Implicit = 'implicit';
}
