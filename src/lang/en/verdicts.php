<?php

declare(strict_types=1);

return [
    'not_evaluated' => 'Not evaluated at close: it counts as failed.',
    'evidence_required' => 'The mandatory evidence is missing.',
    'confirmed' => 'Confirmed by a person.',
    'confirmation_required' => 'External confirmation is missing.',
    'after_deadline' => 'Completed after the deadline (:date): it counts as partial.',
    'numeric_note' => 'Measured: :measured :unit (target :target, partial :partial).',
    'checklist_note' => 'Checklist: :measured% (target :target%, partial :partial%).',
    'count_query_missing' => 'The count criterion has no declarative query.',
    'count_query_invalid' => 'Invalid count query: :message',
    'count_note' => 'Count: :measured (target :target, partial :partial).',
    'ai_rubric_missing' => 'The answer has no rubric score yet.',
    'ai_rubric_note' => 'Rubric: :measured / :target.',
    'exam_topics_missing' => 'The exam criterion has no linked topics.',
    'exam_no_evidence' => 'There are not enough exams for that topic.',
    'exam_aggregate_note' => 'Mastery (:aggregate) across :count evaluated topics.',
    'srs_no_data' => 'There is not enough review data to evaluate this criterion.',
    'srs_note' => 'Spaced repetition (:metric): :measured.',
];
