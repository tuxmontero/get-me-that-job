# Guía de uso

## 1. Primer arranque

1. `cp .env.example .env` y ajusta `ADMIN_EMAIL`/`ADMIN_PASSWORD`.
2. `make up` (o `docker compose up -d`).
3. Entra en `http://localhost:8091` con `ADMIN_EMAIL`/`ADMIN_PASSWORD`.
4. Para cambiar la contraseña usa `docker compose exec app php artisan gmtj:password admin@gmtj.local` (pide la nueva dos veces). Después activa MFA en tu perfil.

## 2. Perfil

- Completa **Mi perfil**: titular, resumen, experiencias, CV, enlaces e idiomas.
- Revisa las habilidades sugeridas y acepta solo las que puedas evidenciar.
- Ajusta horas semanales disponibles y zona horaria en **Notificaciones**.

## 3. Objetivo

- Crea un objetivo pegando la oferta real.
- Lanza investigación si tienes OpenRouter; sin clave, revisa y edita requisitos manualmente.
- Acepta requisitos, autoevalúate y revisa brechas e índice de preparación.

## 4. Plan

- Genera/compromete el plan con tus horas y fecha objetivo.
- Cada día define 1–3 compromisos con criterio verificable.
- Adjunta evidencia antes del cierre; el sistema cierra el día automáticamente con veredicto.

## 5. Práctica

- Usa **Exámenes** para medir temas y **Estudiar** para el repaso FSRS.
- **Aproximarme a un tema** crea mazos con IA o glosarios semilla.
- Importa preguntas/tarjetas desde **Banco**, **Importar tarjetas** o una URL con licencia.

## 6. Entrevistas

- Prepara historias STAR y simulacros.
- Completa el checklist antes de cada ronda y registra debrief/outcome en **Pipeline**.
- Revisa **Seguimientos sugeridos** y marca el email como enviado.

## 7. Aplicar y cerrar

- Genera CV, carta, LinkedIn, pitch y emails en **Materiales**; descarga Markdown/PDF.
- Aplica y mueve la candidatura en el kanban **Pipeline**.
- Al aceptar una oferta, cierra el objetivo con retrospectiva.
- Exporta a **First 90** desde el objetivo aceptado o desde **Portabilidad**.

## 8. Recordatorios

- Filament siempre guarda la notificación en la app.
- Email, ntfy y webhook se configuran en **Notificaciones**.
- El scheduler cierra periodos y envía recordatorios cada hora.