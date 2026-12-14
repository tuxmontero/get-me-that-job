<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum QuestionStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Active = 'active';
    case NeedsReview = 'needs_review';
    case Retired = 'retired';
}
