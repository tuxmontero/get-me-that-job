<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum SkillCategory: string implements HasLabel
{
    use HasEnumLabel;

    case Tool = 'tool';
    case Concept = 'concept';
    case Practice = 'practice';
    case SoftSkill = 'soft_skill';
    case Domain = 'domain';
    case Certification = 'certification';
    case Language = 'language';
}
