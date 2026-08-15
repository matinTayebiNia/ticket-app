# Ticket App

A ticketing system with a configurable multi-stage approval chain and an outbox-pattern
dispatch module. See `CLAUDE.md` for the full architecture spec this project is built against.

> This README currently documents the **Docker setup** only. The full README (architecture
> overview, design pattern rationale, API reference, state machine diagram, Known Limitations)
> is a separate, not-yet-done deliverable per `CLAUDE.md` §13 — this section does not attempt to
> replace it.

## Docker Setup

The app runs on **Laravel Octane served by FrankenPHP**, split across five containers plus a
one-shot migration step:

| Service     | Role                                                                 | Restart policy      |
|-------------|-----------------------------------------------------------------------|----------------------|
| `mysql`     | MySQL 8.0 database                                                    | `unless-stopped`     |
| `redis`     | Redis 7 — queue backend (`QUEUE_CONNECTION=redis`)                    | `unless-stopped`     |
| `migrate`   | Runs `php artisan migrate --force` once, then exits                   | `no` (one-shot)      |
| `app`       | Octane/FrankenPHP web server (`octane:start --server=frankenphp`)     | `unless-stopped`     |
| `queue`     | `php artisan queue:work redis` — processes outbox delivery, notifications, media cleanup | `unless-stopped` |
| `scheduler` | `php artisan schedule:work` — hourly outbox retry, daily media cleanup | `unless-stopped`     |

`app`, `queue`, `scheduler`, and `migrate` all build from the same image (`Dockerfile`, one
multi-stage build: a Node stage compiles the Vite/Vue frontend, then a `dunglas/frankenphp`
PHP stage installs the app) — only the `command:` differs per service.

**"Restarts itself if it goes down"** is `restart: unless-stopped` on the `app` service — if the
FrankenPHP process crashes, Docker restarts the container automatically. Verify with:

```bash
docker compose kill -s SIGKILL app
docker compose ps app   # should show it back up within a few seconds
```

### One-command bootstrap

```bash
cp .env.example .env    # already done for you by `make setup` if missing
make setup               # builds images, starts the stack, runs migrations, seeds demo data
```

The app is then reachable at `http://localhost:8000` (or whatever `APP_PORT` is set to in `.env`).

Other common commands: `make up`, `make down`, `make logs`, `make test` (runs `php artisan test`
inside the `app` container), `make shell` (bash inside `app`), `make artisan migrate:status`.

### Bare-metal (non-Docker) path

`.env.example` defaults `DB_HOST=mysql` and `REDIS_HOST=redis` — the Docker service names. Running
without Docker, override both to `127.0.0.1` (assuming local MySQL/Redis), and run the three
processes directly instead of as separate containers:

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
# then edit .env: DB_HOST=127.0.0.1, REDIS_HOST=127.0.0.1
php artisan migrate --seed
npm run build

php artisan octane:start --server=frankenphp
php artisan queue:work redis --tries=3
php artisan schedule:work
```

### Observing the outbox retry locally

The `outbox:retry-pending` command runs hourly via the `scheduler` container. To force an
immediate delivery attempt against the mock endpoint without waiting:

```bash
docker compose exec app php artisan outbox:deliver-now {message-id}
docker compose logs -f queue    # watch the delivery attempt land
```

### Media attachments across containers

Ticket attachments go through the existing `app/Services/MediaFile` service, which writes to the
`local` filesystem disk (`storage/app/private/media/...`). Because both the `app` container
(upload) and the `queue` container (`DeleteUnusedMediaFiles` cleanup job) touch that same disk,
`storage_data` is a named volume shared by `app`, `queue`, `scheduler`, and `migrate`, all mounted
at `/app/storage`.

### Documented assumptions

- `CACHE_STORE` and `SESSION_DRIVER` stay on Laravel's `database` driver — only the *queue* moves
  to Redis, per the explicit requirement. Nothing stops you from also moving cache/session to
  Redis later; it's not required by the current scope.
- Base image is `dunglas/frankenphp:1-php8.3`, the officially documented base for Octane +
  FrankenPHP Docker deployments. The `frankenphp` binary checked out locally during development
  (git-ignored) is unrelated to the image — the base image already bundles its own.
- `MOCK_SERVICE_URL` defaults (in `.env.example`) to the `app` service's Docker-internal name
  (`http://app/mock-external-service/deliver`) rather than deriving from `APP_URL`, because the
  `queue` container calling it is now a different container than the one serving it.
