# Prompt maestro — "Get Me That Job" · Preparación guiada con IA para conseguir un rol concreto

> **Cómo usar este documento**
> 1. Pásale a tu agente la sección **0 (Contexto global)** completa + **una sola fase** por vez.
> 2. No avances de fase hasta que se cumplan los **criterios de aceptación** de la fase actual.
> 3. Guarda este archivo en el repo como `docs/PROMPT.md` para que el agente lo relea al empezar cada fase.
> 4. App hermana: **First 90** (onboarding de 90 días después de conseguir el puesto). Get Me That Job cubre lo de antes: desde que ves la oferta hasta que la consigues.

---

## 0. CONTEXTO GLOBAL (pegar siempre)

### 0.1 Rol del agente
Eres un ingeniero senior de Laravel/Filament, DevOps y aplicaciones con LLMs. Vas a construir, por fases, una aplicación **self-hosted** llamada **Get Me That Job**: un sistema guiado y asistido por IA que, a partir de una oferta de trabajo concreta, **investiga la empresa y el rol, mide la distancia entre el perfil del usuario y lo que pide el puesto, y genera una ruta de preparación medible** hasta estar listo para aplicar, pasar las entrevistas y conseguir la oferta.

La app es **agnóstica al rol** en su arquitectura, pero **su dominio principal y por defecto es SRE / Linux Engineer / Platform Engineer / DevOps / Kubernetes / Cloud**: se asume que los puestos objetivo están en ese universo, y las plantillas, la taxonomía, el banco de preguntas y los laboratorios se optimizan para él.

**El stack no es cerrado.** Cada empresa usa tecnologías distintas y muchas no estarán en este prompt. La app debe **descubrirlas y absorberlas** automáticamente (ver 0.13), no depender de una lista fija.

### 0.2 Problema que resuelve
- El usuario encuentra un rol que quiere, pero **no cumple todos los requisitos** o no sabe si los cumple bien.
- La descripción del puesto no basta: hay requisitos implícitos, una cultura, un stack real, un proceso de entrevistas y unos problemas de negocio que solo salen **investigando**.
- La app debe:
  1. Recoger la oferta, la empresa y el perfil del usuario.
  2. **Investigar con IA** (OpenRouter con búsqueda web) la empresa, el rol, el stack y el proceso de selección, **siempre con fuentes**.
  3. Convertir todo en una **lista de requisitos** y compararla con el perfil → **análisis de brechas (gaps)**.
  4. Generar una **ruta de preparación** con metas pequeñas y medibles, ajustada al tiempo disponible y a la fecha objetivo.
  5. Guiar la ejecución día a día con **veredictos objetivos** (cumplido / parcial / no cumplido).
  6. Preparar las entrevistas: historias, banco de preguntas, simulacros con IA y feedback con rúbrica.
  7. Hacer el seguimiento de la candidatura hasta la oferta y, si se consigue, **exportar todo a First 90**.

### 0.3 Principio de honestidad (no negociable)
- La app ayuda a **adquirir de verdad** las habilidades que faltan y a **comunicar con honestidad** la experiencia real (incluida la experiencia adyacente).
- **Nunca** genera experiencia, títulos, certificaciones o logros inventados. Los textos de CV y carta solo usan datos del perfil del usuario; si falta algo, se marca como brecha y no se rellena.
- El evaluador de respuestas de entrevista penaliza las afirmaciones que el perfil no respalda.

### 0.4 Stack obligatorio
- **Laravel 13** (última versión estable; verifícala con `composer show laravel/framework` y usa la constraint `^13.0`).
- **Filament 5** (requiere Livewire 4 y Tailwind 4). **Toda la aplicación es un panel de Filament**: no hay frontend separado.
- **PHP 8.4** (Laravel 13 exige mínimo 8.3).
- **Composer 2**, última versión (copiar el binario desde la imagen oficial `composer:2`).
- **PostgreSQL 17**. Recomendado: extensión **pgvector** para búsqueda semántica en la investigación y el banco de preguntas (opcional en la v1; dejar preparado).
- **Redis** para cache, sesiones y colas (la IA corre siempre en colas).
- **Docker + Docker Compose**: `docker compose up -d` deja todo funcionando desde un clon limpio.
- **Persistencia SOLO con directorios del host (bind mounts)**: **prohibido usar volúmenes de Docker** (ni nombrados ni anónimos). Todo dato persistente vive en archivos y directorios dentro de `./data/` en el host (ver Fase 1).
- **IA**: **OpenRouter** con la API key del usuario (ver 0.10).
- Calidad: **Pest**, **Laravel Pint**, **Larastan** nivel 6+.
- Antes de usar cualquier API de Filament 5, Laravel 13, el Laravel AI SDK u OpenRouter, **consulta la documentación oficial de esa versión**; no inventes métodos ni uses sintaxis de Filament 3. Si dudas, dilo y propón alternativas.

### 0.5 Convenciones
- Código, tablas, clases y commits en **inglés**. **UI bilingüe español / inglés desde la v1** (ver 0.8). Ningún texto visible queda escrito directamente en el código.
- Zona horaria y locale por usuario (default `Europe/Amsterdam`, `es`).
- Contenido largo en **Markdown**.
- Modelos importantes con **SoftDeletes** y **registro de actividad**.
- Un commit por tarea lógica; tag `phase-N` al cerrar cada fase.
- Al cerrar cada fase: resumen, comandos para probar, decisiones tomadas, deuda técnica.

### 0.6 Principios de producto
1. **Guiado, no rígido**: la IA propone, el usuario decide. Todo lo generado entra como `proposed` y se puede aceptar, editar o descartar.
2. **Todo con fuentes**: cada dato de la investigación lleva su enlace, fecha de consulta y nivel de confianza. Sin fuente = "no verificado".
3. **Medible**: cada brecha y cada tarea de preparación tiene un criterio de éxito verificable.
4. **Fricción mínima diaria**: registrar el día toma < 5 minutos.
5. **Coste de IA visible y controlado**: el usuario ve cuánto cuesta cada ejecución y nunca se pasa del presupuesto que fije.
6. **Privado y self-hosted**: los datos viven en el servidor del usuario; solo sale hacia OpenRouter lo necesario para cada tarea, y nunca lo marcado como privado.
7. **Veredicto innegable** (ver 0.7).

### 0.7 Sistema de evaluación: "¿lo pasé o no lo pasé?" (requisito central)
El usuario necesita saber de forma **objetiva** si está progresando hacia el puesto. Un dashboard de actividad no basta.

**a) Criterio de éxito (`success_criterion`)** — el "detonante" verificable. Lo llevan toda tarea de preparación, compromiso diario, objetivo semanal, brecha y compuerta. Tipos:
| Tipo | Cómo se evalúa | Ejemplo |
|---|---|---|
| `binary_evidence` | Sí/No, **exige evidencia** (link, repo, captura, certificado, nota) | "Clúster k3d con Prometheus y alertas funcionando" + link al repo |
| `numeric_threshold` | Valor medido vs objetivo, con umbral parcial | "Simulacro de troubleshooting ≥ 80/100 (parcial ≥ 60)" |
| `count` | Conteo automático de registros del sistema | "≥ 3 historias STAR que cubran los requisitos imprescindibles" |
| `deadline` | Hecho antes de una fecha | "CV adaptado antes del día 7" |
| `external_confirmation` | Lo confirma otra persona (mentor, colega, referido) | "Un SRE senior revisó mi diseño de sistema" |
| `checklist` | % de ítems completados con umbrales | "Temario de Kubernetes: ≥ 90 % pasa, ≥ 60 % parcial" |
| `ai_rubric` | Puntuación de la IA con rúbrica fija y versionada, sobre una respuesta del usuario | "Respuesta de system design ≥ 3.5/5 en la rúbrica" |
| `exam_score` | Resultado de un autoexamen del módulo de exámenes (0.12) en uno o varios temas | "Autoexamen adaptativo de Linux avanzado ≥ 75 % (parcial ≥ 60 %)" o "dominio de Kubernetes ≥ nivel 3" |
| `srs` | Estado y madurez de las tarjetas de repaso (FSRS-6) del usuario, filtrable por mazo, tema u objetivo | "0 repasos pendientes hoy", "≥ 40 tarjetas del mazo GitOps en estado review", "retención real de 7 días ≥ 85 %", "≥ 80 % del vocabulario del puesto con retrievability ≥ 0.9" |

**b) Reglas de veredicto** (configurables; valores por defecto):
- `PASS = 1`, `PARTIAL = 0.5`, `FAIL = 0`. Lo no evaluado al cierre del periodo cuenta como **FAIL**.
- Los ítems pueden tener criterios **obligatorios** (si uno falla, el ítem no puede ser PASS) y opcionales.
- Puntuación del periodo = promedio ponderado. **≥ 0.8 → CUMPLIDO**, **≥ 0.5 → PARCIAL**, **< 0.5 → NO CUMPLIDO**.
- Cada veredicto guarda su **desglose** auditable.
- Los criterios `ai_rubric` guardan el modelo, la versión del prompt y la rúbrica usada; el usuario puede pedir una re-evaluación, que queda registrada.

**c) Reglas anti-autoengaño**:
1. **Bloqueo de criterios** al iniciar el periodo; editarlos después = "portería movida" con motivo obligatorio y marca en el veredicto.
2. **Evidencia obligatoria** en `binary_evidence`.
3. **Cierre automático** del día y la semana por el scheduler; ventana de gracia para reabrir (default 12 h), registrada.
4. **Override manual** con justificación, marcado en reportes y estadísticas.
5. **Linter de criterios**: avisa de verbos vagos ("estudiar", "repasar", "mejorar", "familiarizarme", "aprender sobre") sin número, artefacto ni fecha, y sugiere una versión verificable. Ejemplo: "estudiar Terraform" → "desplegar una VPC + 2 subredes + 1 instancia con Terraform en un repo público, con `plan` limpio y README".
6. **Autoevaluación con anclas de comportamiento**: el nivel de cada habilidad no se elige "a ojo", sino con descripciones concretas (ver 0.11), y subir de nivel exige evidencia.

**d) Jerarquía de evaluación**:
- **Día** → 1–3 compromisos con criterio + bitácora ligera.
- **Semana** → 3 objetivos semanales + constancia (días ≥ PARCIAL) + horas reales vs planificadas + revisión semanal completada.
- **Fase de preparación** → **compuerta** con criterios de salida (ver Fase 7).
- **Objetivo (la oferta)** → **índice de preparación** (0.11) + compuertas "Listo para aplicar" y "Listo para entrevista técnica".

**e) Lo que el usuario ve siempre**: *"Hoy: 2/3 compromisos → 🟡 PARCIAL (0.67). Te falta: evidencia del criterio X"*, la proyección de la semana, el estado de la compuerta actual y el índice de preparación para el puesto.

### 0.8 Idiomas: español e inglés (requisito de la v1)
- Idiomas: **`es`** (por defecto) y **`en`**; se pueden añadir más solo con archivos de traducción.
- **Selector de idioma dentro de Filament** (menú de usuario y pantalla de login). El cambio es inmediato, se guarda en `users.locale` y lo aplica un middleware. Usa un plugin solo si hay una versión mantenida y compatible con Filament 5; si no, impleméntalo.
- Se traducen: etiquetas, navegación, acciones, notificaciones, validaciones, estados vacíos, ayudas, **enums** (vía `HasLabel`), plantillas YAML (claves `es`/`en`), mensajes del motor de veredictos y del linter, notificaciones y reportes.
- **Idioma de la IA**: cada ejecución de IA recibe el idioma de salida deseado. Por defecto, el de la UI; pero los materiales de candidatura y los simulacros de entrevista usan **el idioma del proceso de selección** (campo del objetivo), que puede ser distinto (ej. UI en español, entrevistas en inglés).
- No se traduce automáticamente lo que escribe el usuario.
- Un test falla si faltan claves de traducción en algún idioma.

### 0.9 Experiencia tipo cuestionario y avance visible
Nada de formularios en blanco: los procesos clave son **cuestionarios guiados paso a paso** (Filament Wizard), con barra de progreso, ayudas, ejemplos y "guardar y continuar después":
| Cuestionario | Cuándo |
|---|---|
| Mi perfil (experiencia, habilidades, CV, disponibilidad semanal) | Una vez, revisable |
| Nuevo objetivo (empresa, oferta, fechas, idioma del proceso) | Por cada puesto |
| Revisión de la investigación (validar o descartar hallazgos de la IA) | Tras cada investigación |
| Autoevaluación por requisito (con anclas de comportamiento) | Tras el análisis de requisitos |
| Generación de la ruta (horas/semana, fecha objetivo, prioridades) | Tras el análisis de brechas |
| Compromisos del día / cierre del día | Diario |
| Revisión semanal | Semanal |
| Constructor de historias STAR | Fase de entrevistas |
| Simulacro de entrevista | Cuando se quiera |
| **Autoexamen** (elegir temas, modo, dificultad y duración → responder → resultados) | Cuando se quiera; sugerido a diario/semanal por la ruta |
| Repaso de tarjetas pendientes (repetición espaciada) | Diario |
| Preparación de una entrevista concreta / debrief posterior | Por cada entrevista |
| Revisión de compuerta | Al final de cada fase |

Cada cuestionario muestra su avance ("Autoevaluación: 14/22 requisitos") y alimenta los porcentajes del dashboard.

### 0.10 Integración de IA con OpenRouter
- **API key del usuario**: se introduce en una página de Ajustes de Filament (o por `.env` como alternativa), se guarda **cifrada** (cast `encrypted`), nunca se muestra completa ni aparece en logs. Botón **"Probar conexión"** que muestra también el saldo o límite de la key si la API de OpenRouter lo permite.
- **Cliente**: usa el **Laravel AI SDK** de Laravel 13 con OpenRouter como proveedor (OpenRouter expone una API compatible con OpenAI). Si al implementarlo el SDK no lo soporta bien, crea un cliente propio con el HTTP client de Laravel contra `https://openrouter.ai/api/v1`, detrás de una interfaz `LlmGateway` para poder cambiarlo.
- **Búsqueda web**: usar la herramienta de servidor **`openrouter:web_search`** (el sufijo `:online` y el plugin `web` están obsoletos según la documentación de OpenRouter). Configurables: número máximo de resultados, motor (`auto` / `native` / `exa`) y dominios a incluir o excluir. La búsqueda web **tiene coste adicional**: mostrarlo.
- **Modelo por tarea**, configurable en Ajustes (con valores por defecto razonables): modelo potente para investigación, planificación y simulacros; modelo barato para extracción y clasificación. Selector con la lista de modelos obtenida de la API de OpenRouter (cacheada).
- **Privacidad**: opción en Ajustes para pedir a OpenRouter solo proveedores que no guarden ni entrenen con los datos (parámetro de *provider routing* sobre recogida de datos; verifica el nombre exacto en la documentación). Los campos marcados como privados **nunca** se envían.
- **Arquitectura de IA**:
  - Cada tarea es un **agente/servicio** con su prompt en un archivo versionado (`resources/prompts/{task}/v{n}.md`, bilingüe), su **esquema JSON de salida** y su validación. Salida inválida → reintento con el error; si vuelve a fallar, queda registrado y se avisa al usuario.
  - Todas las ejecuciones van en **colas**; la UI muestra progreso (polling de Livewire) y se pueden cancelar.
  - Tabla `ai_runs`: tarea, objetivo, modelo, versión del prompt, tokens de entrada y salida, resultados web usados, **coste**, duración, estado, error, hash de la entrada (para cachear y no repetir llamadas idénticas).
  - **Presupuesto**: límite mensual y límite por objetivo; antes de ejecutar, estimación de coste; al superar el 80 % aviso; al 100 % se bloquean las ejecuciones (salvo que el usuario lo amplíe).
  - **Human-in-the-loop**: lo que genera la IA entra como `proposed`.
  - **Tests**: nunca llamar a la API real en los tests; usa los *fakes* del SDK o un `FakeLlmGateway` con respuestas grabadas.
- Agentes previstos: `CompanyResearcher`, `RoleResearcher`, `InterviewProcessResearcher`, `RequirementExtractor`, `ProfileParser` (CV → perfil), `GapAnalyzer`, `RoadmapPlanner`, `ResourceRecommender`, `QuestionGenerator`, `Interviewer`, `AnswerEvaluator`, `MaterialsWriter`, `WeeklyCoach`.

### 0.11 Modelo de habilidades y preparación
- **Escala de dominio con anclas de comportamiento** (traducida, editable por plantilla):
  | Nivel | Significado | Evidencia típica para subir a este nivel |
  |---|---|---|
  | 0 | No lo conozco | — |
  | 1 | Lo he leído o visto | Notas o resumen propio |
  | 2 | Lo he hecho en un laboratorio o tutorial | Repo o capturas del lab |
  | 3 | Lo he usado en un proyecto real o en producción | Descripción del caso, PR, documento, referencia |
  | 4 | Lo he diseñado o puedo enseñarlo | Diseño, charla, post, mentoría |
- Cada **requisito** tiene un nivel objetivo (según si es imprescindible, deseable o implícito y según la seniority del rol) y un **peso**.
- **Brecha** = max(0, nivel objetivo − nivel actual) × peso.
- **Índice de preparación** (0–100 %) = cobertura ponderada de requisitos, con penalización fuerte si queda algún imprescindible por debajo de un nivel mínimo. La fórmula es visible en la UI.
- Además, **cobertura narrativa**: % de requisitos imprescindibles que tienen al menos una historia STAR o un proyecto que los demuestre.
- **Dos dimensiones por habilidad**: el **nivel de experiencia** (0–4, lo que has hecho; sube con evidencia) y el **dominio de conocimiento** (0–100 %, lo que sabes responder; sale de los autoexámenes de 0.12 y de la memoria por tema de las tarjetas de la Fase 8C). Una entrevista técnica mide sobre todo el segundo, así que el índice de preparación usa los dos (ponderación configurable).
- **Memoria por tema** (Fase 8C): retrievability media de las tarjetas del tema × cobertura (tarjetas en review / total). Se combina con los autoexámenes para el dominio de conocimiento, con pesos configurables (por defecto: exámenes 60 %, tarjetas 40 %).

### 0.12 Banco de preguntas y autoexámenes (módulo central)
El usuario quiere **examinarse por temas** (Linux básico/intermedio/avanzado, storage, sistemas de archivos, Ceph, protocolos de red, Ansible, Kubernetes, AWS, Azure, GCP, arquitectura de sistemas…) y que el sistema le **gradúe el nivel** de sus respuestas.

**a) Funciona con y sin IA**
| Sin IA (sin key de OpenRouter) | Con IA |
|---|---|
| Todo el banco disponible: navegar, buscar, filtrar por tema y dificultad | Todo lo anterior, más: |
| Preguntas objetivas (opción múltiple, verdadero/falso, comando exacto, ordenar) **corregidas automáticamente** | Corrección de **preguntas abiertas** con rúbrica: puntuación, nivel, puntos cubiertos y faltantes, errores conceptuales |
| Modo tarjeta: pensar/escribir la respuesta → ver la respuesta de referencia → **autocalificarse** | **Repreguntas** del tipo entrevistador ("¿y por qué?", "¿qué pasa si…?") para medir profundidad |
| Repetición espaciada de las tarjetas | **Examen adaptativo**: la dificultad sube o baja según cómo respondes |
| Estadísticas por tema | Respuesta de referencia y explicación generadas para preguntas importadas que no tienen respuesta |
| | Generación de preguntas nuevas y originales para temas con poca cobertura |

**b) Árbol de temas** (bilingüe, **dinámico**: crece con las plantillas, con el stack descubierto en cada objetivo (0.13) y con los temas que cree el usuario; cada tema enlazado a una o más `skills` de la taxonomía). Árbol inicial:
- **Linux**: fundamentos, shell y utilidades, usuarios y permisos, procesos y señales, systemd y arranque, kernel y módulos, paquetes, rendimiento (CPU, memoria, I/O), troubleshooting, seguridad y hardening, namespaces y cgroups, scripting Bash.
- **Storage**: sistemas de archivos (ext4, XFS, Btrfs, ZFS), LVM, RAID, inodos y montaje, NFS y SMB, iSCSI y Fibre Channel, **Ceph** (RADOS, OSD, MON, CRUSH, RBD, CephFS, RGW), almacenamiento de objetos (S3), backups y snapshots.
- **Redes**: modelo OSI/TCP-IP, TCP y UDP, DNS, HTTP/HTTPS y TLS, DHCP, enrutamiento y subredes, VLAN, NAT, balanceo de carga, firewalls (iptables/nftables), troubleshooting (tcpdump, ss, dig, mtr).
- **Automatización y configuración**: Ansible, Terraform/OpenTofu, Git.
- **Contenedores y orquestación**: Docker/containerd, Kubernetes (arquitectura, workloads, red, storage, seguridad, troubleshooting), Helm, OpenShift.
- **Cloud**: AWS, Azure, GCP (cómputo, red, storage, IAM, bases de datos, serverless, observabilidad, costes).
- **CI/CD**, **Observabilidad** (Prometheus, Grafana, logs, trazas, OpenTelemetry), **Prácticas SRE** (SLI/SLO, error budgets, incidentes, postmortems, on-call, toil), **Arquitectura y diseño de sistemas**, **Bases de datos**, **Seguridad**, **Programación para ops** (Python, Go).
- **Ecosistema ampliado del dominio** (temas creados de inicio pero vacíos o con pocas preguntas, que se llenan con importaciones, el seed original y la IA): HashiCorp (Vault, Consul, Nomad, Packer), Pulumi, Crossplane, GitOps (Argo CD, Flux), Helm/Kustomize, service mesh (Istio, Linkerd), redes de Kubernetes (Cilium, Calico, eBPF), proxies (Nginx, HAProxy, Envoy, Traefik), storage cloud-native (Rook, Longhorn, MinIO), mensajería (Kafka, RabbitMQ, NATS), bases de datos (PostgreSQL, MySQL, Redis, Elasticsearch/OpenSearch), logs y trazas (Loki, ELK/EFK, Jaeger, Tempo), APM y alertas (Datadog, New Relic, Splunk, PagerDuty/Opsgenie), CI (Jenkins, GitLab CI, GitHub Actions), virtualización y nube privada (KVM, Proxmox, VMware, OpenStack), distribuciones y gestión (RHEL, Debian/Ubuntu, SELinux, AppArmor), FinOps.

### 0.13 Stack dinámico: lo que pide el puesto y no está en el sistema
- Cuando el `RequirementExtractor` (Fase 6) o la investigación del stack (Fase 5) detectan una tecnología que **no existe** en la taxonomía de habilidades o en el árbol de temas, la app crea una **propuesta de tema/habilidad nueva** (nombre, alias, tema padre sugerido, por qué apareció y en qué objetivo), que el usuario aprueba en un clic.
- Al aprobarla:
  1. Se crea la `skill` y el `exam_topic` enlazados.
  2. Se buscan preguntas en las fuentes ya importadas (por texto y alias).
  3. Si hay IA, se lanza `QuestionGenerator` para ese tema (preguntas `needs_review`) y `ResourceRecommender` para recursos de estudio.
  4. Se avisa si el tema tiene menos de N preguntas ("Nomad: 4 preguntas; importa una fuente o genera más").
- El usuario también puede crear temas y habilidades a mano desde Filament en cualquier momento.
- Nunca hay listas cerradas en el código: tecnologías, temas, categorías y alias viven en base de datos y plantillas YAML.

**c) Niveles de dificultad**: 1 Básico · 2 Intermedio · 3 Avanzado · 4 Experto (los nombres de nivel de cada fuente importada se mapean a esta escala).

**d) Tipos de pregunta**: `open` (abierta), `scenario` (escenario o troubleshooting), `multiple_choice`, `multi_select`, `true_false`, `command` (escribir un comando; se compara con variantes aceptadas o lo evalúa la IA), `ordering` (ordenar pasos), `design` (diseño de sistemas).

**e) Modos de examen**
| Modo | Descripción | Requiere IA |
|---|---|---|
| **Práctica / tarjetas** | Una pregunta cada vez, ver respuesta, autocalificarse (Otra vez / Difícil / Bien / Fácil); alimenta el motor único de repetición espaciada **FSRS-6** | No |
| **Examen fijo** | Temas, dificultad, nº de preguntas y tiempo límite; preguntas aleatorias evitando las vistas recientemente | No (solo objetivas) / Sí (abiertas) |
| **Examen adaptativo** | Empieza en el nivel estimado del usuario en ese tema; 2 respuestas buenas seguidas → sube de dificultad, 1 mala → baja; termina por nº de preguntas, tiempo o cuando la estimación se estabiliza. Resultado: **nivel estimado por tema con su confianza** | Sí (para abiertas) |
| **Examen del objetivo** | Mezcla de temas ponderada por los requisitos imprescindibles del puesto objetivo | Recomendada |
| **Repaso de fallos** | Solo preguntas falladas o con puntuación baja | No |

**f) Corrección con IA (`ExamEvaluator`)**: rúbrica versionada por tipo de pregunta (corrección, completitud de puntos clave, profundidad, precisión técnica, aplicabilidad práctica) → puntuación 0–5, nivel (novato / intermedio / avanzado / experto), puntos cubiertos y faltantes, errores conceptuales, una **repregunta** opcional y enlaces de referencia. Acepta respuestas en español o inglés; el idioma del examen es configurable (por defecto, el del proceso de selección del objetivo).

**g) Resultados y efectos**:
- `topic_mastery` por tema: puntuación ponderada por dificultad y recencia (lo antiguo pesa menos), nivel estimado y nº de preguntas que lo respaldan.
- Alimenta el **dominio de conocimiento** de las habilidades enlazadas (0.11), las brechas y el índice de preparación.
- Disponible como criterio `exam_score` en compromisos, objetivos semanales y compuertas.

---

## FASE 1 — Infraestructura Docker, esqueleto e idiomas

**Objetivo:** `docker compose up -d` levanta Laravel 13 + Filament 5 con login funcional en ES/EN.

### Tareas
1. Estructura del repo:
   ```
   /
   ├── docker/
   │   ├── php/Dockerfile
   │   ├── php/php.ini
   │   ├── php/entrypoint.sh
   │   └── nginx/default.conf
   ├── src/ (o raíz) — aplicación Laravel
   ├── resources/prompts/      # prompts versionados de la IA
   ├── resources/templates/    # plantillas de familia de rol (YAML)
   ├── resources/question-banks/ # seeds de preguntas con licencia permisiva + banco original
   ├── data/                   # ← TODA la persistencia (en .gitignore, salvo .gitkeep)
   │   ├── postgres/           # datos de PostgreSQL
   │   ├── redis/              # AOF/RDB de Redis
   │   ├── storage/            # storage/app de Laravel (CVs, evidencias, exports)
   │   ├── question-sources/   # caché de repos/URLs de preguntas descargadas
   │   ├── backups/            # backups de spatie/laravel-backup
   │   └── logs/               # logs de Laravel y Nginx
   ├── docker-compose.yml
   ├── .env.example
   ├── Makefile
   └── docs/
   ```
2. Servicios:
   | Servicio | Imagen / build | Función |
   |---|---|---|
   | `app` | build `docker/php` | PHP-FPM |
   | `web` | `nginx:stable-alpine` | Proxy → `app:9000`, puerto `${APP_PORT:-8091}` |
   | `db` | `pgvector/pgvector:pg17` (o `postgres:17-alpine` si no se usa pgvector) | Bind mount `./data/postgres` → `/var/lib/postgresql/data`, healthcheck |
   | `redis` | `redis:7-alpine` | Bind mount `./data/redis` → `/data`, `appendonly yes`, healthcheck |

   **Reglas de persistencia (obligatorias):**
   - En `docker-compose.yml` **no** puede existir la sección `volumes:` de nivel superior ni volúmenes nombrados. Solo montajes de tipo **bind** a rutas relativas del proyecto (`./data/...`, y en desarrollo `./src` para el código).
   - Montar exactamente las rutas que las imágenes declaran como `VOLUME` (ej. `/var/lib/postgresql/data` en Postgres, `/data` en Redis) para que Docker **no cree volúmenes anónimos**.
   - `app`, `worker` y `scheduler` montan `./data/storage` → `storage/app` y `./data/logs` → `storage/logs`; `web` monta `./data/logs/nginx`.
   - **Permisos**: `PUID`/`PGID` configurables en `.env` (por defecto los del usuario del host); la imagen PHP corre con ese UID/GID. Un comando `make init` (o un servicio `init` que se ejecuta una vez) crea la estructura de `./data/` y ajusta propietarios: Postgres necesita su UID (70 en Alpine, 999 en Debian), Redis el suyo. Documentar el caso de SELinux (sufijo `:z` en los bind mounts).
   - Criterio de verificación: tras `docker compose up -d`, `docker volume ls` no muestra **ningún** volumen del proyecto.
   - Backup = copiar `./data/` (con la base de datos volcada antes por `spatie/laravel-backup`); restaurar = devolver los archivos a su sitio.
   | `worker` | misma imagen que `app` | `php artisan queue:work --queue=ai,default --tries=3 --timeout=600` (la IA puede tardar) |
   | `scheduler` | misma imagen que `app` | `php artisan schedule:work` |
   | `mailpit` | `axllent/mailpit` (perfil `dev`) | Correo en desarrollo |
3. Dockerfile multi-stage: `composer:2` → Node LTS para assets → `php:8.4-fpm-alpine` con `pdo_pgsql, intl, zip, bcmath, gd, opcache, pcntl, redis`. Usuario no-root. Incluye `poppler-utils` (o una librería PHP) para extraer texto de CVs en PDF.
4. `entrypoint.sh` idempotente: espera a la DB, genera `APP_KEY` si falta, migra, `storage:link`, caches en producción, crea el admin desde `ADMIN_*` si no existe.
5. Laravel 13 + Filament 5, panel `app` en `/`.
6. **i18n desde el día 1**: `lang/es` y `lang/en` (incluidas traducciones de Filament y validación), `users.locale`, middleware, selector ES/EN en menú de usuario y login.
7. `Makefile`: `up`, `down`, `logs`, `shell`, `artisan`, `test`, `pint`, `stan`, `fresh`, `backup`.
8. `.env.example` comentado (incluye `APP_LOCALE=es`, `APP_FALLBACK_LOCALE=en`, `OPENROUTER_API_KEY=` opcional, `AI_MONTHLY_BUDGET_USD=`, `PUID=`, `PGID=`, `DATA_DIR=./data`).
9. `.gitignore` excluye `data/*` salvo los `.gitkeep` de la estructura.

### Criterios de aceptación
- [ ] Desde clon limpio: `cp .env.example .env && docker compose up -d` → login en `http://localhost:8091`.
- [ ] Reinicios idempotentes (no duplica admin).
- [ ] `docker volume ls` vacío para el proyecto; todos los datos aparecen como archivos en `./data/`.
- [ ] `docker compose down && docker compose up -d` conserva los datos; borrar `./data/` y volver a levantar deja una instalación limpia.
- [ ] Los archivos creados en `./data/storage` pertenecen al usuario del host (PUID/PGID), no a root.
- [ ] `make test` pasa dentro del contenedor; healthchecks en verde.
- [ ] Cambiar ES ↔ EN cambia todo el panel y persiste tras cerrar sesión.
- [ ] Versiones reportadas: PHP, Composer, Laravel, Filament.

---

## FASE 2 — Modelo de dominio y motor de veredictos

**Objetivo:** entidades, relaciones, plantillas y los servicios de cálculo, con tests.

### 2.1 Entidades

**`candidate_profiles`** (uno por usuario)
- `headline`, `summary`, `years_experience`, `current_role`, `location`, `work_authorization`, `links` (jsonb: GitHub, LinkedIn, blog…)
- `weekly_hours_available`, `preferred_study_days` (jsonb), `languages` (jsonb con nivel)
- `cv_files` (adjuntos versionados), `cv_text` (extraído)

**`profile_experiences`**: empresa, rol, fechas, descripción, logros (markdown), tecnologías (tags).

**`skills`** — taxonomía de habilidades (global, extensible por plantillas)
- `slug`, `name` (bilingüe), `category` (`tool`, `concept`, `practice`, `soft_skill`, `domain`, `certification`, `language`), `parent_id`, `aliases` (jsonb: "k8s" = "Kubernetes")

**`user_skills`**: `skill_id`, `level` (0–4), `evidence` (relación), `last_assessed_on`, `source` (`self`, `cv_parse`, `ai_suggested`, `verified_by_evidence`), historial de niveles.

**`targets`** — cada puesto objetivo
- `company_name`, `company_website`, `role_title`, `role_family` (`sre`, `devops`, `platform`, `linux`, `generic`…), `seniority`, `location`, `work_mode` (`onsite`, `hybrid`, `remote`)
- `job_posting_url`, `job_description` (markdown, pegada por el usuario; la URL es solo referencia), `salary_range`, `source` (portal, referido, recruiter…), `referral_contact`
- `process_language` (idioma del proceso de selección), `application_deadline`, `target_ready_date` (cuándo quiere estar listo), `priority`
- `status` (pipeline: `researching`, `preparing`, `ready_to_apply`, `applied`, `screening`, `technical`, `final`, `offer`, `accepted`, `rejected`, `withdrawn`, `on_hold`)
- `readiness_index` (cacheado), `ai_budget_usd`

**`research_reports`** — resultado de una investigación
- `target_id`, `kind` (`company`, `role`, `tech_stack`, `interview_process`, `culture`, `news`, `compensation`), `ai_run_id`, `summary` (markdown), `generated_at`, `status` (`proposed`, `reviewed`)

**`research_findings`** — cada afirmación concreta
- `research_report_id`, `statement`, `category`, `confidence` (`high`, `medium`, `low`), `user_verdict` (`pending`, `confirmed`, `rejected`, `unsure`), `user_note`, `relevance` (1–5)
- `sources`: relación con `research_sources` (`url`, `title`, `publisher`, `retrieved_at`, `snippet` corto)
- Sin fuente → `confidence = low` y etiqueta "no verificado".

**`requirements`** — lo que pide el puesto
- `target_id`, `skill_id` (nullable), `description`, `type` (`must_have`, `nice_to_have`, `implicit`), `origin` (`job_description`, `research`, `user`), `evidence_quote` (fragmento breve de la oferta o enlace a hallazgo), `target_level` (0–4), `weight`, `status` (`proposed`, `accepted`, `dismissed`)

**`gaps`** — calculadas (no se editan a mano): `requirement_id`, `current_level`, `target_level`, `gap_score`, `priority_rank`, `strategy` (`learn`, `practice`, `build_project`, `certify`, `reframe_existing_experience`, `accept_risk`)

**`prep_plans`** / **`plan_versions`** — ruta de preparación versionada (snapshot jsonb, motivo del cambio)

**`prep_phases`**: `prep_plan_id`, `name`, `order`, `start_date`, `end_date`, `focus`, `exit_criteria`. Por defecto (editable):
1. **Diagnóstico** — investigar, validar requisitos, autoevaluarse.
2. **Fundamentos** — cerrar las brechas imprescindibles de nivel 0–1.
3. **Práctica** — laboratorios y proyecto de portfolio que den evidencia de nivel 2–3.
4. **Entrevistas** — historias, banco de preguntas, simulacros.
5. **Candidatura** — materiales, aplicación, entrevistas reales y debriefs.
(Las fases 4 y 5 pueden solaparse; si la fecha límite es cercana, el planificador comprime o reordena.)

**`prep_tasks`** — unidad de trabajo
- `prep_phase_id`, `requirement_id`/`gap_id` (nullable), `type` (`learn`, `lab`, `project`, `certification`, `story`, `mock_interview`, `application_material`, `networking`, `research`), `title`, `description`, `estimated_hours`, `actual_hours`, `due_date`, `status`, `source` (`ai`, `template`, `user`), `resource_ids`

**`resources`**: `title`, `url`, `type` (`docs`, `course`, `book`, `video`, `lab`, `article`), `cost`, `estimated_hours`, `language`, `link_status` (verificado con una petición HTTP periódica), `rating`

**`portfolio_projects`**: `title`, `requirements` cubiertos, `repo_url`, `demo_url`, `write_up`, `status`

**`stories`** — banco de historias STAR
- `title`, `situation`, `task`, `action`, `result` (con métrica si existe), `skills`/`requirements` que demuestra, `company_values` con los que encaja, `source_experience_id`, `strength` (1–5), `last_practiced_on`

**`interview_questions`**: `target_id` (nullable = banco general), `category` (`technical`, `troubleshooting`, `system_design`, `behavioral`, `company_specific`, `role_specific`, `questions_to_ask`), `question`, `expected_points` (jsonb), `difficulty`, `source` (`ai`, `research`, `debrief`, `user`), `requirement_id`

**`practice_attempts`**: `interview_question_id`, `answer` (texto; audio opcional en v2), `ai_score`, `rubric_breakdown` (jsonb), `feedback`, `unsupported_claims` (jsonb), `ai_run_id`, `attempted_at`, `duration_seconds`

**`mock_interviews`**: `target_id`, `type`, `language`, `duration_minutes`, `transcript` (jsonb de turnos), `scorecard` (jsonb), `ai_run_ids`, `held_at`

**`applications`** e **`interview_rounds`**
- Aplicación: `target_id`, `applied_on`, `channel`, `cv_version_id`, `cover_letter`, `status`
- Ronda: `application_id`, `round_type` (`recruiter`, `hiring_manager`, `technical`, `live_coding`, `system_design`, `behavioral`, `take_home`, `onsite`, `final`), `scheduled_at`, `interviewers` (solo nombre y cargo públicos), `prep_checklist` (jsonb), `debrief` (preguntas recibidas, qué salió bien/mal, sensación), `outcome`, `follow_up_sent_on`

**`application_materials`**: `target_id`, `type` (`cv`, `cover_letter`, `linkedin_summary`, `email`, `elevator_pitch`), `language`, `content`, `version`, `keyword_coverage` (jsonb), `status`

**`contacts`** (networking): nombre, empresa, cargo, relación, canal, última interacción, notas.

**Módulo de exámenes (0.12):**
- **`exam_topics`**: árbol (`parent_id`), `slug`, `name` (bilingüe), `description`, relación N:M con `skills`.
- **`question_sources`**: `slug`, `name`, `url`, `license` (SPDX o nombre), `license_url`, `attribution_text`, `redistributable` (bool), `allows_derivatives` (bool), `pinned_commit`, `last_imported_at`, `enabled`.
- **`bank_questions`**: `question_source_id`, `external_ref` (ancla/ID en la fuente), `topics` (N:M), `difficulty` (1–4), `type`, `language`, `prompt` (markdown), `options` (jsonb), `correct_answer` (jsonb: opciones correctas, variantes de comando aceptadas, orden correcto), `reference_answer`, `key_points` (jsonb, base de la rúbrica), `explanation`, `references` (jsonb de URLs), `answer_origin` (`source`, `ai_generated`, `user`, `none`), `status` (`active`, `needs_review`, `retired`), `content_hash` (deduplicación), `times_reported`.
  - Regla: el texto original de una fuente **sin derivados** se guarda tal cual en su propio campo y **nunca** se modifica; las respuestas o explicaciones generadas por IA se guardan **aparte** (`question_annotations`) y se muestran marcadas como "generado por IA".
- **`question_annotations`**: `bank_question_id`, `kind` (`reference_answer`, `key_points`, `explanation`, `translation`), `content`, `language`, `ai_run_id`, `verified_by_user`.
- **`exam_sessions`**: `user_id`, `target_id` (nullable), `mode`, `topics`, `difficulty_range`, `language`, `question_count`, `time_limit_minutes`, `started_at`, `finished_at`, `score`, `estimated_levels` (jsonb por tema), `ai_used` (bool).
- **`exam_answers`**: `exam_session_id`, `bank_question_id`, `answer`, `is_correct` (objetivas), `self_grade` (modo tarjeta), `ai_score` (0–5), `rubric_breakdown`, `covered_points`, `missing_points`, `misconceptions`, `follow_ups` (jsonb: repreguntas y respuestas), `time_spent_seconds`, `difficulty_at_time`.
- **`topic_mastery`**: `user_id`, `exam_topic_id`, `score` (0–100), `estimated_level`, `confidence`, `evidence_count`, `updated_at`; historial para la tendencia.
- **`review_cards`** (repetición espaciada unificada; ver Fases 8B/8C): `user_id`, `reviewable_type`/`reviewable_id` (polimórfico: `bank_question` o `flashcard`), `state`, `stability`, `difficulty`, `due_at`, `last_review_at`, `reps`, `lapses`, `buried_until`. El único algoritmo es **FSRS-6**; no se implementa SM-2.
- **`question_reports`**: el usuario marca una pregunta como incorrecta, obsoleta o ambigua → `needs_review`.

Reutilizados de First 90 (mismo diseño): **`success_criteria`** (polimórfico, tipos de 0.7a), **`criterion_evidence`**, **`criterion_revisions`**, **`daily_logs`** (con `hours_spent`, `learned`, `blockers`, `energy`), **`daily_commitments`**, **`weekly_objectives`**, **`weekly_reviews`**, **`phase_gates`**, **`period_verdicts`**.

**`ai_runs`** y **`ai_settings`**: ver 0.10.

### 2.2 Plantillas de familia de rol (YAML bilingüe, `resources/templates/`)
- **`generic.yaml`**: fases por defecto, tipos de tarea, preguntas de comportamiento estándar, preguntas para hacer al entrevistador.
- **`sre-devops-platform.yaml`**:
  - **Taxonomía de habilidades** con alias: Linux (procesos, systemd, redes, almacenamiento, rendimiento), redes (TCP/IP, DNS, HTTP, balanceo, TLS), contenedores, Kubernetes, IaC (Terraform/OpenTofu, Ansible), CI/CD, cloud (AWS/GCP/Azure), observabilidad (métricas, logs, trazas, Prometheus, Grafana, OpenTelemetry), SLI/SLO y error budgets, respuesta a incidentes y postmortems, on-call, capacidad y rendimiento, seguridad (secretos, IAM, hardening), scripting (Bash, Python, Go), bases de datos, diseño de sistemas distribuidos, FinOps, plataforma interna / DX.
  - **Laboratorios de ejemplo** con criterio de éxito: clúster local (kind/k3d) con app + Prometheus + Grafana + alertas; módulo de Terraform con CI que ejecuta `plan`; escenarios de troubleshooting de Linux (disco lleno, OOM, DNS roto, servicio que no arranca) resueltos y documentados; definir SLOs para una app de ejemplo con dashboard de error budget; simulacro de incidente con postmortem escrito; pipeline CI/CD con despliegue progresivo.
  - **Banco de preguntas** base por categoría (troubleshooting de Linux, "qué pasa cuando escribes una URL", diseño de un sistema de alertas, cómo reducir el toil, incidentes vividos…).
  - **Rúbricas** por tipo de pregunta (ej. troubleshooting: método sistemático, hipótesis y verificación, comandos/herramientas adecuadas, comunicación, resultado; system design: requisitos, estimaciones, componentes, fiabilidad/escalado, trade-offs, observabilidad).
- La plantilla se aplica al crear un objetivo y todo entra como `proposed`.

### 2.3 Servicios de dominio (puros, sin UI)
- **`VerdictEngine`**: criterios → ítems → periodo, con las reglas de 0.7b. Evaluadores por tipo (patrón Strategy), incluido `count` (consultas declarativas, nunca SQL libre) y `ai_rubric`.
- **`CriteriaLinter`** (ES/EN).
- **`GapCalculator`** y **`ReadinessIndex`** (fórmulas de 0.11, configurables).
- **`CapacityPlanner`**: dadas las horas/semana, la fecha objetivo y las tareas estimadas, calcula si el plan cabe y cuánto sobra o falta.

### Criterios de aceptación
- [ ] Migraciones, modelos, factories, enums, policies.
- [ ] Tests exhaustivos de `VerdictEngine` (obligatorios, sin evaluar = FAIL, umbrales exactos, pesos, override, portería movida), `GapCalculator`, `ReadinessIndex` y `CapacityPlanner`.
- [ ] Servicios del módulo de exámenes, puros y con tests: `ObjectiveGrader` (corrección determinista de preguntas objetivas y comandos con variantes), `AdaptiveSelector` (siguiente pregunta según rendimiento), `MasteryCalculator` (dominio por tema con decaimiento por antigüedad) y `SpacedRepetitionScheduler`.
- [ ] Seeder de demo: perfil + objetivo "SRE en una empresa ficticia" con requisitos, brechas, plan a medias y algunos veredictos.

---

## FASE 3 — Perfil del candidato y alta del objetivo

**Objetivo:** el usuario carga quién es y qué puesto quiere, con cuestionarios guiados.

### Tareas
1. **Cuestionario "Mi perfil"**: datos básicos, experiencias, enlaces, idiomas, disponibilidad semanal. Subida de CV (PDF/DOCX/MD) → extracción de texto.
2. **Habilidades**: buscador sobre la taxonomía con alias; nivel 0–4 con las anclas visibles al lado; adjuntar evidencia.
3. **Cuestionario "Nuevo objetivo"**:
   1. Empresa y puesto (nombre, web, título, familia, seniority, modalidad).
   2. Oferta: pegar la descripción completa (obligatorio) + URL de referencia.
   3. Fechas: fecha límite, fecha objetivo de "estar listo", horas/semana disponibles para este objetivo.
   4. Idioma del proceso, salario, canal, contacto referido.
   5. Lo que ya sabe el usuario de la empresa (texto libre).
   6. Elegir plantilla y lanzar la investigación (Fase 5) — o dejarla para después si aún no hay key de OpenRouter.
4. **Página del objetivo** (vista central de cada puesto), con pestañas: Resumen, Investigación, Requisitos y brechas, Ruta, Entrevistas, Candidatura, Historial.
5. Varios objetivos a la vez: selector de "objetivo activo" en el topbar. Las habilidades y las historias son del perfil y se comparten entre objetivos.

### Criterios de aceptación
- [ ] Crear perfil y objetivo completos sin IA (la app funciona sin key; la IA es un acelerador).
- [ ] El CV subido se guarda versionado y su texto queda disponible.
- [ ] Todo en ES y EN.

---

## FASE 4 — Capa de IA (OpenRouter), ajustes, costes y colas

**Objetivo:** infraestructura de IA sólida antes de construir funciones encima.

### Tareas
1. **Página de Ajustes → IA**: API key (cifrada), "Probar conexión", modelo por tarea (lista desde la API, cacheada), opciones de búsqueda web (máx. resultados, motor, dominios excluidos), preferencia de privacidad de proveedores, presupuesto mensual y por objetivo, idioma de salida por defecto.
2. **`LlmGateway`** (interfaz) con implementación OpenRouter (Laravel AI SDK o HTTP propio, ver 0.10) y `FakeLlmGateway` para tests.
3. **Ejecución estructurada**: prompt versionado + esquema JSON + validación + reintento con el error + guardado en `ai_runs` (tokens, coste, duración, modelo, versión del prompt, hash de entrada).
4. **Colas**: cola `ai` dedicada, progreso visible en Filament, cancelación, notificación al terminar.
5. **Control de coste**: estimación previa, avisos al 80 %, bloqueo al 100 %, página "Uso de IA" con gasto por objetivo, tarea, modelo y mes.
6. **Cache**: misma entrada + mismo prompt + mismo modelo → reutilizar resultado (con botón "forzar nueva ejecución").
7. **Filtro de privacidad**: un *serializer* construye el contexto que se envía a la IA y excluye los campos privados; test que lo verifica.
8. **Proceso `ProfileParser`** (primer uso real): CV → experiencias y habilidades sugeridas (`proposed`), que el usuario acepta o descarta en un cuestionario.

### Criterios de aceptación
- [ ] Sin key, todas las acciones de IA aparecen deshabilitadas con un mensaje que explica cómo configurarla.
- [ ] Con key: el parseo del CV funciona, queda en `ai_runs` con coste, y sus sugerencias se pueden revisar.
- [ ] Tests con el gateway falso: salida inválida → reintento → error controlado; presupuesto agotado → bloqueo.
- [ ] La API key no aparece en logs, en respuestas JSON ni en la UI completa.

---

## FASE 5 — Investigación de empresa y rol con fuentes

**Objetivo:** profundizar más allá de la oferta, con cada dato respaldado.

### Tareas
1. **Agentes de investigación** (con `openrouter:web_search`), cada uno con su esquema de salida (hallazgos con `statement`, `category`, `confidence`, `sources[]`):
   | Agente | Qué investiga |
   |---|---|
   | `CompanyResearcher` | Qué hace la empresa, productos, modelo de negocio, tamaño, financiación o resultados, noticias recientes, competidores, valores y misión declarados |
   | `RoleResearcher` | Qué significa este rol en esta empresa: responsabilidades reales, equipo probable, seniority, requisitos implícitos, ofertas similares de la misma empresa |
   | `TechStackResearcher` (parte de `RoleResearcher` o separado) | Stack técnico real a partir de blog de ingeniería, charlas, repos públicos, otras ofertas, páginas de estado e incidentes públicos |
   | `InterviewProcessResearcher` | Etapas habituales del proceso y tipos de prueba según fuentes públicas; si no hay datos fiables, dice "no hay datos" en vez de inventar |
   | `CultureResearcher` | Cultura de ingeniería (on-call, postmortems, remoto, ritmo), señales positivas y alertas |
   | `CompensationResearcher` (opcional) | Rangos salariales públicos para el rol y la ubicación |
2. **Reglas para los prompts de investigación**:
   - Cada afirmación con al menos una fuente; si no hay, `confidence = low` y "no verificado".
   - Distinguir hechos de inferencias ("probablemente usan X porque…").
   - Indicar la fecha de las fuentes y preferir las recientes.
   - Información de personas: **solo** nombre y cargo profesional públicos (ej. el hiring manager si aparece en la oferta). Nada de datos personales, ni redes sociales personales, ni rastreo de individuos.
   - No intentar acceder a contenido tras login ni saltarse restricciones de sitios.
3. **Cuestionario "Revisar investigación"**: el usuario recorre los hallazgos agrupados y marca cada uno como confirmado / descartado / dudoso, con nota. Solo los confirmados (y opcionalmente los dudosos) alimentan los pasos siguientes.
4. **Informe de la empresa**: página legible (Markdown) generada a partir de los hallazgos confirmados, con fuentes enlazadas; exportable.
5. **Re-investigar**: botón por tipo de informe (ej. "noticias de las últimas 4 semanas" antes de una entrevista) que crea un informe nuevo sin borrar el anterior, y muestra qué cambió.
6. **Notas propias**: el usuario puede añadir hallazgos manuales (de una conversación con un empleado, por ejemplo) con su fuente.

### Criterios de aceptación
- [ ] Una investigación completa de empresa + rol para el objetivo demo produce hallazgos con fuentes clicables y coste registrado.
- [ ] Ningún hallazgo sin fuente aparece como "alta confianza".
- [ ] El usuario puede revisar 30 hallazgos en < 10 minutos con el cuestionario.

---

## FASE 6 — Requisitos, autoevaluación y análisis de brechas

**Objetivo:** saber exactamente qué falta y cuánto pesa.

### Tareas
1. **`RequirementExtractor`**: de la oferta + hallazgos confirmados → requisitos (`must_have`, `nice_to_have`, `implicit`), mapeados a la taxonomía, con nivel objetivo sugerido y un fragmento breve de la oferta o enlace al hallazgo como evidencia. Todo `proposed`.
2. **Revisión de requisitos**: aceptar, editar, fusionar duplicados, descartar, añadir manuales, ajustar pesos.
2b. **Tecnologías nuevas** (0.13): los requisitos que mencionan tecnologías que no están en la taxonomía aparecen en un bloque "Stack nuevo detectado" con botón "Añadir habilidad y tema de examen". Cada requisito aceptado queda enlazado a sus temas de examen, para que "Examen del objetivo" y el criterio `exam_score` sepan qué evaluar.
3. **Cuestionario de autoevaluación por requisito**: para cada requisito aceptado, el usuario elige su nivel con las anclas de 0.11 a la vista. Si el perfil ya tiene ese nivel con evidencia, viene precargado. La IA puede **sugerir** un nivel a partir del CV, pero el usuario decide y los niveles ≥ 3 piden evidencia o un caso concreto.
4. **Análisis de brechas** (`GapCalculator` + `GapAnalyzer` IA):
   - Tabla ordenada por prioridad: requisito, tipo, nivel actual → objetivo, brecha ponderada, estrategia sugerida (`learn`, `practice`, `build_project`, `certify`, `reframe_existing_experience`, `accept_risk`) y estimación de horas.
   - `reframe_existing_experience`: cuando el usuario tiene experiencia **real** adyacente (ej. ha usado Nomad y piden Kubernetes), la estrategia es aprender lo que falta **y** preparar cómo contarlo con honestidad.
   - `accept_risk`: brechas de baja prioridad que se deciden no cerrar antes de aplicar (se registran para que no sorprendan en la entrevista).
5. **Visualizaciones**: radar de habilidades (actual vs objetivo), barras de brechas, **índice de preparación** con su fórmula visible.
6. **Comparar objetivos**: si hay varios, matriz de qué brechas comparten (lo que estudies sirve para varios puestos).

### Criterios de aceptación
- [ ] Del objetivo demo salen ≥ 15 requisitos con evidencia y un índice de preparación coherente.
- [ ] Subir el nivel de una habilidad con evidencia recalcula al instante brechas e índice.
- [ ] Tests de las fórmulas con casos límite (sin requisitos, todos cubiertos, imprescindible a 0).

---

## FASE 7 — Ruta de preparación, ciclo diario/semanal y compuertas

**Objetivo:** convertir las brechas en un plan que se ejecuta y se mide cada día.

### Tareas
1. **Cuestionario "Generar mi ruta"**: horas/semana, días de estudio, fecha objetivo, qué brechas priorizar, presupuesto para cursos/certificaciones, preferencia de formato (docs, vídeo, labs).
2. **`RoadmapPlanner`** (IA + `CapacityPlanner`):
   - Reparte las tareas en las 5 fases de 2.1 respetando la capacidad real. Si no cabe, **lo dice claramente** y propone opciones: mover la fecha, reducir alcance (aceptar riesgos), o aumentar horas.
   - Cada tarea con **criterio de éxito** concreto (validado por el `CriteriaLinter`), horas estimadas y recursos sugeridos (`ResourceRecommender`, enlaces verificados con una petición HTTP; los rotos se marcan).
   - Prioriza: imprescindibles con brecha alta → evidencias de alto impacto (un buen proyecto de portfolio cubre varios requisitos) → deseables.
   - Todo `proposed`; el usuario compromete el plan → **versión v1** (snapshot).
3. **Página "Ruta"**: línea de tiempo hasta la fecha objetivo con fases, tareas y marcador "hoy"; vista kanban por estado; vista por requisito ("qué estoy haciendo para cerrar la brecha de Kubernetes").
4. **Página "Hoy"** con el **ciclo diario con veredicto** (igual que First 90):
   - Mañana: 1–3 compromisos con criterio "Hecho cuando…", sugeridos desde las tareas de la ruta; botón **"Bloquear el día"**.
   - Durante el día: registrar horas, adjuntar evidencia (repo, captura, nota).
   - Noche: cerrar el día → veredicto ✅ / 🟡 / ❌ con desglose + bitácora ligera (qué aprendí, bloqueos, energía).
   - Encabezado: "Faltan 23 días para tu fecha objetivo · Fase: Práctica · Preparación: 64 %".
5. **Revisión semanal** (cuestionario):
   1. Veredicto de la semana primero (objetivos semanales, constancia, horas reales vs planificadas).
   2. Brechas que se movieron esta semana (antes → después).
   3. Análisis de causa de cada criterio fallido.
   4. Opcional: `WeeklyCoach` (IA) resume la semana y sugiere ajustes (`proposed`).
   5. **Re-planificar** si hace falta → nueva versión del plan con motivo; los veredictos pasados no cambian.
   6. Fijar y bloquear los 3 objetivos de la semana siguiente.
6. **Compuertas de fase** con criterios por defecto (editables antes de empezar la fase, bloqueados después):
   | Compuerta | Criterios por defecto |
   |---|---|
   | Fin de **Diagnóstico** | Investigación revisada ≥ 80 %; requisitos aceptados; autoevaluación al 100 %; plan v1 comprometido |
   | Fin de **Fundamentos** | Todas las brechas imprescindibles en nivel ≥ 1 y ≥ 50 % en nivel ≥ 2 |
   | Fin de **Práctica** | ≥ 1 proyecto de portfolio publicado que cubra ≥ 3 imprescindibles; ≥ 80 % de imprescindibles en nivel objetivo o con estrategia aceptada |
   | **Listo para aplicar** | Índice de preparación ≥ umbral (default 70 %); CV y carta adaptados con cobertura de palabras clave ≥ umbral; pitch de 60 s preparado |
   | **Listo para entrevista técnica** | Cobertura narrativa ≥ 80 % de imprescindibles; ≥ 3 simulacros técnicos con media ≥ 3.5/5; **dominio ≥ 70 % en los temas de examen enlazados a los requisitos imprescindibles** (criterio `exam_score`); preguntas para el entrevistador preparadas; investigación de noticias de < 7 días |
   - Revisión de compuerta: **avanzar**, **avanzar con deuda** (lo fallido pasa como tareas a la fase siguiente) o **extender** (re-planificar).
7. **Calendario de veredictos** y **Scorecard** del objetivo (matriz día a día coloreada, % de días y semanas cumplidas, compuertas, proyección: "a este ritmo llegas a tu fecha objetivo con un índice de ~72 %").

### Criterios de aceptación
- [ ] Generar la ruta del objetivo demo con 10 h/semana y 6 semanas: si no cabe, la app lo dice y ofrece las 3 opciones.
- [ ] Flujo diario completo con veredicto correcto y desglose.
- [ ] Una compuerta muestra exactamente qué criterios faltan.
- [ ] Re-planificar crea v2 con diff visible contra v1.

---

## FASE 8 — Preparación de entrevistas

**Objetivo:** llegar a cada entrevista con historias, respuestas practicadas y feedback medible.

### Tareas
1. **Banco de preguntas** (`QuestionGenerator` + plantilla + debriefs): por categoría y vinculado a requisitos. Incluye preguntas específicas de la empresa (de su producto, stack, incidentes públicos o noticias) y **preguntas para hacer al entrevistador** basadas en la investigación.
2. **Constructor de historias STAR** (cuestionario): parte de una experiencia del perfil, guía cada sección con preguntas, pide una métrica de resultado, y vincula requisitos y valores de la empresa. La IA puede pulir la redacción **sin añadir hechos**; un diff muestra qué cambió.
3. **Matriz de cobertura**: requisitos imprescindibles × historias/proyectos. Huecos en rojo → tarea sugerida ("necesitas una historia de gestión de incidentes").
4. **Práctica por pregunta**: el usuario responde (texto; voz en v2) → `AnswerEvaluator` puntúa con la **rúbrica versionada** de la plantilla, señala puntos esperados que faltaron, y lista las **afirmaciones no respaldadas por el perfil**. Historial de intentos con tendencia.
5. **Simulacro de entrevista** (`Interviewer`):
   - Configuración: tipo (recruiter, técnica, troubleshooting, system design, comportamiento, hiring manager), duración, idioma (por defecto el del proceso), dificultad, foco en brechas.
   - Chat por turnos con repreguntas realistas, temporizador visible.
   - Al terminar: scorecard por criterio de la rúbrica, 3 fortalezas, 3 mejoras, preguntas que conviene repetir (se añaden al banco).
   - Cada simulacro puede ser un criterio `ai_rubric` de un compromiso o una compuerta.
6. **Preparación de una entrevista concreta** (por `interview_round`): checklist generado (repasar investigación reciente, historias clave para ese tipo de ronda, preguntas para el entrevistador, logística), con re-investigación de noticias si la última tiene > 7 días.
7. **Debrief posterior** (cuestionario): preguntas que hicieron (→ banco), qué salió bien y mal, sensación 1–5, siguientes pasos; genera tareas de refuerzo.

### Criterios de aceptación
- [ ] Una respuesta con una afirmación inventada (no está en el perfil) queda señalada por el evaluador.
- [ ] Un simulacro de 20 min produce transcript + scorecard + preguntas al banco.
- [ ] La matriz de cobertura muestra los huecos y genera tareas.

---

## FASE 8B — Banco de preguntas y autoexámenes

**Objetivo:** un banco de preguntas grande y organizado por temas, con exámenes que gradúan el nivel del usuario, con o sin IA.

> **Ajuste obligatorio por la Fase 8C:** `review_cards` nace ya **polimórfico** (`reviewable_type`/`reviewable_id`, valores `bank_question` y `flashcard`), no con `bank_question_id` fijo. El único motor de repetición espaciada es **FSRS-6**; se elimina la opción SM-2 y el `SpacedRepetitionScheduler` SM-2 de la Fase 2 se sustituye por `FsrsScheduler` con migración de datos. La 8B usa el mismo motor que las tarjetas y comparte "pendiente hoy". El motor, los parámetros y los vectores de prueba se completan/verifican en la 8C; la 8B no puede entregar una implementación SM-2.

### Tareas
1. **Árbol de temas** de 0.12b como seeder bilingüe, enlazado a la taxonomía de habilidades.
2. **Sistema de importación** (`php artisan gmtj:questions:import {source}` y página de administración "Fuentes de preguntas"):
   - Un **adaptador por fuente** (patrón Strategy) que lee el Markdown del repositorio, extrae pregunta, respuesta (si la hay), sección/tema y nivel, y lo mapea a `exam_topics`, dificultad y tipo.
   - Fuentes fijadas a un **commit concreto** (`pinned_commit`); el comando `--update` muestra cuántas preguntas nuevas, cambiadas y eliminadas hay antes de aplicar.
   - **Deduplicación** por `content_hash` normalizado (y por similitud con pgvector si está activo).
   - Siempre se guarda la fuente, la licencia y el enlace exacto a la pregunta original, y la UI muestra la atribución junto a cada pregunta.
   - **Antes de añadir cualquier fuente, el agente verifica su licencia** y la registra; las fuentes sin licencia explícita **no se importan**.
3. **Fuentes iniciales** (verifica de nuevo la licencia en el momento de implementar):
   | Fuente | Contenido útil | Licencia | Cómo se usa |
   |---|---|---|---|
   | `chassing/linux-sysadmin-interview-questions` | Linux por niveles (Simple / Medium / Hard / Expert), redes, MySQL, DevOps | Unlicense (dominio público) | Se puede **incluir en el repo** como seed; se permiten derivados (traducción, versión opción múltiple) |
   | `trimstray/test-your-sysadmin-skills` | Linux, redes, seguridad, por niveles (Junior / Regular / Senior / Guru), muchas con respuesta | MIT | Se puede **incluir en el repo** manteniendo el aviso de copyright y la licencia; se permiten derivados |
   | `donnemartin/system-design-primer` | Diseño de sistemas: conceptos y ejercicios con soluciones | CC BY 4.0 | Se puede incluir con atribución; se permiten derivados indicando los cambios |
   | `bregman-arie/devops-exercises` | El más amplio: AWS, Kubernetes, Linux, Terraform, contenedores, seguridad, Ansible, GCP, Azure, CI/CD, Git, DNS, observabilidad… | **CC BY-NC-ND 3.0** (no comercial, sin obras derivadas) | **No se incluye en el repo.** Importador **opcional y desactivado por defecto**: al activarlo, la instancia del usuario lo descarga directamente de GitHub para **uso personal**, con atribución, **sin modificar el texto** (sin traducirlo ni convertirlo a opción múltiple) y **excluido de cualquier exportación**. La UI muestra un aviso con la licencia antes de activarlo. Las respuestas/explicaciones de IA van aparte, en `question_annotations` |
3b. **Importar desde una URL o archivo del usuario** (página "Importar preguntas" en Filament + `php artisan gmtj:questions:import-url {url}`):
   - Entradas aceptadas: URL de un repo de GitHub/GitLab (o de un archivo dentro), URL de un archivo crudo (`.md`, `.json`, `.yaml`, `.csv`, `.txt`), URL de una página web, o **subida de archivo** con los mismos formatos.
   - **Detección de formato** y parser correspondiente:
     | Formato | Cómo se extrae | IA |
     |---|---|---|
     | JSON / YAML / CSV con el **esquema de importación documentado** | Determinista | No |
     | Markdown | Heurísticas: bloques `<details><summary>`, títulos como pregunta + párrafo como respuesta, listas numeradas, patrones `Q:`/`A:` o `Pregunta:`/`Respuesta:`, secciones como tema o nivel | No (IA opcional para mejorar el resultado) |
     | Repo completo | Recorre los `.md`/`.json`/`.yaml` del repo (con límite de tamaño) y aplica lo anterior | No |
     | HTML / texto libre | `QuestionExtractor` (IA) convierte el contenido en preguntas estructuradas; sin IA, se intenta la heurística de Markdown sobre el texto limpio | Recomendada |
   - **Vista previa obligatoria** (cuestionario): nº de preguntas encontradas, muestra de 10, mapeo de temas sugerido (con creación de temas nuevos si no existen, 0.13), dificultad por defecto o por sección, duplicados detectados contra el banco, y casillas para elegir qué importar.
   - **Licencia y uso**: el formulario pide la licencia del contenido (lista SPDX, "desconocida" o "solo uso personal"). Por defecto, todo lo importado por URL queda como `redistributable = false` y **se excluye de exports** salvo que la licencia lo permita. Se guarda la URL, la fecha y el hash del contenido para la atribución. El usuario es responsable de respetar los términos del sitio; la app muestra ese aviso.
   - **Re-sincronizar**: botón por fuente que vuelve a descargar, compara (ETag/hash) y muestra qué preguntas son nuevas, cambiadas o eliminadas antes de aplicar.
   - **Seguridad**: solo `http`/`https`; protección SSRF (bloquear IPs privadas, loopback, link-local y metadatos cloud, también tras redirecciones); timeout y tamaño máximo configurables; el contenido importado se **sanea** (sin HTML/JS ejecutable) antes de mostrarlo en Filament; descargas en cola, guardadas en `./data/question-sources/`.
   - **Esquema de importación** documentado en `docs/QUESTION_IMPORT_FORMAT.md` con ejemplos en JSON, YAML y CSV, para que el usuario pueda preparar sus propios pools:
     ```yaml
     source: { name: "Mi pool de Ceph", license: "personal-use", url: "https://…" }
     questions:
       - topic: storage/ceph          # se crea si no existe
         difficulty: 3                # 1–4
         type: open                   # open|scenario|multiple_choice|multi_select|true_false|command|ordering|design
         language: en
         prompt: "How does CRUSH decide where to place an object?"
         reference_answer: "…"
         key_points: ["placement groups", "CRUSH map/rules", "failure domains"]
         options: []                  # solo para preguntas de opciones
         correct: []                  # índices, comandos aceptados u orden
         tags: [ceph, storage]
     ```
4. **Banco propio original** para cubrir huecos (temas con pocas preguntas en las fuentes, como Ceph, protocolos de storage, sistemas de archivos, Azure y GCP):
   - El agente redacta un **seed inicial original** (no copiado de webs ni de libros), ~20–40 preguntas por tema con dificultad, tipo, respuesta de referencia y puntos clave, en ES y EN. Incluye preguntas objetivas para que haya examen sin IA.
   - Con IA: `QuestionGenerator` crea preguntas nuevas por tema y dificultad (con respuesta y puntos clave), que entran como `needs_review` y el usuario aprueba en lote.
   - **No hacer scraping** de webs de preguntas de entrevista (normalmente tienen copyright); solo fuentes con licencia abierta o contenido original.
5. **Navegador del banco**: tabla de Filament con filtros (tema, dificultad, tipo, fuente, con/sin respuesta, estado, falladas por mí), búsqueda de texto completo, vista de pregunta con respuesta oculta tras un botón, atribución y botón "reportar".
6. **Cuestionario "Nuevo autoexamen"**: temas (selección múltiple en el árbol), modo (0.12e), dificultad o rango, nº de preguntas, tiempo límite, idioma, "solo preguntas que no he visto", "ligar a mi objetivo".
7. **Pantalla de examen** (Livewire): una pregunta por pantalla, barra de progreso, temporizador, indicador de dificultad actual (en adaptativo), guardado automático, "no lo sé" (cuenta como fallo pero se registra aparte).
8. **Corrección**:
   - Objetivas → `ObjectiveGrader` (instantáneo, sin IA).
   - Abiertas → `ExamEvaluator` en cola con la rúbrica; si no hay IA, se muestra la respuesta de referencia y el usuario se autocalifica.
   - Repreguntas (con IA): hasta 2 por pregunta en modo adaptativo/entrevista; cuentan en la puntuación de profundidad.
9. **Resultados**: puntuación global, puntuación y **nivel estimado por tema**, preguntas falladas con explicación, puntos que faltaron, errores conceptuales, recursos sugeridos y botón "crear tareas de refuerzo en mi ruta" (`proposed`). Las preguntas falladas pasan a la repetición espaciada.
10. **Repaso diario** (FSRS-6, motor unificado): `review_cards` polimórfico para preguntas del banco y, cuando llegue la 8C, tarjetas didácticas. La cola "pendiente hoy" es única y suma ambos tipos; puede ser un compromiso diario con criterio `count` o `srs`.
11. **Mapa de dominio**: heatmap temas × dificultad, tendencia por tema, temas más débiles y temas sin evaluar; enlace directo a "examinarme de esto".
12. **Mantenimiento del banco con IA** (opcional): tarea que revisa preguntas marcadas o antiguas para detectar contenido obsoleto (ej. APIs de Kubernetes retiradas) y propone una anotación de corrección (nunca modifica el texto original de fuentes sin derivados).

### Criterios de aceptación
- [ ] Desde clon limpio, el banco trae las fuentes permisivas y el seed propio (cientos de preguntas) sin necesidad de red ni de IA.
- [ ] Sin key de OpenRouter: examen fijo de preguntas objetivas corregido automáticamente, modo tarjeta con autocalificación y repetición espaciada funcionando.
- [ ] Con key: examen adaptativo de "Linux avanzado" de 10 preguntas que sube y baja de dificultad, corrige abiertas con rúbrica y termina con un nivel estimado por tema.
- [ ] Activar el importador de `devops-exercises` muestra el aviso de licencia, importa sin modificar el texto y esas preguntas no aparecen en ningún export.
- [ ] Importar desde una URL de Markdown público y desde un archivo YAML con el esquema documentado: vista previa correcta, temas nuevos propuestos, duplicados detectados, importación selectiva.
- [ ] Una URL a `http://169.254.169.254/` o a una IP privada es rechazada (test de SSRF), también si llega por redirección.
- [ ] Al aprobar un tema nuevo detectado en un objetivo (ej. "Nomad"), se enlaza a la habilidad, se buscan preguntas existentes y, con IA, se generan preguntas para revisar.
- [ ] Cada pregunta muestra su fuente, licencia y enlace original.
- [ ] Un resultado de examen actualiza `topic_mastery`, el dominio de las habilidades enlazadas y el índice de preparación.
- [ ] Tests de `ObjectiveGrader`, `AdaptiveSelector`, `MasteryCalculator`, `FsrsScheduler` (compartido con 8C; vectores obligatorios en 8C) y de cada adaptador de importación (con fixtures de Markdown).

## FASE 8C — Tarjetas didácticas con FSRS-6 y motor de repaso unificado

**Objetivo:** convertir la app en una plataforma de aprendizaje dirigido al puesto. Además de examinarse, el usuario estudia con tarjetas al estilo Anki, con **FSRS-6**, historial completo de memoria y estadísticas comparables a Anki. Debe llegar a cada candidatura dominando el vocabulario y los conceptos del puesto.

> Dependencia: se implementa **después de la Fase 8B**. La 8B entrega el banco, el esquema polimórfico y el motor compartido; la 8C añade tarjetas, mazos, estudio, importación/exportación, estadísticas, semillas y optimizador. La 8C **no puede introducir SM-2**.

### 1. Motor de repaso único

- `review_cards` es **polimórfico**: `reviewable_type`/`reviewable_id` → `bank_question` o `flashcard`. Un solo motor para preguntas y tarjetas; "pendiente hoy" suma ambos.
- Algoritmo único: **FSRS-6**. Se elimina SM-2 de la 8B y se reemplaza el `SpacedRepetitionScheduler` SM-2 de la Fase 2.
- `FsrsScheduler`: servicio PHP puro, sin UI ni base de datos. Decide estado, estabilidad, dificultad, intervalo y vencimiento.
- Portar la lógica de `open-spaced-repetition/py-fsrs` (MIT) conservando el aviso de copyright y la licencia si se copia código. Evaluar librerías PHP existentes, pero no aceptar una dependencia inmadura ni exigir PHP 8.5.
- **Vectores de prueba obligatorios**: generar con py-fsrs, en un script fuera de la app, secuencias de repasos con estados e intervalos esperados; guardarlos como fixtures JSON y verificar que `FsrsScheduler` coincide. Sin vectores, la fase no está terminada.
- Soportar:
  - los **21 parámetros por defecto de FSRS-6**;
  - retención deseada configurable (0.90 por defecto);
  - pasos de aprendizaje y reaprendizaje;
  - intervalo máximo;
  - *fuzz* configurable;
  - repaso adelantado o atrasado;
  - **hora de corte del día** (04:00 por defecto, como Anki) en la zona horaria del usuario;
  - migración de `review_cards` existentes y de su estado previo.
- `review_logs` es **inmutable** y guarda el historial completo; nunca se reescribe.

### 2. Entidades nuevas

- **`decks`**: árbol (`parent_id`), `name`, `description`, `exam_topic_id`/`skill_id` (enlace al dominio), `target_id` nullable (mazo del puesto), `settings` (retención, nuevas/día, repasos/día, pasos, intervalo máximo; heredables del padre), `source` (`user`, `ai`, `seed`, `anki_import`, `file_import`), `license`, `redistributable`.
- **`flashcards`**: `deck_id`, `type` (`basic`, `basic_reversed` → 2 tarjetas, `cloze` → una por `{{c1::…}}`, `type_in` → comparación con diff, `term` → término/definición), `front`, `back` (Markdown con código), `extra` (contexto, ejemplo, "por qué importa en una entrevista", términos relacionados), `media` en `./data/storage`, `tags`, `language`, `origin` (`user`, `ai_generated`, `from_question`, `from_target`, `imported`), `status` (`active`, `suspended`), `flag`.
- **`review_cards`**: `state` (`new`, `learning`, `review`, `relearning`), `stability`, `difficulty`, `due_at`, `last_review_at`, `reps`, `lapses`, `buried_until`; además del polimorfismo.
- **`review_logs`**: `review_card_id`, `rating` (1 Otra vez, 2 Difícil, 3 Bien, 4 Fácil), `state_before`, `stability_before/after`, `difficulty_before/after`, `elapsed_days`, `scheduled_days`, `duration_ms`, `reviewed_at`, `session_id`; inmutable.
- **`fsrs_parameter_sets`**: usuario y opcionalmente mazo; `source` (`default`, `optimized`), `log_loss`/`rmse` antes/después, `reviews_used`, `created_at`, `active`.
- **`study_sessions`**: inicio, fin, mazos, tarjetas vistas, aciertos, tiempo.

### 3. Creación de tarjetas

1. **Manual**: editor Filament con vista previa anverso/reverso y acción "crear otra".
2. **"Aproximarme a un tema"** (cuestionario central):
   - elegir/crear tema (stack dinámico 0.13 si no existe);
   - nivel de partida: desde cero, algo sé, repaso para entrevista;
   - con IA, `TopicMapper` genera el **mapa del tema**: conceptos ordenados por dependencia, glosario de 20–60 términos, herramientas, confusiones típicas y preguntas de entrevista;
   - el usuario marca términos/conceptos;
   - se genera un mazo con tarjetas `term`, `basic` y `cloze`, con ejemplo y "por qué importa";
   - las nuevas se presentan en orden de dependencia;
   - se enlazan recursos, tema de examen y opcionalmente una tarea de ruta ("Mazo de GitOps: 40 tarjetas en review antes del día X").
   - **Sin IA**: mismo cuestionario con glosarios semilla.
3. **Desde el banco**: "Convertir en tarjeta"; conversión automática opcional de falladas. Respetar licencias de 8B: fuentes sin derivados no se convierten; se enlazan como `bank_question` en el motor unificado.
4. **Desde un objetivo**: "Crear mazo de vocabulario del puesto" con términos de la oferta, requisitos y stack investigado; mazo ligado a `target`.
5. **Importar**:
   - Anki `.apkg`/`.colpkg`: ZIP con SQLite (`collection.anki2`/`collection.anki21`); `collection.anki21b` con zstd solo si es viable, si no explicar exportación compatible o TSV. Importar notas, campos, tags, mazos, medios y opcionalmente `revlog`.
   - CSV/TSV con mapeo de columnas y vista previa; Markdown; YAML/JSON ampliando `docs/QUESTION_IMPORT_FORMAT.md` con `flashcards:`.
   - URL: reutilizar importador 8B (SSRF, vista previa, licencia).
   - Mazos de terceros: `redistributable = false` por defecto y excluidos de exports.
6. **Exportar**: TSV importable en Anki siempre; `.apkg` opcional con `genanki` desde el contenedor `srs-tools`.

### 4. Pantalla de estudio (Livewire en Filament)

- Elegir mazo, tema, objetivo en foco o "todo pendiente hoy".
- Flujo: anverso → **Mostrar respuesta** (espacio) → **Otra vez / Difícil / Bien / Fácil** (1–4), mostrando el próximo intervalo en cada botón.
- `type_in`: campo de respuesta y diff contra la respuesta correcta.
- Deshacer último repaso, editar en línea, suspender, enterrar hasta mañana, marcar bandera y reportar.
- Contadores nuevas/aprendiendo/repaso, tiempo por tarjeta, resumen final.
- Responsive y botones grandes para estudiar desde móvil contra el servidor.
- Límites diarios de nuevas y repasos por mazo, con herencia del padre.

### 5. Contenido semilla original ES/EN

- Glosarios/mazos redactados por el agente (no copiados de webs, libros ni AnkiWeb), 30–80 tarjetas cada uno: Linux, redes, contenedores, Kubernetes, GitOps, Terraform, Ansible, observabilidad, SRE, storage/Ceph, CI/CD y fundamentos AWS/Azure/GCP.
- Opción bilingüe: término en inglés al anverso y explicación en español al reverso, o todo en un idioma.

### 6. Estadísticas e historial

- Heatmap de repasos por día y racha.
- Retención real de tarjetas maduras frente a retención deseada.
- Previsión de repasos a 30 días.
- Tarjetas por estado, distribución de estabilidad/dificultad, retrievability media.
- Tiempo por día y por mazo; filtros por mazo/tema/objetivo.
- **Memoria por tema** = retrievability media × cobertura; se suma al dominio de conocimiento (0.11) con pesos configurables (exámenes 60 %, tarjetas 40 %).

### 7. Optimizador FSRS opcional

- Ajusta parámetros desde `review_logs`.
- Contenedor `srs-tools` (Python) solo con perfil `optimizer`, sin arrancar por defecto; `fsrs-rs` para Python o `py-fsrs` si no es viable; incluye `genanki`.
- Intercambio por archivos en `./data/srs/` (bind mount, sin volúmenes): app exporta logs CSV → contenedor escribe JSON con parámetros y métricas.
- Mínimo configurable de repasos (1 000 por defecto). UI con métricas antes/después y activación versionada en `fsrs_parameter_sets`, con vuelta atrás.
- `make optimize-srs`; job mensual opcional.

### 8. Integración con el sistema

- **Criterio `srs`** (0.7a): 0 pendientes hoy, ≥ 40 tarjetas en review, retención 7 días ≥ 85 %, ≥ 80 % del vocabulario con retrievability ≥ 0.9.
- **"Hoy"**: tarjeta "Repaso pendiente: 34 (~12 min)" con botón para empezar; sugerida como compromiso.
- **Compuertas**: "Listo para aplicar" añade ≥ 80 % del mazo de vocabulario en review; "Listo para entrevista técnica" usa memoria por tema + exámenes.
- **Dashboard**: repasos de hoy, racha, retención real, memoria por tema del objetivo en foco, previsión.
- **Ruta**: tareas tipo `flashcards` para crear/madurar un mazo; estimar minutos diarios de repaso y descontarlos de las horas del objetivo.
- **Multiperfil/foco**: tarjetas, mazos e historial son del usuario; mazos con `target_id` se filtran por foco.
- **Notificaciones**: recordatorio diario si hay pendientes (base de datos, email o ntfy).
- **Exámenes ↔ tarjetas**: al fallar una pregunta, ofrecer crear/reactivar tarjetas de sus puntos clave; si hay memoria alta pero exámenes malos, avisar ("recuerdas los términos, pero no los aplicas: haz escenarios").

### Criterios de aceptación

- [ ] `FsrsScheduler` reproduce los vectores de py-fsrs (estados, estabilidad, dificultad e intervalos).
- [ ] Estudiar un mazo de 20 tarjetas con teclado (espacio, 1–4), deshacer un repaso y comprobar historial y vencimientos.
- [ ] "Aproximarme a GitOps" crea un mazo ordenado por dependencia con IA o con glosario semilla.
- [ ] Importar un `.apkg` clásico con medios y tags; importar TSV con mapeo; exportar TSV e importarlo en Anki.
- [ ] Preguntas del banco y tarjetas comparten motor y aparecen juntas en "pendiente hoy".
- [ ] El criterio `srs` funciona en compromiso diario y en compuerta.
- [ ] `srs-tools` solo arranca con su perfil, usa `./data/srs/` y no crea volúmenes.
- [ ] Estadísticas verificadas con un seeder de 60 días de repasos simulados.
- [ ] Todo traducido ES/EN.

---
## FASE 9 — Materiales de candidatura y seguimiento del proceso

**Objetivo:** aplicar con materiales adaptados y no perder el hilo del proceso.

### Tareas
1. **`MaterialsWriter`** en el idioma del proceso:
   - **CV adaptado**: reordena y redacta viñetas a partir **solo** del perfil; resalta lo relevante para los requisitos. Muestra un diff contra el CV base.
   - **Cobertura de palabras clave**: % de requisitos/términos de la oferta presentes en el CV de forma honesta; lista de ausentes con "¿lo tienes de verdad? → añádelo al perfil" o "es una brecha".
   - Carta de presentación, resumen de LinkedIn, pitch de 60 s, emails (aplicación, seguimiento, agradecimiento tras entrevista).
   - Exportación a Markdown y PDF; versiones guardadas.
2. **Pipeline**: tablero kanban de objetivos por estado; por aplicación, sus rondas con fechas, entrevistadores (solo nombre y cargo públicos), checklist, debrief y resultado.
3. **Recordatorios de seguimiento**: si pasan N días sin respuesta tras aplicar o tras una entrevista, sugerir email de seguimiento.
4. **Networking**: contactos vinculados a un objetivo (referidos, empleados con los que habló el usuario), con próxima acción.
5. **Cierre del objetivo**: oferta / rechazo / retirada, con retrospectiva (qué funcionó, qué no, qué brechas quedaron). Las brechas y lecciones alimentan el perfil y los próximos objetivos.

### Criterios de aceptación
- [ ] El CV adaptado no contiene ningún dato que no esté en el perfil (test con un perfil controlado).
- [ ] El kanban del pipeline refleja los cambios de estado y las rondas.

---

## FASE 10 — Dashboard, reportes y puente a First 90

**Objetivo:** ver de un vistazo si se está llegando y llevarse el trabajo al nuevo puesto.

### Tareas
1. **Dashboard** (widgets de Filament, traducidos). Primera fila = **veredictos y preparación, no actividad**:
   - Veredicto de ayer, proyección de la semana, compuerta actual, racha de días cumplidos.
   - **Índice de preparación** del objetivo activo (con fórmula en tooltip) y su tendencia.
   - Porcentajes de avance:
     | Indicador | Cálculo |
     |---|---|
     | Tiempo hasta la fecha objetivo | días transcurridos / días totales |
     | Requisitos imprescindibles cubiertos | en nivel objetivo / total |
     | Brechas cerradas | brechas en 0 / brechas iniciales (ponderado) |
     | Plan vs real | tareas al día / tareas que deberían estar hechas |
     | Horas | horas reales / horas planificadas (semana y acumulado) |
     | Investigación revisada | hallazgos revisados / total |
     | Cobertura narrativa | imprescindibles con historia o proyecto / total |
     | Simulacros | media de puntuación de los últimos 5 y tendencia |
     | Dominio por temas | media de `topic_mastery` en los temas ligados al objetivo; mini-heatmap temas × dificultad |
     | Repaso espaciado | tarjetas pendientes hoy y % de repasos al día |
     | Exámenes | nº de autoexámenes de la semana y tendencia de puntuación |
     | Constancia | días cumplidos / días de estudio; semanas cumplidas / semanas cerradas |
     | **Preparación global** | índice ponderado configurable de lo anterior |
   - Gasto de IA del mes vs presupuesto.
   - Cuestionarios pendientes con botón para continuarlos.
   - Si hay varios objetivos: tabla comparativa (preparación, fecha, estado del pipeline).
2. **Reportes** (Markdown/PDF, en ES o EN): informe de la empresa, análisis de brechas, plan de preparación, reporte semanal, retrospectiva del objetivo.
3. **Exportar / importar** un objetivo en JSON (portabilidad y backup).
4. **Puente a First 90**: al marcar un objetivo como `accepted`, exportar un JSON compatible con la importación de First 90, con: investigación confirmada de la empresa, personas conocidas en el proceso (como stakeholders iniciales), brechas pendientes (como preguntas y metas de aprendizaje propuestas), lo que se dijo en las entrevistas sobre expectativas del rol (como contexto para la conversación de expectativas con el jefe) y el stack detectado (como áreas de diagnóstico). Documenta el formato en `docs/EXPORT_FORMAT.md`.

### Criterios de aceptación
- [ ] Cada porcentaje del dashboard tiene un test con el seeder de demo.
- [ ] El export a First 90 valida contra un esquema JSON documentado.
- [ ] Los reportes salen en ES y EN.

---

## FASE 11 — Notificaciones, backups, seguridad y documentación

### Tareas
1. **Cierre automático de periodos** (jobs idempotentes, zona horaria del usuario, ventana de gracia).
2. **Recordatorios**: compromisos del día sin definir; criterios sin evidencia a X horas del cierre; revisión semanal; fecha límite de aplicación cercana; entrevista en 48 h (con checklist); seguimiento pendiente; presupuesto de IA al 80 %.
   - Canales: notificaciones de base de datos de Filament (siempre), email SMTP y **ntfy** o webhook (opcionales).
3. **Backups** con `spatie/laravel-backup` (DB + archivos) escritos en `./data/backups/` (directorio del host, nunca un volumen), retención configurable, `make backup`, restauración documentada y probada. Documentar también el backup "en frío": parar los contenedores y copiar o sincronizar `./data/` completo (ej. con `rsync` o `restic` desde el host). Los backups contienen la API key cifrada: documentar que sin `APP_KEY` no se puede descifrar.
4. **Seguridad**: MFA de Filament, rate limiting en login, cabeceras de seguridad, guía de reverse proxy con TLS (Traefik / Caddy / Nginx Proxy Manager) y `TRUSTED_PROXIES`. Revisión de que los prompts no incluyen datos privados (test).
5. **Calidad**: cobertura ≥ 80 % en servicios de dominio, paridad de traducciones ES/EN (UI, plantillas, prompts), Pint y Larastan limpios, CI (GitHub Actions) sin llamadas reales a la IA.
6. **Documentación** (`docs/`): `README.md` (instalación en 3 comandos, configuración de OpenRouter, costes aproximados, actualización, backup/restore), `USER_GUIDE.md` (del primer objetivo a la oferta), `TEMPLATES.md`, `QUESTION_IMPORT_FORMAT.md`, `PROMPTS.md` (cómo están versionados y cómo cambiarlos), `ARCHITECTURE.md`, `EXPORT_FORMAT.md`.

### Criterios de aceptación
- [ ] Restaurar un backup en otra instancia siguiendo solo la documentación.
- [ ] Notificación ntfy de prueba recibida.
- [ ] CI en verde.

---

## Anexo A — Flujo de uso esperado

| Momento | Qué hace el usuario en la app |
|---|---|
| Una vez | Completa "Mi perfil", sube CV, revisa habilidades sugeridas, configura OpenRouter y presupuesto |
| Día 0 del objetivo | Crea el objetivo pegando la oferta; lanza la investigación |
| Días 1–3 | Revisa hallazgos; acepta requisitos; se autoevalúa; ve brechas e índice de preparación |
| Día 3–4 | Genera la ruta según sus horas y su fecha; la compromete (v1) |
| Cada día | Compromisos con criterio → bloquea → evidencia → cierre con veredicto |
| Cada semana | Veredicto semanal → brechas que se movieron → re-planifica si hace falta → 3 objetivos nuevos |
| Fase Práctica | Laboratorios y proyecto de portfolio con evidencia pública |
| Desde el día 1 | Autoexamen adaptativo de los temas del puesto para medir el punto de partida; repaso diario de tarjetas |
| Fase Entrevistas | Historias STAR, matriz de cobertura, práctica por pregunta, simulacros, exámenes de los temas débiles |
| Compuerta "Listo para aplicar" | CV y carta adaptados, cobertura de palabras clave, aplica |
| Cada entrevista | Checklist previo + noticias recientes → entrevista → debrief |
| Oferta aceptada | Retrospectiva + export a **First 90** |

## Anexo B — Reglas para el agente
- Si una instrucción choca con la versión real de una librería o de la API de OpenRouter, **prioriza la documentación oficial** y explica el cambio.
- No añadas dependencias pesadas sin justificarlas.
- No avances de fase por tu cuenta: termina, reporta y espera confirmación.
- Si algo es ambiguo, propón 2 opciones con trade-offs y elige una razonable por defecto.
- Toda pantalla, widget, notificación, reporte, plantilla y prompt nuevo se entrega en ES y EN.
- `VerdictEngine`, `GapCalculator`, `ReadinessIndex` y el filtro de privacidad de la IA son componentes críticos: todo cambio con tests.
- Nada generado por IA se guarda como definitivo sin pasar por el usuario.
- Nunca inventar experiencia del usuario ni datos de la empresa sin fuente.
- **Docker sin volúmenes**: cualquier servicio nuevo que necesite persistencia usa un subdirectorio de `./data/` como bind mount. Si una imagen declara `VOLUME`, monta esa ruta exacta para evitar volúmenes anónimos.
- **Stack abierto**: no codifiques listas cerradas de tecnologías; todo nuevo tema o habilidad entra por base de datos, plantillas o el flujo de 0.13.
- **Licencias del banco de preguntas**: verificar la licencia de cada fuente antes de importarla; respetar atribución; no incluir en el repo ni exportar contenido con licencia no comercial o sin derivados; no modificar el texto de fuentes sin derivados; no hacer scraping de webs sin licencia abierta. Las preguntas que redactes tú deben ser originales.
- **FSRS-6**: un solo motor para banco y tarjetas; no SM-2. Si se porta código de py-fsrs (MIT), conservar copyright y licencia. Los vectores de prueba generados con py-fsrs son obligatorios antes de cerrar la 8C.
- **Anki/importaciones**: los mazos de terceros entran con `redistributable=false` y no salen en exports; respetar licencias y no convertir contenido sin derivados.
- El orden de fases es: 1 → 2 → 3 → 4 → 5 → 6 → 7 → 8 → **8B** → **8C** → 9 → 10 → 11. La parte sin IA de la 8B (banco, preguntas objetivas) puede adelantarse justo después de la Fase 3 si el usuario lo pide; la 8C (tarjetas/FSRS) requiere la 8B.

---

## ANEXO C — CAMBIO TRANSVERSAL: múltiples perfiles, objetivos y modo foco

Este cambio se aplica sobre las fases 1–4 ya construidas. Las partes que dependen de fases posteriores quedan documentadas aquí y deben implementarse al llegar a esa fase.

### C.1 Hechos únicos y perfiles como presentaciones

- Los hechos son del **usuario**, no del perfil:
  `profile_experiences` (con `user_id`), `user_skills`, `stories`, `portfolio_projects`, `topic_mastery`, exámenes, tarjetas de repaso y `contacts`.
- `candidate_profiles` permite **N perfiles por usuario**. Campos nuevos: `name`, `role_family`, `default_language`, `is_default`, `archived_at`, `color`, `icon`.
- `candidate_cvs` sigue siendo el CV base versionado **de cada perfil**.
- Pivotes de presentación con `order` y `highlight`:
  - `candidate_profile_experience`
  - `candidate_profile_story`
  - `candidate_profile_portfolio_project`
- Cada `target` tiene `candidate_profile_id` obligatorio. Se puede mover un objetivo de perfil.
- Editar una experiencia, historia o proyecto desde cualquier perfil actualiza **un único registro** del usuario.

### C.2 WorkContext y filtrado

- `users.active_profile_id` y `users.active_target_id` persisten el contexto entre sesiones.
- `WorkContext` es un singleton **scoped por request**:
  - `profile()`, `target()`, `setProfile()`, `setTarget()`, `clear()`
  - `targetsQuery()`, `targetIds()`, `applyTargetScope()`, `relevantSkillIds()`.
- Selector de topbar de dos niveles: todos los perfiles → perfil → todos sus objetivos / objetivo.
- **No** se usa multi-tenancy de Filament: hay vistas que cruzan objetivos.
- Reglas de filtrado:
  | Dato | Pertenece a | Foco en objetivo | Vista global/perfil |
  |---|---|---|---|
  | Investigación, requisitos, brechas, ruta, compuertas, aplicaciones, rondas, materiales | Objetivo | Solo ese objetivo | Todos, con columna/filtro "Objetivo" |
  | Experiencias, habilidades, historias, proyectos, banco de preguntas, dominio | Usuario | Todos; resaltar los relevantes al objetivo | Todos |
  | Compromisos diarios, bitácora, objetivos semanales, veredictos día/semana | Usuario; etiqueta N:M de objetivo | Etiquetados + generales | Todos |
  | Exámenes | Usuario con `target_id` opcional | Ligados + generales | Todos |
  | Notificaciones | Usuario con `target_id` opcional | Del objetivo + generales; agrupar el resto en contador | Todas |
- **Modo foco**: con objetivo activo, "Hoy" y dashboard ocultan sugerencias/alertas de otros objetivos, salvo urgencias: entrevista < 48 h y fecha límite < 3 días.
- Al crear un objetivo se pregunta "¿Pasar a foco en este objetivo?".

### C.3 Horas y trabajo compartido

- `users.weekly_hours_available` es la capacidad real única del usuario.
- Cada objetivo activo tiene `weekly_hours_allocation`. La suma de objetivos activos no puede superar el total; se avisa y se bloquea al comprometer.
- `on_hold`, `rejected`, `withdrawn` y `accepted` liberan horas; la app sugiere redistribución.
- `WeeklyHoursAllocator` implementa la comprobación y el resumen; la página **Reparto de horas** permite ajustar.
- `CapacityPlanner::forTarget()` usa la asignación del objetivo.
- `prep_tasks` se relaciona con objetivos mediante `prep_task_target` (`hours_shared`). Una tarea compartida completada avanza en todos sus objetivos.
- El `RoadmapPlanner` (Fase 7) debe:
  - proponer una sola tarea compartida cuando la misma brecha afecta a varios objetivos;
  - repartir sus horas en el pivote;
  - al completarla, reflejar el avance en todos los objetivos.

### C.4 Veredictos, dashboard, materiales y notificaciones (fases futuras)

- **Fase 7**: día y semana son únicos por usuario; `period_verdict_target` agrupa el desglose por objetivo. Compuertas e índice de preparación siguen siendo por objetivo. La revisión semanal pregunta si sigue teniendo sentido el reparto de horas y permite ajustar o pausar objetivos.
- **Fase 8B**: los exámenes siguen siendo del usuario y pueden estar ligados a un objetivo; los generales cuentan en la vista global.
- **Fase 9**: `MaterialsWriter` usa el perfil del objetivo como base del CV y la carta, pero solo con hechos del usuario.
- **Fase 10**:
  - Vista global: tabla de objetivos con perfil, empresa/rol, pipeline, preparación, próxima fecha, horas asignadas vs reales y última compuerta; brechas compartidas; veredictos de día/semana, racha, tarjetas pendientes; reparto de horas.
  - Vista de perfil: lo mismo limitado a sus objetivos y cobertura del perfil.
  - Vista de objetivo en foco: dashboard por objetivo de la Fase 10.
- **Fase 11**: notificaciones con `target_id` opcional; agrupar las de otros objetivos; mantener urgentes visibles.

### C.5 Migración de datos

- El perfil existente pasa a `is_default = true` y recibe un `name` (headline o "Perfil principal").
- Todos los objetivos existentes se vinculan a ese perfil.
- `profile_experiences.candidate_profile_id` se migra a `user_id`.
- Las experiencias, historias y proyectos existentes se adjuntan al perfil por defecto con orden y highlight.
- `users.weekly_hours_available` se rellena desde el perfil existente.
- `targets.weekly_hours_allocation` se rellena desde `weekly_hours`.

### C.6 Criterios de aceptación añadidos

- Migración sin pérdida: perfil por defecto y objetivos vinculados.
- 2 perfiles × 2 objetivos = 4 objetivos; cambiar foco filtra cada resource según la tabla.
- Una experiencia o historia editada se ve igual desde cualquier perfil.
- 10 h/semana con 5 + 4 + 3 h muestra sobreasignación y bloquea el tercer plan.
- Dos objetivos con la misma brecha generan una tarea compartida que avanza en ambos (Fase 7).
- Pausar un objetivo libera sus horas y sugiere redistribución.
- Tests de `WorkContext`, scopes y capacidad; todo en ES/EN.
