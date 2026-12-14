<?php

declare(strict_types=1);

return [
    'not_evaluated' => 'Sin evaluar al cierre: cuenta como no cumplido.',
    'evidence_required' => 'Falta la evidencia obligatoria.',
    'confirmed' => 'Confirmado por una persona.',
    'confirmation_required' => 'Falta la confirmación externa.',
    'after_deadline' => 'Cumplido después de la fecha límite (:date): cuenta como parcial.',
    'numeric_note' => 'Medido: :measured :unit (objetivo :target, parcial :partial).',
    'checklist_note' => 'Checklist: :measured % (objetivo :target %, parcial :partial %).',
    'count_query_missing' => 'El criterio de recuento no tiene consulta declarativa.',
    'count_query_invalid' => 'Consulta de recuento inválida: :message',
    'count_note' => 'Recuento: :measured (objetivo :target, parcial :partial).',
    'ai_rubric_missing' => 'La respuesta aún no tiene una puntuación de rúbrica.',
    'ai_rubric_note' => 'Rúbrica: :measured / :target.',
    'exam_topics_missing' => 'El criterio de examen no tiene temas vinculados.',
    'exam_no_evidence' => 'No hay exámenes suficientes para ese tema.',
    'exam_aggregate_note' => 'Dominio (:aggregate) sobre :count temas evaluados.',
    'srs_no_data' => 'No hay datos de repaso suficientes para evaluar este criterio.',
    'srs_note' => 'Repaso espaciado (:metric): :measured.',
];
