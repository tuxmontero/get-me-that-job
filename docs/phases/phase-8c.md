# Fase 8C — Tarjetas didácticas con FSRS-6

Estado: **cerrada**. El motor FSRS-6, los vectores oficiales, las tarjetas, los mazos, el estudio, la importación/exportación, las estadísticas, el criterio `srs` y el perfil de optimización están implementados. Las limitaciones explícitas se listan al final.

## Implementado

### Motor y modelo

- `FsrsScheduler` PHP puro con los **21 parámetros por defecto de FSRS-6**, retención deseada, pasos de aprendizaje/reaprendizaje, intervalo máximo, fuzz, hora de corte del día, zona horaria y repasos adelantados/atrasados.
- Vectores de referencia generados con **py-fsrs** y guardados en `src/tests/fixtures/fsrs_vectors.json`. `FsrsVectorsTest` compara estado, paso, estabilidad, dificultad, vencimiento e intervalo con tolerancia de 1e-4.
- Se eliminó SM-2; `FsrsScheduler` es el único motor para preguntas del banco y tarjetas.
- `review_cards` polimórfico y cola única de "pendiente hoy" para `bank_question` y `flashcard`.
- `review_logs` con estado, estabilidad, dificultad, duración y sesión antes/después. Deshacer un repaso restaura la tarjeta y elimina el último registro (semántica de Anki para el undo).

### Entidades y pantallas

- `decks`: árbol con `parent_id`, enlaces a tema/habilidad/objetivo, `settings` heredables (retención, nuevas/día, repasos/día, intervalo máximo), origen, licencia y `redistributable`.
- `flashcards`: tipos `basic`, `basic_reversed`, `cloze`, `type_in` y `term`; Markdown, `extra`, medios, tags, idioma, origen, estado y posición de dependencia. `basic_reversed` y `cloze` se expanden a tarjetas hijas; el `cloze` padre se excluye de la cola de repaso.
- `study_sessions`, `fsrs_parameter_sets`.
- Recursos Filament de **mazos** y **tarjetas** (crear otra, editar, suspender, medios, tags).
- Página **Estudiar**: todo pendiente hoy o un mazo concreto; teclado espacio/1–4, `type_in` con comparación aproximada, contador de aciertos, deshacer, resumen de sesión y límites diarios por mazo.
- Página **Aproximarme a un tema**: genera un mazo ordenado por dependencia con IA (`TopicMapper`, prompt/schema versionado y cola `ai`) o, sin clave, con los glosarios semilla.
- Página **Progreso SRS**: heatmap de 60 días, racha implícita, retención 7 días, retrievability media, estados, previsión a 30 días, tiempo diario y gestión de parámetros optimizados (importar/activar).
- Página **Importar tarjetas**: TSV/CSV con mapeo y vista previa, JSON/YAML con clave `flashcards`, Markdown, importación Anki `.apkg` clásica (mazos, notas, tags, medios) y exportación TSV compatible con Anki.
- Semilla original bilingüe: 8 mazos y **120 tarjetas** (Linux, redes, contenedores/Kubernetes, GitOps, Terraform, observabilidad, SRE y storage/Ceph).
- `SrsDemoSeeder` genera 60 días de repasos simulados para verificar estadísticas.

### Integración

- Criterio `Srs` en `VerdictEngine` con métricas `due_today`, `review_count`, `retention_7d`, `vocabulary_coverage` y `retrievability_coverage`.
- **Memoria por tema** = retrievability media × cobertura; `ReadinessIndex` la mezcla con los autoexámenes (60 % exámenes / 40 % tarjetas por defecto).
- Optimizador opcional:
  - contenedor `srs-tools` (Python, `fsrs`, `fsrs-optimizer`, `genanki`) solo con el perfil `optimizer`;
  - intercambio por `./data/srs` (bind mount), sin volúmenes;
  - comandos `gmtj:srs:export` / `gmtj:srs:import`;
  - `make optimize-srs USER=email` y activación versionada con vuelta atrás desde la UI.

## Verificación

- `make test`: **145 tests** (verde).
- `make pint` y `make stan`: limpios.
- `make verify-no-volumes`: sin volúmenes del proyecto.
- BD viva migrada: 8 mazos, 120 tarjetas, 0 repasos (se genera historial al estudiar).
- Páginas protegidas verificadas: `/approach-topic`, `/card-tools`, `/srs-stats`, `/study`, `/decks`, `/flashcards` (302 para invitados).
- Tests nuevos: `FsrsVectorsTest`, `FlashcardTest`, `FlashcardStudyTest`, `FlashcardImportExportTest`, `ApproachTopicTest`, `SrsCriterionTest`, `SrsOptimizerTest`, `SrsStatsTest`.

## Limitaciones explícitas

- **Sin clave real de OpenRouter** en el entorno: `TopicMapper` está cubierto con `FakeLlmGateway`, no con una llamada real.
- **`collection.anki21b` (zstd)** no se importa: el importador lo detecta y pide exportar una versión compatible o usar TSV.
- Importar `.apkg` trae notas/tarjetas, tags y medios, pero **no importa `revlog`** ni restaura el historial FSRS de Anki.
- La **exportación `.apkg` con genanki** queda pendiente; la exportación TSV (criterio de aceptación) sí está implementada.
- El optimizador usa `fsrs-optimizer`; el build del contenedor no se ha ejecutado en esta máquina por el tamaño de sus dependencias (PyTorch). El perfil, el bind mount, los comandos y la importación/activación están implementados y probados a nivel de aplicación.
- No se implementaron enterrar/marcar bandera/reportar tarjeta ni la conversión automática de preguntas falladas a tarjetas; el motor y el esquema ya soportan `buried_until`, `flag` y el origen `from_question`.

## Comandos

```bash
make artisan ARGS='gmtj:srs:export USER_EMAIL'
docker compose --profile optimizer run --rm srs-tools
make artisan ARGS='gmtj:srs:import USER_EMAIL'
make optimize-srs USER=USER_EMAIL
make test && make pint && make stan
```
