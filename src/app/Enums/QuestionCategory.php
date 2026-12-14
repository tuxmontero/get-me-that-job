<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum QuestionCategory: string implements HasLabel
{
    use HasEnumLabel;

    case Technical = 'technical';
    case Troubleshooting = 'troubleshooting';
    case SystemDesign = 'system_design';
    case Behavioral = 'behavioral';
    case CompanySpecific = 'company_specific';
    case RoleSpecific = 'role_specific';
    case QuestionsToAsk = 'questions_to_ask';
}
