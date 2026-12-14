<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum AnswerOrigin: string implements HasLabel
{
    use HasEnumLabel;

    case Source = 'source';
    case AiGenerated = 'ai_generated';
    case User = 'user';
    case None = 'none';
}
