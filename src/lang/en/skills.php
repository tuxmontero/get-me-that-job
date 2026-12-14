<?php

declare(strict_types=1);

return [
    'navigation' => 'Skills',
    'title' => 'My skills',
    'model' => [
        'label' => 'Skill',
        'plural' => 'Skills',
    ],
    'fields' => [
        'skill' => 'Skill',
        'category' => 'Category',
        'level' => 'Level',
        'last_assessed_on' => 'Last assessed',
        'anchor' => 'What this level means',
        'evidence' => 'Evidence',
    ],
    'helpers' => [
        'skill' => 'Search by name, slug or alias: k8s, kubelet, opentofu…',
        'evidence' => 'Link to a repo, PR, document, screenshot or a concrete note. Levels 3 and 4 require real evidence.',
    ],
    'anchors' => [
        '0' => 'I do not know it: I cannot explain or use it.',
        '1' => 'I have read or seen it: I can summarise it, but have not practised it.',
        '2' => 'I have done it in a lab or tutorial: I have a repo or screenshots.',
        '3' => 'I have used it in a real project or production: I can tell the story.',
        '4' => 'I have designed it or can teach it: I have a design, talk or mentoring.',
    ],
];
