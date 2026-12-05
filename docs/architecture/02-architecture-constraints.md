# 2. Architecture constraints

## Technical constraints

| Constraint | Source |
|------------|--------|
| Backend is PHP with Laravel 13. Composer requires `php` `^8.3`. The Docker image runs PHP 8.4 FPM and Composer pins platform 8.4.99. | `backend/composer.json`, `docker/php/Dockerfile` |
| Database is MySQL 8. Tests run against a separate MySQL schema, not SQLite, so row locks and the `CHECK` constraint behave as in production. | `docker-compose.yml`, `docker/mysql/init/01-testing-db.sql`, `README.md` |
| Cache, sessions and queue use Redis 7. | `docker-compose.yml`, `backend/.env.example` |
| Frontend is React 19 with TypeScript, built by Vite 8. Tailwind CSS 4 is used for styling. | `frontend/package.json`, `frontend/vite.config.ts` |
| Browser auth uses the Sanctum session cookie. The SPA and API run on different ports of `localhost`. | `backend/config/sanctum.php`, `frontend/src/lib/api-client.ts` |
| Mail uses real SMTP. The default target is Mailpit. | `backend/config/mail.php`, `README.md` |
| All services run in Docker Compose. | `docker-compose.yml` |

## Organisational constraints

- One repository holds backend, frontend, Docker files and the static site.
  Source: repository layout.
- Migrations and seeders are run by hand, not on container start. Source:
  `docker/php/entrypoint.sh`, `README.md`.

## Conventions

- Domain code lives in `backend/app/Domain/<Context>/` with folders for
  `Models`, `Actions`, `Services`, `Events`, `Listeners`, `Resources`, `Enums`
  and `DTOs` (observed).
- Controllers are in `backend/app/Http/Controllers/Api/V1/`. Form requests
  are in `backend/app/Http/Requests/`.
- Frontend features are in `frontend/src/features/<domain>/`. The `@/` alias
  points at `frontend/src/`. Source: `frontend/vite.config.ts`.
- Money fields are sent as JSON numbers. Source: `frontend/src/types/api.ts`.
- Not applicable: no organisational rules (review, release or branching
  policy) are written in the repository.
