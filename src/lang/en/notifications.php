<?php

declare(strict_types=1);

return [
    'default_subject' => 'Get Me That Job reminder',
    'open' => 'Open the app',
    'reminders' => [
        'commitments_missing' => [
            'title' => 'Define today’s commitments',
            'body' => 'You have not defined commitments for today at :company. Pick one or two with verifiable criteria.',
        ],
        'criteria_without_evidence' => [
            'title' => 'Criteria without evidence',
            'body' => 'You have :count criteria pending evidence today. Attach the proof before closing the day.',
        ],
        'weekly_review' => [
            'title' => 'Weekly review pending',
            'body' => 'It is Sunday: close the week with a verdict, lessons and the next three objectives.',
        ],
        'application_deadline' => [
            'title' => 'Application deadline approaching',
            'body' => ':days days left to apply to :company. Review the CV, letter and coverage before sending.',
        ],
        'interview_48h' => [
            'title' => 'Interview in under 48 hours',
            'body' => 'You have :round at :company on :when. Review the checklist and prepare questions.',
        ],
        'follow_up' => [
            'title' => 'Follow-up pending',
            'body' => ':days days have passed since your application at :company. Review the suggested follow-up email.',
        ],
        'ai_budget' => [
            'title' => 'AI budget at 80%',
            'body' => 'You have spent :spent of :limit this month. Adjust the budget or reduce AI tasks.',
        ],
    ],
];
