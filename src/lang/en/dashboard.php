<?php

declare(strict_types=1);

return [
    'no_target' => 'No active target',
    'no_target_description' => 'Create a target to see the dashboard.',
    'no_data' => 'No data',
    'score' => 'Score :score',
    'stats' => [
        'yesterday' => 'Yesterday verdict',
        'week' => 'Week projection',
        'gate' => 'Current gate',
        'streak' => 'Streak',
        'streak_description' => 'Consecutive passing days',
        'readiness' => 'Readiness',
        'readiness_description' => 'Active target',
    ],
    'indicators' => [
        'heading' => 'Progress indicators',
        'description' => 'Every percentage is computed from the active target and its real evidence.',
        'time_progress' => 'Time to target date',
        'must_haves' => 'Must-haves covered',
        'gaps_closed' => 'Gaps closed',
        'plan_vs_real' => 'Plan vs real',
        'hours' => 'Hours this week',
        'research_reviewed' => 'Research reviewed',
        'narrative' => 'Narrative coverage',
        'mocks' => 'Mock interviews',
        'topic_mastery' => 'Topic mastery',
        'srs' => 'Spaced repetition on track',
        'exams' => 'Exams this week',
        'consistency' => 'Consistency',
        'global_readiness' => 'Global readiness',
        'total_hours' => 'Cumulative: :percent %',
        'due_detail' => ':done of :due due tasks done',
        'trend' => 'Trend: :trend',
        'srs_detail' => ':due due · :reviewed reviewed today',
    ],
    'targets' => [
        'heading' => 'Target comparison',
        'description' => 'Readiness, status and pipeline for every target.',
        'company' => 'Company',
        'status' => 'Status',
        'readiness' => 'Readiness',
        'active' => 'Active apps',
        'ready' => 'Ready date',
    ],
    'ai' => [
        'heading' => 'AI spend this month',
        'spent' => '$:spent of $:budget',
    ],
    'pending' => [
        'heading' => 'Pending questionnaires',
        'description' => 'Requirements or suggestions waiting for your review.',
        'empty' => 'Nothing pending.',
    ],
    'topics' => [
        'heading' => 'Topic mastery',
        'description' => 'Level required by the target and your current mastery.',
        'empty' => 'No exam topics linked to this target yet.',
        'level' => 'Target level :level',
    ],
];
