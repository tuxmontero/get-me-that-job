# Plantillas de preparación

Las plantillas viven en `resources/templates/*.yaml` y se validan en `TemplateValidator`.

## Estructura

```yaml
key: sre-devops-platform
version: 1
names: {es: ..., en: ...}
role_families: [sre, devops, platform]
skills:
  - slug: linux.troubleshooting
    name: {es: ..., en: ...}
    category: practice
    aliases: [troubleshooting]
phases:
  - key: foundations
    name: {es: ..., en: ...}
    order: 1
    focus: {es: ..., en: ...}
    exit_criteria:
      - {es: ..., en: ...}
labs:
  - key: linux-troubleshooting
    title: {es: ..., en: ...}
    estimated_hours: 6
    covers: [linux.troubleshooting]
rubrics:
  - key: troubleshooting
    criteria:
      - {es: ..., en: ..., weight: 1}
criterion_examples:
  - type: exam_score
    description: {es: ..., en: ...}
```

## Reglas

- Toda cadena visible debe existir en `es` y `en`.
- `skills.slug` es estable; los alias ayudan a mapear ofertas.
- Los `labs` y `rubrics` son sugerencias, no listas cerradas.
- Los criterios de ejemplo enseñan el formato; el usuario crea los reales.
- No incluyas tecnologías hardcodeadas en código: añade plantillas o usa el flujo de tema dinámico.

## Añadir una plantilla

1. Copia `generic.yaml` y cambia `key`.
2. Valida con `php artisan test --filter=TemplateTest`.
3. Referénciala como `template_key` al crear un objetivo.
4. Documenta cualquier criterio nuevo en `docs/PROMPT.md`.