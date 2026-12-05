# 7. Deployment view

## Build and run

The only host prerequisite is Docker with Compose (`README.md`). Source of
truth: `docker-compose.yml`.

```mermaid
flowchart TD
    dev["Developer host"] -->|"docker compose up"| compose["Docker Compose project"]
    compose --> app["app php-fpm 8.4"]
    compose --> web["web nginx 1.27"]
    compose --> queue["queue worker"]
    compose --> sched["scheduler"]
    compose --> mysql[("mysql 8.0")]
    compose --> redis[("redis 7")]
    compose --> fe["frontend node 22 Vite"]
    compose --> mp["mailpit"]
    web -->|"FastCGI port 9000"| app
    app --> mysql
    app --> redis
    queue --> redis
    sched --> mysql
    fe -->|"port 5173"| dev
    web -->|"port 8000"| dev
```

| Service | Image or build | Command or role | Published ports |
|---------|----------------|------------------|-----------------|
| `app` | Built from `docker/php/Dockerfile` | `php-fpm` after `docker/php/entrypoint.sh` | none |
| `web` | `nginx:1.27-alpine` with `docker/nginx/default.conf` | Serves `backend/public` and proxies PHP to `app:9000` | 8000 |
| `queue` | Same build as `app` | `php artisan queue:work redis --tries=3 --timeout=90 --sleep=1` | none |
| `scheduler` | Same build as `app` | `php artisan schedule:work` | none |
| `mysql` | `mysql:8.0` | Database. Init scripts in `docker/mysql/init` create the test schema. | 3306 |
| `redis` | `redis:7-alpine` with append-only file | Cache, sessions, queue | 6379 |
| `frontend` | `node:22-bookworm-slim` | `npm install` then `npm run dev` on port 5173 | 5173 |
| `mailpit` | `axllent/mailpit:latest` | SMTP sink and web inbox | 1025, 8025 |

The Dockerfile installs PHP extensions (pdo_mysql, redis, gd, zip, intl,
pcntl and others) and Composer. Source: `docker/php/Dockerfile`.

## First boot

1. Copy the backend example env file (`backend/.env.example`) to a local env file
   named `.env` in `backend/`. Compose reads it through `env_file`.
2. Optional: copy the frontend example env file (`frontend/.env.example`) to a
   local `.env` in `frontend/`.
3. `docker compose up -d --build`. The entrypoint installs Composer packages
   when the Composer autoload file is missing, and generates `APP_KEY` when it is
   not set. Source: `docker/php/entrypoint.sh`.
4. `docker compose exec app php artisan migrate --seed`. Migrations are not run on start.

## Environment variables

Names only. Values are not recorded here. The full list is in
`backend/.env.example` and `frontend/.env.example`.

| Group | Names |
|-------|-------|
| App | `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `FRONTEND_URL` |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Session and Sanctum | `SESSION_DRIVER`, `SESSION_DOMAIN`, `SESSION_SAME_SITE`, `SESSION_SECURE_COOKIE`, `SANCTUM_STATEFUL_DOMAINS` |
| Redis and queue | `CACHE_STORE`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `QUEUE_CONNECTION` |
| Mail | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |
| SMS | `VONAGE_KEY`, `VONAGE_SECRET`, `VONAGE_SMS_FROM` |
| CRM | `CRM_LOST_THRESHOLD_DAYS`, `CRM_TAX_RATE`, `CRM_KPI_RECOVERY_POINTS`, `CRM_STORE_CACHE_TTL`, `CRM_INVOICE_PREFIX` |
| SPA | `VITE_API_URL` |
| MySQL container | `DB_ROOT_PASSWORD` (root `.env` override, read by `docker-compose.yml`) |

## Production

Not applicable: the repository has no production hosting, Kubernetes or CI
pipeline files. The Compose file is for local development. `docker-compose.yml`
runs the Vite dev server, and `APP_DEBUG` is set through the env file.
