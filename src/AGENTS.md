# Agent notes for this repository

- Laravel application: `src/`. Docker infrastructure: `docker/`.
- The Filament panel is the whole product. There is no separate frontend.
- Follow the phase order in `docs/PROMPT.md` and do not advance without user confirmation.
- Every visible string must exist in both `src/lang/es` and `src/lang/en`.
- Run `make test`, `make pint` and `make stan` before reporting a phase as complete.
- Docker persistence is bind mounts under `./data/` only. Never add named or anonymous volumes.
- Use official Laravel 13 / Filament 5 documentation when an API is uncertain. Do not copy Filament 3 syntax.
- Laravel Boost is not installed on purpose: it is an optional dev tool and this project intentionally avoids unneeded dependencies.
