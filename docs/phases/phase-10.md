# Fase 10 — Dashboard, reportes y puente a First 90

Estado: **cerrada**.

## Implementado

### Dashboard

- Widgets de Filament con descubrimiento automático:
  - **Veredictos**: ayer, proyección semanal, compuerta actual, racha y preparación.
  - **Indicadores**: 13 porcentajes calculados desde el objetivo activo.
  - **Comparativa**: todos los objetivos con preparación, estado, candidaturas activas y fecha objetivo; gasto de IA del mes y cuestionarios pendientes.
  - **Dominio por temas**: nivel objetivo y mastery actual.
- `DashboardMetrics` calcula:
  1. tiempo hasta la fecha objetivo;
  2. imprescindibles cubiertos;
  3. brechas cerradas (ponderadas);
  4. plan vs real;
  5. horas de la semana (con acumulado);
  6. investigación revisada;
  7. cobertura narrativa;
  8. simulacros (media de los últimos 5 y tendencia);
  9. dominio por temas;
  10. repaso espaciado al día;
  11. exámenes de la semana;
  12. constancia (días y semanas);
  13. preparación global.
- Cada indicador incluye valor, porcentaje, detalle y fórmula/observación cuando aplica.

### Reportes

- `ReportGenerator` produce Markdown en ES/EN para:
  - informe de empresa (resumen y hallazgos confirmados con fuentes);
  - análisis de brechas;
  - plan de preparación (fases y próximas tareas);
  - reporte semanal (veredicto y revisión);
  - retrospectiva del objetivo.
- Página **Reportes** con vista previa y descarga **Markdown** o **PDF** (dompdf).

### Portabilidad

- **Backup JSON de objetivo**: objetivo, requisitos, investigación con fuentes, plan/fases/tareas, candidaturas/rondas, materiales y contactos.
- **Importación JSON**: crea un objetivo nuevo para el usuario, resuelve skills/temas existentes y recalcula brechas. No reutiliza IDs.
- **Puente a First 90**: exporta solo hechos confirmados, stakeholders, expectativas de rol, brechas como metas de aprendizaje, stack detectado y contexto de entrevistas.
- Esquema formal: `docs/first90-export.schema.json`; contrato completo en `docs/EXPORT_FORMAT.md`.
- Acción **Exportar a First 90** visible en el objetivo cuando está en estado `accepted`.

## Verificación

- `make test`: **159 tests**, 902 aserciones.
- `make pint` y `make stan`: limpios.
- Cada porcentaje del dashboard está cubierto por `DashboardMetricsTest` con el `DemoSeeder`.
- `First90ExportTest` valida el payload contra el esquema documentado.
- `TargetPortabilityTest` hace round-trip de objetivo, requisitos, investigación, plan, candidaturas y materiales.
- `ReportsTest` genera los cinco reportes en ES y EN y comprueba el PDF.
- `CardPagesTest` renderiza `/` (dashboard), `/reports` y `/portability`.
- `make verify-no-volumes`: sin volúmenes del proyecto.

## Limitaciones explícitas

- El dashboard usa el objetivo activo del selector de contexto; sin objetivo muestra empty states.
- La tendencia de simulacros/exámenes compara la última puntuación con la media de las anteriores; no hay gráfico histórico dedicado.
- El PDF usa el estilo básico de dompdf.
- El import de objetivos no importa `ai_runs`, revisiones de criterios ni historial de veredictos.
- Los widgets no son configurables por el usuario todavía.
