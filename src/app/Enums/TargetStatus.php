<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum TargetStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Researching = 'researching';
    case Preparing = 'preparing';
    case ReadyToApply = 'ready_to_apply';
    case Applied = 'applied';
    case Screening = 'screening';
    case Technical = 'technical';
    case Final = 'final';
    case Offer = 'offer';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case OnHold = 'on_hold';
}
