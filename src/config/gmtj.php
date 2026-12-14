<?php

return [
    'seed_demo' => (bool) env('SEED_DEMO', false),

    'templates_path' => base_path('../resources/templates'),

    'prompts_path' => base_path('../resources/prompts'),

    'openrouter' => [
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'referer' => env('OPENROUTER_REFERER', env('APP_URL', 'http://localhost:8091')),
        'title' => env('OPENROUTER_TITLE', env('APP_NAME', 'Get Me That Job')),
        'api_key' => env('OPENROUTER_API_KEY'),
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 180),
    ],

    'ai' => [
        'default_model' => env('AI_DEFAULT_MODEL', 'openrouter/auto'),
        'cache_ttl_seconds' => (int) env('AI_CACHE_TTL', 86400),
        'monthly_budget_usd' => env('AI_MONTHLY_BUDGET_USD'),
        'max_tokens' => (int) env('AI_MAX_TOKENS', 4000),
        'temperature' => (float) env('AI_TEMPERATURE', 0.2),
        'budget_warning_ratio' => 0.8,
    ],

    'verdicts' => [
        'pass_threshold' => 0.8,
        'partial_threshold' => 0.5,
        'mandatory_min_level' => 2,
    ],

    'readiness' => [
        'experience_weight' => 0.5,
        'knowledge_weight' => 0.5,
        'exam_weight' => 0.6,
        'cards_weight' => 0.4,
        'mandatory_min_level' => 2,
        'mandatory_penalty' => 0.6,
    ],

    'gaps' => [
        'hours_per_level' => [
            'learn' => 6,
            'practice' => 10,
            'build_project' => 20,
            'certify' => 30,
            'reframe_existing_experience' => 4,
            'accept_risk' => 0,
        ],
        'default_strategy' => [
            1 => 'learn',
            2 => 'practice',
            3 => 'build_project',
            4 => 'build_project',
        ],
    ],

    'capacity' => [
        'weeks_per_month' => 4.345,
    ],

    'periods' => [
        'grace_hours' => (int) env('PERIOD_GRACE_HOURS', 24),
        'reminder_hours_before_close' => (int) env('REMINDER_HOURS_BEFORE_CLOSE', 4),
    ],

    'follow_up' => [
        'application_days' => (int) env('FOLLOW_UP_APPLICATION_DAYS', 7),
        'interview_days' => (int) env('FOLLOW_UP_INTERVIEW_DAYS', 2),
    ],

    'srs' => [
        'path' => env('SRS_DATA_PATH', '/var/www/srs'),
        'minimum_reviews' => (int) env('SRS_MINIMUM_REVIEWS', 1000),
    ],

    'fsrs' => [
        'desired_retention' => (float) env('FSRS_DESIRED_RETENTION', 0.9),
        'maximum_interval' => (int) env('FSRS_MAXIMUM_INTERVAL', 36500),
        'enable_fuzzing' => (bool) env('FSRS_FUZZ', true),
        'learning_steps' => [1, 10],
        'relearning_steps' => [10],
        'day_cutoff_hour' => (int) env('FSRS_DAY_CUTOFF_HOUR', 4),
        'new_per_day' => (int) env('FSRS_NEW_PER_DAY', 20),
        'reviews_per_day' => (int) env('FSRS_REVIEWS_PER_DAY', 200),
    ],

    'exam' => [
        'mastery_half_life_days' => 30,
        'mastery_levels' => [
            'intermediate' => 55,
            'advanced' => 75,
            'expert' => 90,
        ],
        'confidence_evidence_target' => 8,
        'adaptive' => [
            'good_streak_to_increase' => 2,
            'good_threshold' => 0.6,
        ],
        'self_grade_scores' => [
            'again' => 0.0,
            'hard' => 0.4,
            'good' => 0.7,
            'easy' => 1.0,
        ],
    ],

    'spaced_repetition' => [
        'initial_ease' => 2.5,
        'minimum_ease' => 1.3,
        'again_interval_days' => 1,
        'hard_multiplier' => 1.2,
        'easy_bonus' => 1.3,
    ],

    'linter' => [
        'vague_verbs' => [
            'es' => [
                'mejorar', 'entender', 'comprender', 'revisar', 'familiarizarme',
                'aprender sobre', 'conocer', 'apoyar', 'ayudar', 'optimizar',
                'analizar', 'investigar', 'participar', 'colaborar', 'mirar',
                'explorar', 'estudiar', 'profundizar', 'repasar', 'aprender',
            ],
            'en' => [
                'improve', 'understand', 'comprehend', 'review', 'familiarize',
                'learn about', 'get to know', 'support', 'help', 'optimize',
                'analyze', 'investigate', 'participate', 'collaborate', 'look into',
                'explore', 'study', 'deepen', 'practice', 'learn',
            ],
        ],
        'artifact_terms' => [
            'pr', 'pull request', 'ticket', 'issue', 'runbook', 'playbook', 'dashboard',
            'document', 'documento', 'doc', 'informe', 'report', 'enlace', 'link', 'url',
            'archivo', 'file', 'checklist', 'postmortem', 'adr', 'plan', 'diagram',
            'diagrama', 'inventory', 'inventario', 'baseline', 'script', 'test', 'prueba',
            'metric', 'métrica', 'slo', 'sli', 'on-call', 'screenshot', 'captura',
            'email', 'correo', 'nota', 'note', 'tabla', 'table', 'mapa', 'map',
            'página', 'pagina', 'page', 'repo', 'repositorio', 'repository',
            'examen', 'exam', 'certificado', 'certificate',
        ],
        'date_terms' => [
            'día', 'dia', 'day', 'semana', 'week', 'antes del', 'before', 'by',
            'para el', 'due', 'antes de', 'fecha', 'date',
        ],
    ],
];
