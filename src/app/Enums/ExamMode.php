<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum ExamMode: string implements HasLabel
{
    use HasEnumLabel;

    case Practice = 'practice';
    case Fixed = 'fixed';
    case Adaptive = 'adaptive';
    case Target = 'target';
    case ReviewMistakes = 'review_mistakes';
}
