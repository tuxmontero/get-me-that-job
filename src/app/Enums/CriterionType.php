<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumLabel;
use Filament\Support\Contracts\HasLabel;

enum CriterionType: string implements HasLabel
{
    use HasEnumLabel;

    case BinaryEvidence = 'binary_evidence';
    case NumericThreshold = 'numeric_threshold';
    case Count = 'count';
    case Deadline = 'deadline';
    case ExternalConfirmation = 'external_confirmation';
    case Checklist = 'checklist';
    case AiRubric = 'ai_rubric';
    case ExamScore = 'exam_score';
    case Srs = 'srs';
}
