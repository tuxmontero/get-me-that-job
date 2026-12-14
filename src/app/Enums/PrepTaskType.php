<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum PrepTaskType: string implements HasLabel
{
    use HasEnumLabel;

    case Learn = 'learn';
    case Lab = 'lab';
    case Project = 'project';
    case Certification = 'certification';
    case Story = 'story';
    case MockInterview = 'mock_interview';
    case ApplicationMaterial = 'application_material';
    case Networking = 'networking';
    case Research = 'research';
}
