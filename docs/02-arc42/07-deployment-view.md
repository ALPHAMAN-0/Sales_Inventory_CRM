# 7. Deployment view

The repository contains a local Docker Compose setup only. It has no production hosting, Kubernetes manifests or CI pipeline files. Diagram: [C4 deployment view](../03-c4-model/05-deployment.md).

**Evidence:** `docker-compose.yml`, `docker/php/Dockerfile`, `docker/php/entrypoint.sh`, `docker/nginx/default.conf`, `README.md`

## Infrastructure

Compose runs eight services on one host. The Laravel code is mounted into the containers from `backend/`.

| Service | Image or build | Command or role | Published ports |
|---------|----------------|------------------|-----------------|
| `app` | Built from `docker/php/Dockerfile` (PHP 8.4 FPM) | `php-fpm` after `docker/php/entrypoint.sh` | none |
| `web` | `nginx:1.27-alpine` with `docker/nginx/default.conf` | Serves `backend/public` and passes PHP to `app:9000` | 8000 |
| `queue` | Same build as `app` | `php artisan queue:work redis --tries=3 --timeout=90 --sleep=1` | none |
| `scheduler` | Same build as `app` | `php artisan schedule:work` | none |
| `mysql` | `mysql:8.0` | Database. Init scripts in `docker/mysql/init` create the test schema. | 3306 |
| `redis` | `redis:7-alpine` with append-only file | Cache, sessions and queue | 6379 |
| `frontend` | `node:22-bookworm-slim` | `npm install`, then `npm run dev` on port 5173 | 5173 |
| `mailpit` | `axllent/mailpit:latest` | SMTP sink and web inbox | 1025, 8025 |

The Dockerfile installs the PHP extensions the app needs (`pdo_mysql`, `redis`, `gd`, `zip`, `intl`, `pcntl` and others) and Composer (`docker/php/Dockerfile`).

Two ports are published to the host by design: MySQL on 3306 and Redis on 6379. Redis has no password in the Compose file (see [§11](11-risks-and-technical-debt.md)).

## Environments

- **Local development:** the only environment the repository describes. `APP_DEBUG` is set through the env file, and the frontend runs the Vite dev server.
- **Production:** not defined in the repository (inferred from the absence of deployment files).

## First boot

1. Copy `backend/.env.example` to `backend/.env`. Compose reads it through `env_file`.
2. Optional: copy `frontend/.env.example` to `frontend/.env`. The SPA falls back to `http://localhost:8000` without it.
3. Run `docker compose up -d --build`. The entrypoint installs Composer packages when the autoload file is missing, and generates `APP_KEY` when it is not set (`docker/php/entrypoint.sh`).
4. Run `docker compose exec app php artisan migrate --seed`. Migrations are not run on start.

Other commands from the README: `php artisan test`, `php artisan customers:detect-lost`, `php artisan inventory:rebuild`, `php artisan kpi:rebuild`, and `docker compose restart queue` after changing queued code.

## Environment variables

Names only. The full lists are in `backend/.env.example` and `frontend/.env.example`.

| Environment variable | Purpose | Required |
|----------------------|---------|----------|
| `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `FRONTEND_URL` | Application key, environment, debug flag, public URLs | `APP_KEY` is generated on first boot |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection | Yes |
| `SESSION_DRIVER`, `SESSION_DOMAIN`, `SESSION_SAME_SITE`, `SESSION_SECURE_COOKIE`, `SANCTUM_STATEFUL_DOMAINS` | Session and Sanctum cookie settings for the SPA origin | Yes for the SPA login |
| `CACHE_STORE`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `QUEUE_CONNECTION` | Cache, Redis and queue | Yes for the Compose setup |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP target | Yes |
| `VONAGE_KEY`, `VONAGE_SECRET`, `VONAGE_SMS_FROM` | Enables the SMS channel | No |
| `CRM_LOST_THRESHOLD_DAYS`, `CRM_TAX_RATE`, `CRM_KPI_RECOVERY_POINTS`, `CRM_STORE_CACHE_TTL`, `CRM_INVOICE_PREFIX` | Business settings from `backend/config/crm.php` | No, defaults apply |
| `VITE_API_URL` | API origin used by the SPA | No |
| `DB_ROOT_PASSWORD` | MySQL root password for the container, read by `docker-compose.yml` | No, a default applies |
