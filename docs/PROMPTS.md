# Prompts de IA

Los prompts viven fuera del código, en `resources/prompts/`:

```
resources/prompts/{task}/v{n}/{es|en}.md
resources/prompts/{task}/v{n}/schema.json
```

- `PromptRepository` carga la versión más reciente (`latestVersion`), con fallback a `en`.
- Cada tarea tiene un **esquema JSON de salida**; `AiRunner` lo envía como `response_format` y lo valida.
- Cambiar un prompt existente exige una versión nueva (`v2`), no editar `v1`.
- `ai_runs.prompt_version` guarda la versión usada.
- Los prompts son bilingües; la UI puede estar en español y el proceso de selección en inglés.

## Tareas disponibles

| Tarea | Versión | Archivos |
|---|---|---|
| `ProfileParser` | `v1` | `es.md`, `en.md`, `schema.json` |
| `ExamEvaluator` | `v1` | `es.md`, `en.md`, `schema.json` |
| `TopicMapper` | `v1` | `es.md`, `en.md`, `schema.json` |

El contenido de un prompt no debe incluir datos privados del usuario: el contexto se limpia con `PrivacyFilter` antes de enviarse.


## Cambiar un prompt

1. Crea `resources/prompts/{task}/v2/`.
2. Copia y edita `es.md`, `en.md` y `schema.json`.
3. `PromptRepository::latestVersion` empieza a usar `v2` sin tocar `v1`.
4. Añade un test con `FakeLlmGateway` y valida el esquema.
5. Nunca edites un prompt ya usado en producción: conserva la trazabilidad por `ai_runs.prompt_version`.
