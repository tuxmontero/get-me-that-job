# Fase 2 — Modelo de dominio y motor de veredictos

Estado: **cerrada**.

## Criterios de aceptación

- [x] Migraciones, modelos, enums, factories y policies para el dominio de la fase.
- [x] Tests de `VerdictEngine`: obligatorios, sin evaluar = FAIL, umbrales exactos, pesos, override, portería movida, evidencia, recuentos, rúbrica IA y examen.
- [x] Tests de `GapCalculator`, `ReadinessIndex` y `CapacityPlanner` con casos límite.
- [x] Tests de `ObjectiveGrader`, `AdaptiveSelector`, `MasteryCalculator` y `SpacedRepetitionScheduler`.
- [x] Plantillas YAML bilingües `generic` y `sre-devops-platform` validadas por tests.
- [x] Seeder demo: perfil, objetivo SRE ficticio, 16 requisitos, 13 brechas, plan a medias, tareas, historias y veredictos.
- [x] **71 tests, 230 aserciones** en verde; Pint limpio y Larastan nivel 6 sin errores.

## Servicios de dominio

| Servicio | Fórmula / comportamiento |
|---|---|
| `VerdictEngine` | PASS=1, PARTIAL=0.5, FAIL=0; ≥ 0.8 cumple, ≥ 0.5 parcial; un obligatorio fallido impide PASS. |
| `GapCalculator` | `gap = max(0, target_level − current_level) × weight`; ordena por obligatoriedad y brecha; horas por estrategia. |
| `ReadinessIndex` | media ponderada de cobertura de experiencia y conocimiento; penalización ×0.6 si un imprescindible está por debajo del nivel mínimo. |
| `CapacityPlanner` | capacidad = semanas × horas/semana; devuelve déficit, semanas necesarias y tres opciones (mover fecha, recortar alcance, subir horas). |
| `ObjectiveGrader` | corrección determinista de opción múltiple, multi-select, verdadero/falso, comando con variantes y ordenación. |
| `AdaptiveSelector` | 2 respuestas buenas seguidas suben dificultad; 1 mala la baja; límites 1–4. |
| `MasteryCalculator` | media ponderada por dificultad y recencia (semivida 30 días); nivel estimado y confianza por evidencia. |
| `SpacedRepetitionScheduler` | SM-2 simplificado con ease, intervalo, repeticiones, lapses y `due_at`. |

## Decisiones

- `success_criteria` lleva `user_id` y `target_id` además del morph, para poder evaluar y auditar sin recorrer relaciones.
- `count_query` es declarativo y solo admite entidades, columnas, operadores y periodos incluidos en listas blancas. Nunca SQL libre.
- `exam_score` consulta `topic_mastery` con `topic_ids`, agregado (`avg`/`min`) y evidencia mínima; no depende de IA.
- `ai_rubric` usa `measured_value` (0–5) y guarda rúbrica, versión y modelo en `settings`; el evaluador no concede PASS sin puntuación.
- La plantilla SRE **extiende** `generic`: hereda las cinco fases y añade taxonomía, laboratorios, preguntas y rúbricas.
- Los tests usan SQLite en memoria; las consultas y migraciones son compatibles con PostgreSQL.

## Deuda técnica

- Registro de actividad (`activity log`) aún no instalado; los modelos usan `SoftDeletes`.
- `ai_settings` y `ai_runs` existen como esquema, pero la capa OperRouter es Fase 4.
- No hay todavía servicio de aplicación de plantillas a un objetivo (Fase 3) ni UI de cuestionarios.
- El banco de preguntas y las licencias de fuentes son Fase 8B; el demo solo crea tres preguntas propias.
- Sin pgvector ni búsqueda semántica (fase posterior, opcional).