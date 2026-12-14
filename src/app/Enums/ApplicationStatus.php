<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum ApplicationStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Draft = 'draft';
    case Applied = 'applied';
    case Screening = 'screening';
    case Interviewing = 'interviewing';
    case Offer = 'offer';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
}
