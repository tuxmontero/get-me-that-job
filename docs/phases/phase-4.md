# Fase 4 — Capa de IA (OpenRouter), ajustes, costes y colas

Estado: **cerrada**.

## Criterios de aceptación

- [x] Sin API key, la acción de IA del CV aparece deshabilitada y el resto de la app sigue funcionando.
- [x] Con key, el parseo del CV se encola, queda en `ai_runs` con tokens/coste y genera propuestas revisables.
- [x] La clave se guarda cifrada, no se muestra completa ni se escribe en logs.
- [x] "Probar conexión" consulta `GET /api/v1/key` y muestra saldo/uso si la API lo devuelve.
- [x] Salida estructurada con JSON Schema, validación y reintento con el error.
- [x] Cola `ai`, progreso por polling, cancelación y notificación al terminar.
- [x] Presupuesto mensual y por objetivo: aviso al 80 % y bloqueo al 100 %.
- [x] Caché por hash de entrada; botón de ejecución forzada disponible en el runner.
- [x] Filtro de privacidad recursivo y test que verifica que no salen campos privados.
- [x] `ProfileParser` con revisión de sugerencias (aceptar/descartar) en una página propia.
- [x] **102 tests, 372 aserciones**; Pint limpio y Larastan nivel 6 sin errores.

> Verificación con OpenRouter real pendiente: no se ha usado una clave del usuario en el entorno. El gateway sigue la documentación oficial vigente y está cubierto con `Http::fake` y `FakeLlmGateway`.

## API usada (verificada en la documentación oficial)

- `POST /api/v1/chat/completions` con `response_format: {type: json_schema, json_schema: {strict: true, schema}}`.
- Búsqueda web como server tool: `tools: [{type: "openrouter:web_search", parameters: {...}}]`.
  - Parámetros: `engine` (`auto`, `native`, `exa`, `firecrawl`, `parallel`, `perplexity`), `max_results`, `max_uses`, `allowed_domains`, `excluded_domains`, `max_total_results`.
  - Se usa `engine` por defecto `auto`; **no** se usa el plugin `web` ni el sufijo `:online` (obsoletos).
- Privacidad: `provider.data_collection = "deny"` y, opcionalmente, `provider.zdr = true`.
- Coste: `usage.cost` de cada respuesta; si falta, se estima con el pricing de `/api/v1/models`.
- Saldo: `GET /api/v1/key` → `data.limit_remaining`, `data.usage`, `data.is_free_tier`.
- Modelos: `GET /api/v1/models`, cacheados 24 h por hash de clave.

## Implementación

- `LlmGateway`, `OpenRouterGateway`, `LlmRequest`, `LlmResponse`, `FakeLlmGateway` de tests.
- `AiRunner`: hash de entrada, caché, presupuesto, reintento, tokens, coste y estado.
- `ModelCatalog`, `AiCredential`, `AiBudget`, `JsonSchemaValidator`, `JsonPayload`, `PromptRepository`.
- `PrivacyFilter`: elimina claves privadas antes de construir contexto de IA.
- `AiSettings`: API key cifrada, modelos por tarea, búsqueda web, privacidad y presupuesto.
- `AiUsage`: gasto por mes, tarea, modelo y objetivo; ejecuciones con polling y cancelación.
- `ProfileParser` + `ParseProfileJob` + `ProfileSuggestions` + `ProfileSuggestionManager`.
- Prompts versionados en `resources/prompts/profile_parser/v1/{es,en}.md` + `schema.json`.

## Decisiones

- Se implementa un gateway HTTP propio en lugar de depender de una API de SDK que puede cambiar; la interfaz `LlmGateway` permite sustituirlo.
- El coste se registra con `usage.cost`; si no existe, se estima con el catálogo. `estimated_cost_usd` se guarda antes de ejecutar.
- La caché devuelve una ejecución nueva con `cached=true`, `cost_usd=0` y `cache_source_id`, para no falsear el histórico.
- Las sugerencias de IA nunca escriben el perfil directamente: entran como `profile_suggestions` en estado `proposed`.
- El botón de análisis de CV está deshabilitado si no hay clave o no hay texto de CV.

## Deuda técnica

- Sin prueba end-to-end contra la API real; requiere una clave del usuario.
- Sin streaming ni historial conversacional en la UI.
- El aviso del 80 % es visual; no envía notificación por email/ntfy todavía (Fase 11).
- El parser usa un esquema simple de experiencias y habilidades; no extrae certificaciones ni educación todavía.
- No hay reintento manual de una ejecución fallida desde la UI (solo ejecutar de nuevo).
- Los prompts de investigación, planificación y entrevistas llegarán con sus fases.