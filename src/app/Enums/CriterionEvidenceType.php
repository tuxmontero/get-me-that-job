<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum CriterionEvidenceType: string implements HasLabel
{
    use HasEnumLabel;

    case Url = 'url';
    case File = 'file';
    case Note = 'note';
    case TicketRef = 'ticket_ref';
    case Confirmation = 'confirmation';
}
