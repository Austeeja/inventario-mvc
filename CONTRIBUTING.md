# Flujo de trabajo colaborativo

## Ramas

- `main`: versión estable y publicada. Solo recibe merges desde `develop` mediante pull request.
- `develop`: integración del trabajo del equipo.
- `feature/<modulo>-<descripcion>`: una rama por issue (ej. `feature/movimientos-cancelacion`).
- `fix/<descripcion>`: correcciones.

## Proceso

1. Toma (o crea) un **issue** con las plantillas de `.github/ISSUE_TEMPLATE`.
2. Crea tu rama desde `develop`: `git switch develop && git pull && git switch -c feature/...`.
3. Haz commits pequeños y descriptivos (`feat: …`, `fix: …`, `docs: …`, `refactor: …`).
4. Abre un **pull request** hacia `develop`, enlaza el issue (`Cierra #12`) y llena la plantilla.
5. El PR se fusiona cuando el **CI** pasa y otro integrante lo revisa.

## Reglas

- Nunca subas `.env`, `vendor/` ni credenciales (ya están en `.gitignore`).
- Toda consulta SQL va en un DAO y usa sentencias preparadas.
- Si cambias la base de datos, actualiza `database/schema.sql` y `database/seed.sql`.
- Corre `vendor/bin/phpunit` antes de abrir el PR.
