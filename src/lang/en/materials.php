<?php

declare(strict_types=1);

return [
    'title' => 'Application materials',
    'heading' => 'Application materials',
    'subheading' => 'Tailored CV, letters, pitch and emails built only from your profile facts.',
    'navigation' => 'Materials',
    'generate' => 'Generate material',
    'generate_description' => 'The CV is built exclusively from the profile; coverage measures the real job requirements.',
    'fields' => [
        'target' => 'Target',
        'choose' => 'Choose a target',
        'type' => 'Type',
        'language' => 'Language',
    ],
    'actions' => [
        'generate' => 'Generate',
        'markdown' => 'Download Markdown',
        'view' => 'View',
        'pdf' => 'Download PDF',
    ],
    'preview' => 'Preview',
    'history' => 'Saved versions',
    'empty' => 'There are no materials for this target yet.',
    'notifications' => [
        'generated' => 'Material generated (version :version).',
    ],
    'errors' => [
        'no_target' => 'Choose a target first.',
    ],
    'coverage' => [
        'weighted' => 'Weighted coverage',
        'requirements' => 'Requirements covered',
        'must_have' => 'Must-haves covered',
        'missing' => 'Missing requirements',
        'gap' => 'This is a gap: do not invent it.',
        'add_if_true' => 'Do you really have it? Add it to the profile and regenerate.',
    ],
    'diff' => [
        'added' => 'added lines',
        'removed' => 'lines missing versus the base CV',
    ],
    'cv' => [
        'summary' => 'Summary',
        'experience' => 'Experience',
        'role' => 'Role',
        'tech' => 'Technologies: :list',
        'skills' => 'Skills',
    ],
    'cover' => [
        'greeting' => 'Dear hiring team,',
        'opening' => 'I am interested in the :role role at :company.',
        'evidence' => 'Relevant experience:',
        'requirements' => 'Requirements I can evidence:',
        'closing' => 'I am happy to provide any further detail. Thank you for your time.',
    ],
    'linkedin' => [
        'skills' => 'Technologies: :list',
        'target' => 'I am now looking to contribute as a :role at :company.',
    ],
    'pitch' => [
        'intro' => 'I am a :role with :years years of experience, interested in the :target role at :company.',
        'experience' => 'At :company as :role: :achievement',
        'close' => 'I want to bring that experience to the team challenges.',
    ],
    'email' => [
        'subject' => 'Application: :role — :company',
        'greeting' => 'Hello,',
        'body' => 'I am sharing my application for the :role role at :company. My experience and motivation match what you are looking for; I am available for an interview.',
        'closing' => 'Thanks and regards,',
    ],
    'follow_up' => [
        'subject' => 'Follow-up on my application: :role',
        'body' => 'I am following up on my application for the :role role at :company, sent on :date. I remain interested and would be glad to provide more detail.',
    ],
    'thank_you' => [
        'subject' => 'Thank you for the interview — :company',
        'body' => 'Thank you for your time today in the :role process at :company. The conversation reinforced my interest and I am available for the next steps.',
    ],
];
