<?php

declare(strict_types=1);

return [
    'issues' => [
        'vague_verb' => 'El verbo «:verb» no es verificable por sí solo.',
        'missing_number' => 'Falta un número o umbral medible.',
        'missing_artifact' => 'Falta un artefacto concreto (repo, documento, captura, enlace).',
        'missing_date' => 'Falta una fecha límite.',
    ],
    'suggestions' => [
        'verifiable_verb' => 'Sustituye el verbo vago por una acción observable.',
        'add_number' => 'Añade un número: cantidad, porcentaje o duración.',
        'add_artifact' => 'Añade el artefacto que demostrará el resultado.',
        'add_date' => 'Añade una fecha o un día concreto.',
        'rewrite' => 'Reescribe el criterio con un resultado observable, un artefacto y una fecha.',
    ],
];
