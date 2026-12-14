<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PortfolioProjectStatus: string implements HasLabel
{
    use HasEnumLabel;

    case Idea = 'idea';
    case Building = 'building';
    case Published = 'published';
    case Archived = 'archived';
}
