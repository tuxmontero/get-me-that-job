<?php

declare(strict_types=1);

return [
    'navigation' => 'Habilidades',
    'title' => 'Mis habilidades',
    'model' => [
        'label' => 'Habilidad',
        'plural' => 'Habilidades',
    ],
    'fields' => [
        'skill' => 'Habilidad',
        'category' => 'Categoría',
        'level' => 'Nivel',
        'last_assessed_on' => 'Última evaluación',
        'anchor' => 'Qué significa este nivel',
        'evidence' => 'Evidencia',
    ],
    'helpers' => [
        'skill' => 'Busca por nombre, slug o alias: k8s, kubelet, opentofu…',
        'evidence' => 'Enlace a repo, PR, documento, captura o una nota concreta. Los niveles 3 y 4 necesitan evidencia real.',
    ],
    'anchors' => [
        '0' => 'No lo conozco: no puedo explicarlo ni usarlo.',
        '1' => 'Lo he leído o visto: puedo resumirlo, pero no lo he practicado.',
        '2' => 'Lo he hecho en un laboratorio o tutorial: tengo repo o capturas.',
        '3' => 'Lo he usado en un proyecto real o producción: puedo contar el caso.',
        '4' => 'Lo he diseñado o puedo enseñarlo: tengo diseño, charla o mentoría.',
    ],
];
