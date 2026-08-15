# Ticket App

A ticketing system where end users submit tickets that pass through a **configurable,
multi-stage approval chain** (Level 1 → Level 2 today, more tomorrow — the chain length is
data, not code). On final approval, the ticket is handed to a standalone **Dispatching**
module that delivers it to an external web service using the **transactional outbox
pattern**, with automatic hourly retries and full audit logging of every attempt.

Built against the architecture spec in [`CLAUDE.md`](CLAUDE.md) — read it for the full
rationale behind every design decision named below. Full layer-by-layer implementation
documentation, with real code and diagrams, lives in [`docs/`](docs/index.html) (open
`docs/index.html` in a browser).

---

## Setup & Run

### Bare-metal

Requirements: PHP 8.2+, Composer, Node 18+, MySQL 8, Redis.

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
# Edit .env: DB_HOST=127.0.0.1, REDIS_HOST=127.0.0.1 (the shipped defaults point at Docker
# service names — see "Documented assumptions" below).

php artisan migrate --seed
npm run build

# Three long-running processes (three terminals):
php artisan octane:start --server=frankenphp
php artisan queue:work redis --tries=3
php artisan schedule:work
```

The app is then reachable at `http://localhost:8000`.

### Docker (recommended — one command)

Requirements: Docker + Docker Compose.

```bash
cp .env.example .env    # done automatically by `make setup` if you skip this
make setup                # builds images, starts the stack, runs migrations, seeds demo data
```

The app is reachable at `http://localhost:8000` (or whatever `APP_PORT` is set to in `.env`).

| Service     | Role                                                                    | Restart policy   |
|-------------|--------------------------------------------------------------------------|-------------------|
| `mysql`     | MySQL 8.0 database                                                       | `unless-stopped`  |
| `redis`     | Redis 7 — queue backend (`QUEUE_CONNECTION=redis`)                       | `unless-stopped`  |
| `migrate`   | Runs `php artisan migrate --force`, then seeds, then exits                | `no` (one-shot)   |
| `app`       | Octane/FrankenPHP web server (`octane:start --server=frankenphp`)         | `unless-stopped`  |
| `queue`     | `php artisan queue:work redis` — outbox delivery, notifications, cleanup  | `unless-stopped`  |
| `scheduler` | `php artisan schedule:work` — hourly outbox retry, daily media cleanup    | `unless-stopped`  |

`app`, `queue`, `scheduler`, and `migrate` all build from the same image (one multi-stage
`Dockerfile`: a Node stage compiles the Vite/Vue frontend, then a `dunglas/frankenphp` PHP
stage installs the app) — only the `command:` differs per service. **"Restarts itself if it
goes down"** is `restart: unless-stopped` on `app` — verify with:

```bash
docker compose kill -s SIGKILL app
docker compose ps app   # back up within a few seconds
```

Other commands: `make up`, `make down`, `make logs`, `make test` (runs `php artisan test`
inside the `app` container), `make shell`, `make artisan <cmd>`.

### Quality gate — run before every commit

```bash
./vendor/bin/pint            # formatting
./vendor/bin/phpstan analyse # Larastan, level 5
php artisan test              # 80+ tests
```

### Default seeded accounts

| Role             | Email                   | Password   |
|------------------|--------------------------|------------|
| Level 1 Manager  | `level1@example.test`    | `password` |
| Level 2 Manager  | `level2@example.test`    | `password` |
| Demo user        | `user@example.test`      | `password` |

Admins exist **exclusively** via seeder (`AdminUserSeeder`) — there is no self-registration
path for admin roles anywhere in the app. Register a new account via `/register` for the
end-user side, or use the seeded demo user above.

`DemoDataSeeder` (run automatically by `migrate --seed` / `make setup`) also seeds one ticket
per status — `pending` (awaiting Level 1), `pending` (awaiting Level 2), `rejected`,
`dispatching`, `dispatched`, and `dispatch_failed` with two prior failed `outbox_attempts`
rows already recorded — so every UI state and the retry mechanism are visible immediately,
without walking a ticket through the chain by hand or waiting an hour.

---

## Features

- Registration and session-cookie login for end users.
- Ticket creation: title, description, one mandatory attachment (PDF or image, real MIME
  sniffing, size-capped), via the existing in-house media service.
- A user sees only their own tickets, their live status, and — if rejected — which step
  rejected it, by whom, and why.
- Two seeded admin levels list/view tickets in their queue, approve or reject with a
  mandatory reason, and bulk-approve (ineligible tickets are skipped and reported, never
  silently dropped).
- On final approval, the ticket is hand off to the Dispatching module, which delivers it to
  a token-guarded mock external endpoint with automatic hourly retries and a full attempt
  log.
- Queued notification (mail + database channel) to the ticket owner on approval or
  rejection.
- Ticket list and ticket detail are Vue 3 (Composition API) consuming the internal JSON API
  — Blade provides the shell/mount point only.
- Dockerized: Octane/FrankenPHP web, queue worker, scheduler, MySQL, Redis, each its own
  container with independent restart policy.
- CI: Pint, Larastan (level 5), and the full test suite on every push/PR.

### Documented design assumptions

- **Auth is session/cookie-based, not Sanctum tokens.** The Vue app is served same-origin
  from a Blade shell, so cookie auth + CSRF (Axios's built-in `XSRF-TOKEN` handling) is
  simpler than a token flow for this project's scope.
- **Login/register are plain Blade forms, not Vue.** CLAUDE.md §2.5 requires Vue only for
  the ticket list and detail views; auth pages stay server-rendered, matching the pattern
  the layout's own logout form already used.
- **`CACHE_STORE` and `SESSION_DRIVER` stay on Laravel's `database` driver.** Only the queue
  moves to Redis. Nothing stops moving cache/session to Redis too; it isn't required by the
  current scope.
- **Media disk defaults to `local`, not S3.** The existing media service supports both; an
  `s3` disk is already configured and can be switched to via `MEDIA_FILES_DISK` without
  application code changes.
- **`.env.example` defaults `DB_HOST`/`REDIS_HOST` to the Docker service names** (`mysql`,
  `redis`) since Docker is the primary path — bare-metal users override both to `127.0.0.1`.
- **Base image is `dunglas/frankenphp:1-php8.4`**, matching the PHP version this repo's own
  CI already validates against (`composer.lock` resolves several dependencies that require
  PHP ≥8.4.1).
- **Larastan runs against a checked-in baseline** (`phpstan-baseline.neon`, 50 entries).
  Nearly all of it is inside the pre-existing in-house media service, which CLAUDE.md §7
  explicitly says not to modify, plus a handful of false positives from a known Larastan
  limitation: it doesn't infer property types through Laravel 11+'s method-based `casts()`
  the way it does the older `protected $casts` array. New code is held to a clean level-5
  standard; the baseline only grandfathers what was already there.

---

## Architecture overview

Modular monolith: a thin Laravel core plus two self-contained modules under `Modules/`,
registered as **plain PSR-4 namespaces** (no module package — `nwidart/laravel-modules` was
deliberately not installed; see CLAUDE.md §5) with their own service providers, routes, and
migrations. A third module, **Media**, is a pre-existing in-house file service the ticketing
module consumes but does not own or modify.

```
Modules/
├── Ticketing/     approval chain, state machine, tickets — Domain · Application · Infrastructure · Http
├── Dispatching/   outbox pattern, retry, delivery — knows nothing about tickets
└── (Media is under app/, pre-existing, not rebuilt — see "Media service integration" below)
```

**The dependency rule is strict and one-directional: `Dispatching` never imports anything
from `Ticketing`.** Verified — a repository-wide search for `Modules\Ticketing` inside
`Modules/Dispatching` returns zero matches. The only two crossing points, in either
direction:

- `Modules/Ticketing/Listeners/HandOffToDispatch` — the single place Ticketing reaches into
  Dispatching, and only by calling its published Application-layer entry point
  (`QueueMessageAction`), never its Domain, Infrastructure, or Models.
- `Modules/Ticketing/Listeners/RecordStatusChange` — reacts to `MessageDispatched` /
  `MessageFailed` over Laravel's event bus. Dispatching fires these events without knowing
  or caring who's listening; it never imports a Ticketing class to do so.

Full layer-by-layer reference for both modules — every controller, action, listener, model,
policy, migration — is in [`docs/ticketing-module.html`](docs/ticketing-module.html) and
[`docs/dispatching-module.html`](docs/dispatching-module.html).

### The three-way separation

A recurring theme across both modules is refusing to collapse three genuinely different
concepts into one column or one table:

| Concept | Where | Answers |
|---|---|---|
| **Lifecycle state** | `tickets.status` (5 values, level-agnostic) | "Where is this ticket right now?" |
| **Position in the chain** | `tickets.current_step_order` (a pointer into `approval_steps`) | "What happens next?" — an indexed `WHERE`, never a log aggregation |
| **Audit history** | `ticket_logs` (append-only) | "How did we get here?" — who did what, when, why |

The same principle is applied a second time inside Dispatching: `outbox_messages` holds
current delivery state, `outbox_attempts` holds full history — see
["Why Outbox"](#outbox-pattern--retry-strategy) below.

---

## State machine

The ticket lifecycle is enforced by an explicit state machine
(`TicketStateMachine::transition()`), not a status column any code path can overwrite — it
is the **only** method in the codebase permitted to assign `Ticket::$status`, and it throws
`InvalidTicketTransition` on anything not in the graph below.

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Rejected: reject (mandatory reason)
    Pending --> Dispatching: guard — last step approved
    Dispatching --> Dispatched: delivery succeeded
    Dispatching --> DispatchFailed: delivery failed
    DispatchFailed --> Dispatching: retry (hourly)
    Rejected --> [*]
    Dispatched --> [*]
```

Note the **missing `DispatchFailed → Dispatched` edge** — a retry that ultimately succeeds
must re-enter `Dispatching` first; `RecordStatusChange` explicitly steps through it rather
than skipping the hop.

`Pending → Dispatching` is gated by a guard, not free:
`ApprovalChain::isFullyApproved($currentStepOrder, $maxStepOrder)` — a pure function over
two integers, testable in complete isolation. The dispatch decision is raised by the domain
event `TicketFullyApproved`; it is **never** derived by scanning and folding `ticket_logs`
at decision time.

**Concurrency:** every decision action locks the ticket row (`lockForUpdate()`) for the
duration of its transaction, *and* `ticket_logs.approval_dedup_key` carries a unique index —
two independent defenses against the same double-dispatch race, both required (see
CLAUDE.md §4.3).

Full transition table, the guard's code, and the concurrency story:
[`docs/state-machine.html`](docs/state-machine.html).

---

## Design patterns — what, where, why

| Pattern | Where | Why |
|---|---|---|
| **State Machine + Guard** | `Ticketing/Domain/StateMachine` | One choke point for every status write; a pure guard on the one non-trivial transition. |
| **Outbox** | `Dispatching` (whole module) | Decouples the approval transaction from an unreliable external call; makes retry a property of data, not a running process. |
| **Repository** | Both modules' `Infrastructure/Persistence` | Decouples use cases from Eloquent; makes the workflow unit-testable against an in-memory fake. |
| **Action / Command** | Both modules' `Application/Actions` | One use case, one `handle()`, narrow constructor deps — this project's entire service layer, deliberately with no `TicketService` forwarding to it (a dead layer that would drag every use case's dependencies into one constructor). |
| **Adapter** | `Dispatching/Infrastructure/HttpMessageTransport` | Normalizes the external HTTP contract (and two distinct failure modes — a clean 5xx vs. total unreachability) into a domain-shaped `TransportResult`. The domain never learns what a status code is. |
| **Strategy** | `Dispatching`, container-bound `MessageTransportInterface` | `Http` in production, `Fake` in tests — swapped at the container binding, zero conditionals in the domain. |
| **Decorator** | `Dispatching/Infrastructure/LoggingTransportDecorator` | Records an `outbox_attempts` row on every call, success or failure, as a cross-cutting concern — keeps `AttemptDeliveryAction` free of persistence code. |
| **Policy** | `Ticketing/Policies/TicketPolicy` | Per-level authorization lives in exactly one place, never inline in a controller `if`. |
| **DTO / value object** | Both modules | Readonly, typed data crossing layer boundaries — no associative arrays as pseudo-objects. |
| **Observer (domain events)** | Both modules | An action raises a fact; listeners react. It's also the literal module-boundary mechanism — Dispatching fires, Ticketing chooses to listen. |

Every pattern above has a real, currently-used *second* implementation — `FakeMessageTransport`
alongside `HttpMessageTransport`, an in-memory repository fake alongside the Eloquent one in
tests — not a speculative shape added to look sophisticated (CLAUDE.md §8's anti-pattern
guard). Full justification for each, with real code:
[`docs/design-patterns.html`](docs/design-patterns.html).

---

## Outbox pattern & retry strategy

The moment a ticket is fully approved, something has to call an external HTTP endpoint that
can be slow, flaky, or down. Doing that call *inside* the approval transaction would make the
ticket's final-approval decision — which must be durable and instant — depend on a system
this app doesn't control. The **Outbox pattern** breaks that coupling: the approval
transaction only writes a row saying "this needs delivery," exactly as reliable as the
database already is. Delivery becomes a background concern, retried as a property of data.

**Two tables, not one** — `outbox_messages` holds current state (`status, attempt_count,
next_attempt_at, last_error`; the entire scheduler query is
`WHERE status='pending' AND next_attempt_at<=NOW()` on a composite index);
`outbox_attempts` holds full history (one row per attempt, success or failure). Answering
"should I retry this?" from attempts alone would mean aggregating rows every time — the same
log-folding mistake the ticket/log split avoids, through a different door.

**Retry — two independent tiers, and the trade-off is deliberate:**

1. **Self-healing tier** — `DeliverOutboxMessage` job: `$tries = 3`,
   `backoff() = [3600, 3600, 3600]` (literally hourly).
2. **Backstop tier** — `outbox:retry-pending`, scheduled hourly, re-queues anything still
   `pending` past its `next_attempt_at` — catches whatever the job's own chain didn't (a
   crashed worker, a lost queue message, exhausted retries).

`WithoutOverlapping((string) $outboxMessageId)->releaseAfter(30)` is what stops the two
tiers from ever double-delivering the same message — by design, not an afterthought. The
trade-off: losing either tier degrades recovery speed, but a delivery failure is never
silently lost, and evaluating it doesn't require waiting an hour —
`php artisan outbox:deliver-now {message}` forces an immediate attempt.

**Idempotency:** `idempotency_key = "ticket:{id}"`, checked before creating a message; a race
between two simultaneous callers is caught as a unique-constraint violation and recovered by
re-fetching the row that won. If a final approval is somehow recorded twice, only one outbox
message ever exists.

Full detail, including the Adapter/Strategy/Decorator code:
[`docs/dispatching-module.html`](docs/dispatching-module.html).

### Observing a retry locally

```bash
# Docker
docker compose exec app php artisan outbox:deliver-now {message-id}
docker compose logs -f queue

# Bare-metal
php artisan outbox:deliver-now {message-id}
```

The seeded demo data already includes a `dispatch_failed` ticket
(`TCK-2026-0006`) with two prior failed `outbox_attempts` rows and
`next_attempt_at` roughly an hour out — visible immediately without triggering anything.

---

## Adding a third approval level

The number of approval levels is data, not code — `approval_steps` is the entire answer.
The test that proves this
(`tests/Feature/Ticketing/TicketApprovalWorkflowTest::test_adding_a_third_step_via_seeder_extends_the_chain_with_no_code_change`)
does exactly this:

```php
ApprovalStep::query()->create([
    'order' => 3,
    'name' => 'Director sign-off',
    'required_role' => UserRole::AdminLevel2, // reuses an existing role
]);
```

One seeder row, zero changes to `ApprovalChain`, `TicketStateMachine`, or any Action — the
guard (`current_step_order > ApprovalStep::maxOrder()`) and every approve/reject path read
the chain from this table, never a hard-coded count. If the new level needs a genuinely
distinct admin (not an existing Level 1/2 acting again), that's one additional
`UserRole` enum case to represent the new role — a one-line addition to provision a new
admin tier, not a change to any workflow logic.

---

## Media service integration

Ticket attachments are validated and stored through the **existing in-house media service**
(`app/Services/MediaFile`, `app/Models/MediaFile`, consumed via the `HasMediaFiles` /
`InteractsWithMediaFiles` contract and trait) — per CLAUDE.md §7, this project does not
design a media table, install a media package, or build an upload pipeline. Tickets register
a single-file `ticket_attachment` collection; `CreateTicketAction` attaches an
already-uploaded file by UUID (`$ticket->addOrReplaceMediaFile($uuid, Ticket::ATTACHMENT_COLLECTION)`).

What remains this project's own responsibility, per the same section: mandatory-attachment
and MIME-sniffing validation at the request boundary (`StoreTicketRequest`, real MIME
detection, PDF/JPEG/PNG/WebP only, hard size cap), and download authorization — an
attachment is only reachable through a signed URL gated by whether the requester can view
the parent ticket (`TicketPolicy::view`), never by guessing a filename.

---

## API reference (Vue-consumed routes)

All paths relative to `/api/v1`, session/cookie-authenticated (`web` middleware group, not
Sanctum):

| Method | Path | Body | Notes |
|---|---|---|---|
| GET | `/tickets` | — | Paginated, `?page=&status=`. Own tickets only. |
| POST | `/tickets` | `{title, description, attachment_uuid}` | Throttled (`ticket-creation`). |
| GET | `/tickets/{ticket}` | — | 403 unless owner or admin. |
| GET | `/admin/tickets` | — | Caller's step queue. Admin only. |
| POST | `/admin/tickets/bulk-approve` | `{ticket_ids: number[]}` | Ineligible IDs reported as skipped, not errored. |
| POST | `/admin/tickets/{ticket}/approve` | — | 403 unless caller's role matches the current step. |
| POST | `/admin/tickets/{ticket}/reject` | `{reason}` | Reason mandatory. |
| POST | `/media-files` | multipart `file` | Attachment upload, step 1 of ticket creation. |

Full field-level `TicketResource`/`TicketLogResource` shape, the three composables that call
these endpoints, and the Blade↔Vue `data-*` attribute wiring:
[`docs/frontend-services.html`](docs/frontend-services.html).

---

## Testing

```bash
php artisan test
```

80 tests, 258 assertions, SQLite in-memory. Covers the full legal/illegal transition matrix,
the `Pending → Dispatching` guard in isolation, concurrent-approval locking, the third-level
seeder claim above, rejection at every step, cross-level authorization, double-approval
rejection via the unique index, attachment validation (missing / renamed `.exe`, ownership),
failed-delivery → `DispatchFailed` with `next_attempt_at` ~1 hour out, idempotency-key
uniqueness, bulk-approve idempotency and skip reporting, and the documented JSON API shape.
`Storage::fake()`, `Queue::fake()`, `Notification::fake()`, `Event::fake()`, `Http::fake()` —
no network or real filesystem access in the suite.

CI (`.github/workflows/`) runs Pint, Larastan (level 5, against the checked-in baseline), and
the full test suite on every push/PR to `main`/`develop`.

---

## Known Limitations

**A ticket carries its position in the approval chain directly, rather than through a
separate workflow-instance record.** This means a ticket has exactly one pass through the
chain: a rejected ticket cannot be revised and resubmitted as a second, independently tracked
round; a ticket cannot sit in two parallel chains at once; and an in-flight ticket cannot be
pinned to a flow version, so changing the chain while tickets are in progress would require a
data decision rather than a configuration change. At the current scope none of these cost
anything — the chain is linear, single-pass, and changes between deployments rather than
during them. The migration path is bounded: move `current_step_order` and
`rejected_at_step_id` out of `tickets` into a `ticket_workflow_instances` table with a
`flow_version` column, and move the row lock in the approval transaction onto the instance
row. `approval_steps`, the state machine, and the dispatch module are unaffected. The lock
detail is not optional — if the pointer moves to another table and the lock stays on
`tickets`, the double-dispatch race returns, and returns silently, because the code still
appears to lock something.

**Approval steps are linear.** No branching, no conditional routing, no parallel approvers —
every step has exactly one predecessor and one successor.

**The mock endpoint is not a real integration.** No contract test guards its payload shape;
it exists to exercise the outbox/retry mechanism, not to validate against a real third-party
API contract.

**Notifications are queued but not deduplicated** across rapid successive decisions on the
same ticket.

**No soft deletes on tickets.** The audit log (`ticket_logs`) is the only record of history —
a deleted ticket's timeline is gone with it, by design; nothing in this codebase ever
soft-deletes or updates a `ticket_logs` row.

**Larastan runs against a checked-in baseline**, not a clean slate — see "Documented design
assumptions" above for why, and what's actually in it.
