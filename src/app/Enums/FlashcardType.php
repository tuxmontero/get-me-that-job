<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum FlashcardType: string implements HasLabel
{
    use HasEnumLabel;

    case Basic = 'basic';
    case BasicReversed = 'basic_reversed';
    case Cloze = 'cloze';
    case TypeIn = 'type_in';
    case Term = 'term';
}
