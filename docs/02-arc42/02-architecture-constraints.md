# 2. Architecture constraints

The constraints below come from the manifests, Docker files and the README. Versions are the ranges the manifests allow, not the exact versions in the lock files.

**Evidence:** `backend/composer.json`, `frontend/package.json`, `docker/php/Dockerfile`, `docker-compose.yml`, `README.md`

## Technical constraints

| Constraint | Background / evidence |
|------------|-----------------------|
| Backend is PHP with Laravel 13. Composer requires PHP `^8.3` and `laravel/framework` `^13.8`. | `backend/composer.json`. The Docker image runs PHP 8.4 FPM (`php:8.4-fpm-bookworm`) and pins the Composer platform to 8.4. |
| Database is MySQL 8. Tests run on a separate MySQL schema, not SQLite, so row locks and the `CHECK` constraint behave as in production. | `docker-compose.yml` (`mysql:8.0`), `docker/mysql/init/`, `backend/phpunit.xml`, `README.md` |
| Cache, sessions and queue use Redis 7 in the example environment. The framework defaults are database-backed, so the env values matter. | `docker-compose.yml` (`redis:7-alpine`), `backend/.env.example` (`CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`), `backend/config/cache.php`, `backend/config/queue.php` |
| Frontend is React 19 with TypeScript (`~6.0.2`), built and served by Vite 8. Tailwind CSS 4 is used for styling. | `frontend/package.json`, `frontend/vite.config.ts` |
| Browser authentication uses the Sanctum session cookie. The SPA and the API run on different ports of `localhost`. | `backend/config/sanctum.php`, `backend/config/cors.php`, `frontend/src/lib/api-client.ts` |
| Mail uses real SMTP. The Compose default target is Mailpit. | `backend/config/mail.php`, `backend/.env.example` (`MAIL_MAILER`), `docker-compose.yml` |
| All services run in Docker Compose for local development. | `docker-compose.yml` |
| Automated tests use Pest 4 on PHPUnit 12. | `backend/composer.json` |

## Organisational constraints

- One repository holds the backend, the frontend, the Docker files and the static site. Source: repository layout.
- Migrations and seeders are run by hand, not when the container starts. Source: `docker/php/entrypoint.sh`, `README.md`.
- Not applicable beyond these: no review, release or branching policy is written in the repository.

## Conventions

- Domain code lives in `backend/app/Domain/<Context>/`. The sub-folders differ per context. The common ones are `Models`, `Actions`, `Services`, `Events`, `Listeners`, `Resources`, `Enums` and `DTOs` (observed).
- Controllers are in `backend/app/Http/Controllers/Api/V1/`. Form requests are in `backend/app/Http/Requests/`. Policies are in `backend/app/Policies/`.
- Frontend features live in `frontend/src/features/<domain>/`. The `@` import alias points at `frontend/src/` (`frontend/vite.config.ts`).
- Money fields are sent as JSON numbers, not strings (`frontend/src/types/api.ts`).
- Stock and invoice numbers are changed only inside a database transaction that takes a row lock (`backend/app/Domain/Sales/Actions/CreateSaleAction.php`).
