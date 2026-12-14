<?php

declare(strict_types=1);

return [
    'profile_label' => 'Perfil',
    'all_profiles' => 'Todos los perfiles',
    'target_label' => 'Objetivo',
    'all_targets' => 'Todos sus objetivos',
    'focus_mode' => 'Modo foco',
    'hours' => [
        'title' => 'Reparto de horas',
        'heading' => 'Capacidad real entre objetivos',
        'subheading' => 'Tus horas semanales son únicas. Las de cada objetivo se reparten y nunca pueden superar el total.',
        'navigation' => 'Reparto de horas',
        'action' => 'Reparto de horas',
        'stats' => [
            'total' => 'Horas totales',
            'allocated' => 'Asignadas',
            'shared' => 'Compartidas',
            'remaining' => 'Libres',
        ],
        'errors' => [
            'title' => 'No se puede guardar el reparto',
            'over_allocated' => 'La suma supera tus horas: total :total h, asignadas :allocated h.',
            'banner' => 'Sobreasignación de :over h. Libera horas o pausa un objetivo.',
        ],
        'suggestion' => 'Te quedan :hours h libres. Puedes repartirlas o mantenerlas como colchón.',
        'targets_heading' => 'Objetivos activos',
        'targets_description' => 'Ajusta las horas asignadas. Los objetivos pausados, rechazados, retirados o aceptados liberan sus horas.',
        'empty' => 'Sin objetivos activos',
        'empty_description' => 'Crea un objetivo para repartir horas.',
        'actions' => [
            'save' => 'Guardar reparto',
        ],
        'released_heading' => 'Horas liberadas',
        'released_description' => 'Estos objetivos no consumen capacidad; la app sugiere redistribuir sus horas.',
        'notifications' => [
            'saved' => 'Reparto de horas guardado.',
        ],
    ],
];
