<?php

declare(strict_types=1);

return [
    'navigation' => 'Applications',
    'model' => ['label' => 'Application', 'plural' => 'Applications'],
    'fields' => [
        'target' => 'Target',
        'status' => 'Status',
        'applied_on' => 'Applied on',
        'channel' => 'Channel',
        'cv' => 'CV version',
        'cover_letter' => 'Cover letter',
        'follow_up_sent_on' => 'Follow-up sent',
        'rounds' => 'Rounds',
        'round_type' => 'Round type',
        'scheduled_at' => 'Date and time',
        'outcome' => 'Outcome',
        'interviewers' => 'Interviewers',
        'interviewer_name' => 'Public name',
        'interviewer_role' => 'Public role',
        'prep_checklist' => 'Prep checklist',
        'debrief' => 'Debrief',
        'company' => 'Company',
        'role' => 'Role',
    ],
    'actions' => [
        'open_pipeline' => 'Open pipeline',
    ],
    'notifications' => [
        'moved' => 'Application moved to :status.',
        'follow_up_sent' => 'Follow-up marked as sent.',
    ],
    'pipeline' => [
        'title' => 'Pipeline',
        'heading' => 'Application pipeline',
        'subheading' => 'Kanban board by status, rounds and follow-up reminders.',
        'navigation' => 'Pipeline',
        'total' => 'Applications',
        'active' => 'Active',
        'interviews' => 'With interviews',
        'follow_ups' => 'Suggested follow-ups',
        'follow_ups_description' => 'The configured days have passed without a response; review the email before sending it.',
        'days' => ':days days',
        'rounds' => ':count rounds',
        'mark_sent' => 'Mark sent',
    ],
];
