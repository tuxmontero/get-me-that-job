# Fase 8B — Banco de preguntas y autoexámenes (entrega parcial)

Estado: **cerrada** (8B). La validación con vectores oficiales, Anki `.apkg`, estadísticas y optimizador pertenecen a la 8C.

## Implementado

- **Motor FSRS-6 compartido** (`FsrsScheduler`) con parámetros por defecto, retención, pasos, intervalo máximo, fuzz y corte de día.
- `review_cards` **polimórfico** (`bank_question`/`flashcard`) con migración de datos desde el esquema SM-2.
- `review_logs` inmutables con estado/estabilidad/dificultad antes y después, duración y sesión.
- `CardReviewService`: creación de tarjeta, repaso y cola de vencimientos.
- Árbol de **75 temas** derivado de la taxonomía de skills y enlazado a ellas.
- Banco semilla:
  - 57 preguntas originales bilingües (términos y objetivos);
  - 196 preguntas importadas de `chassing/linux-sysadmin-interview-questions` (Unlicense), con atribución y licencia;
  - fuentes de `trimstray`, `system-design-primer` y `devops-exercises` registradas con su licencia (esta última desactivada).
- Navegador de banco en Filament con filtros, vista previa, fuente/licencia y acción “Practicar”.
- Página **Estudiar** con FSRS, teclado espacio/1–4, autocalificación, contador y creación de práctica.
- Página **Exámenes**: examen fijo y adaptativo, selección de temas/dificultad/cantidad, sesión, respuestas y resultado.
- Corrección objetiva con `ObjectiveGrader`; abiertas con respuesta de referencia y autocalificación.
- El resultado actualiza `topic_mastery`, actualiza el índice de preparación del objetivo y guarda niveles estimados.
- **Importación** YAML/JSON/CSV/TSV/Markdown desde URL o archivo, con vista previa, deduplicación, temas nuevos, licencia y `redistributable=false` por defecto.
- **SSRF**: bloqueo de loopback, IPs privadas, link-local, metadata cloud, credenciales en URL y redirecciones peligrosas.
- **`ExamEvaluator` con IA** para respuestas abiertas: prompt/schema versionado, cola `ai`, rúbrica 0–5, puntos cubiertos/faltantes, errores conceptuales, feedback y repregunta; la página de examen hace polling y cae a autocalificación si no hay clave o falla la IA.
- Tests: `FsrsSchedulerTest`, `CardReviewServiceTest`, `ExamEvaluatorTest`, `QuestionBankSeedTest`, `QuestionImportTest`, `ChassingAdapterTest`, `ExamFlowTest` y los tests previos de `ObjectiveGrader`, `AdaptiveSelector` y `MasteryCalculator`.

## Trasladado a la 8C (ya completado)

- **Vectores FSRS oficiales** generados con py-fsrs; se exigen en la 8C.
- **Importación Anki `.apkg`** con medios/tags y exportación `.apkg`.
- Adaptadores completos para `trimstray` y `system-design-primer` (hoy solo metadatos).
- Página de mantenimiento del banco con IA.
- Criterio `srs`, estadísticas de memoria, `srs-tools` y optimizador: 8C.

## Comandos

```bash
make taxonomy
make artisan ARGS='gmtj:exam-topics:sync'
make artisan ARGS='gmtj:questions:import-url URL --license=personal-use --dry-run'
make test
make pint
make stan
```