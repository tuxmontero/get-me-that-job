<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasLabel
{
    use HasEnumLabel;

    case Open = 'open';
    case Scenario = 'scenario';
    case MultipleChoice = 'multiple_choice';
    case MultiSelect = 'multi_select';
    case TrueFalse = 'true_false';
    case Command = 'command';
    case Ordering = 'ordering';
    case Design = 'design';
}
