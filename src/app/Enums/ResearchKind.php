<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum ResearchKind: string implements HasLabel
{
    use HasEnumLabel;

    case Company = 'company';
    case Role = 'role';
    case TechStack = 'tech_stack';
    case InterviewProcess = 'interview_process';
    case Culture = 'culture';
    case News = 'news';
    case Compensation = 'compensation';
}
