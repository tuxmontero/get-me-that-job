# Fase 8B — Banco de preguntas y autoexámenes (entrega parcial)

Estado: **en progreso**. No se declara cerrada porque falta la corrección de respuestas abiertas con IA y los vectores FSRS pertenecen a la 8C.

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
- Tests: `FsrsSchedulerTest`, `CardReviewServiceTest`, `QuestionBankSeedTest`, `QuestionImportTest`, `ChassingAdapterTest`, `ExamFlowTest` y los tests previos de `ObjectiveGrader`, `AdaptiveSelector` y `MasteryCalculator`.

## Pendiente para cerrar 8B/8C

- **Corrección de respuestas abiertas con IA** (`ExamEvaluator`) y feedback con rúbrica. Sin IA, la autocalificación funciona.
- **Vectores FSRS oficiales** generados con py-fsrs; se exigen en la 8C.
- **Importación Anki `.apkg`** con medios/tags y exportación `.apkg`; es alcance de 8C.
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