<?php

declare(strict_types=1);

return [
    'issues' => [
        'vague_verb' => 'The verb ":verb" is not verifiable on its own.',
        'missing_number' => 'A measurable number or threshold is missing.',
        'missing_artifact' => 'A concrete artifact is missing (repo, document, screenshot, link).',
        'missing_date' => 'A deadline is missing.',
    ],
    'suggestions' => [
        'verifiable_verb' => 'Replace the vague verb with an observable action.',
        'add_number' => 'Add a number: quantity, percentage or duration.',
        'add_artifact' => 'Add the artifact that will prove the result.',
        'add_date' => 'Add a date or a concrete day.',
        'rewrite' => 'Rewrite the criterion with an observable result, an artifact and a date.',
    ],
];
