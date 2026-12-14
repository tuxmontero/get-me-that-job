<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum Verdict: string implements HasLabel
{
    use HasEnumLabel;

    case Pass = 'pass';
    case Partial = 'partial';
    case Fail = 'fail';
}
