

## 1. Mission

Deliver a **ticketing system** where end users submit tickets and a **configurable
multi-stage approval chain** (Level 1 Manager → Level 2 Manager today, more tomorrow)
approves or rejects them. On final approval the ticket is handed to a **dispatch module**
that delivers it to an external web service, with **automatic hourly retries** on failure
and **full audit logging** of every attempt.

The evaluation is not "does it work" — it is **"is it architected well."**
Score weighting from the client (internalise this; it is your prioritisation function):

| Area | Weight | Your interpretation |
|---|---|---|
| Architecture & system design | **25%** | Layering, design patterns, state management |
| Code quality & SOLID | **25%** | Naming, separation of concerns, cleanliness |
| Workflow & retry mechanism | **15%** | Correct process implementation |
| Documentation & README | **10%** | Clear, reproducible setup |
| Tests | **10%** | At least one unit/feature test on the ticket workflow |
| Vue.js on the frontend | **10%** | Ticket list + detail loaded via internal API |
| Bonus | **5%** | Notifications, logging, Docker, UI polish |

**Half the score is architecture and code quality.** A feature-complete project with fat
controllers fails. A well-layered project with one missing bonus feature wins.

**Deadline: 4 days.** Budget accordingly — see §12.

---

## 2. Functional Requirements

### 2.1 End user
- Registers and logs in.
- Creates a ticket with: **title**, **description**, **one mandatory attachment**
  (PDF or image only).
- Sees their own tickets and their statuses, including **which step rejected the ticket,
  by whom, and why**. Never sees other users' tickets.

### 2.2 Approval chain
- Two admins are created **exclusively via seeder** — no self-registration path for admins.
- Admins can list and view tickets, **approve or reject with a mandatory text reason**,
  and perform **bulk approve**.
- Flow: Level 1 approves → the ticket advances to Level 2. Level 2 approves → the ticket
  is handed to the dispatch module. Either level may reject → the flow terminates.
- **The number of approval levels is data, not code.** Adding a Level 3 tomorrow must
  cost one seeder row and zero code changes. This is a hard design constraint — see §3.

### 2.3 Mock external web service
- A self-hosted endpoint inside the project that **randomly** returns `200 OK` (success)
  or `500 Internal Server Error` (failure).
- On failure: **retry every hour until success.**
- **Every** attempt — successful and failed — is recorded.

### 2.4 Notifications
When a ticket is approved or rejected, the user receives a notification or email. May be
faked (`log`/`array` driver) and **must be queued**.

### 2.5 Frontend
The ticket **list** and ticket **detail** must be rendered by **Vue.js consuming an
internal Laravel API** — not server-rendered Blade. Blade provides the shell/mount point
only. Laravel Mix/Vite or a CDN `<script>` tag are both acceptable.

---

## 3. Data Model

Six tables plus framework tables. The design separates three concepts that are commonly
(and wrongly) collapsed into one status column: **lifecycle state**, **position in the
approval chain**, and **audit history**.

### 3.1 `users`
One identity table. **There is no separate `actors` or `admins` table** — a second
identity table would mean two auth guards, two FK targets, and polymorphic actor columns
in the log, all to express what a single `role` column already expresses.

`id`, `name`, `email`, `password`, `role` (enum: `user`, `admin_level_1`, `admin_level_2`)

### 3.2 `tickets`
`id`, `user_id`, `tracking_code` (unique), `title`, `description`, `status` (enum, §4),
`current_step_order`, `rejected_at_step_id` (nullable)

- `tracking_code` is a short human-readable reference (`TCK-2026-0042`) generated on creation
  and shown to the user everywhere the ticket appears. It costs one column and one generator,
  and it is what a real support user quotes on the phone. It is **not** related to the
  workflow-instance question in §14.2 — do not conflate the two.
- `current_step_order` is a **projection** of the log — a pointer to the step awaiting
  action. It exists so that "tickets waiting on my level" is an indexed `where`, not a
  log aggregation. It must be reconstructible from the log at any time
  (`ticketing:rebuild-projections`). A reconstructible cache is engineering; unreconstructible
  duplication is debt.
- `rejected_at_step_id` denormalises which step rejected the ticket, so list views for both
  the user and admins need no join. The full reason text still comes from the log.

### 3.3 `approval_steps`
The chain definition — configuration rows, **not** per-ticket rows.

`id`, `order`, `name`, `required_role`

Seeded as: `(1, 'Technical review', admin_level_1)`, `(2, 'Final approval', admin_level_2)`.
Level 3 = one more row. This table is the entire answer to "what if another admin layer
appears."

### 3.4 `ticket_logs`
Append-only audit trail. **No updates, no soft deletes, ever.**

`id`, `ticket_id`, `sequence`, `action` (enum, §3.7), `actor_id`, `actor_role`,
`approval_step_id`, `from_status`, `to_status`, `reason`, `context` (json), `occurred_at`,
`approval_dedup_key`

- `actor_role` is a **snapshot**, not a join. If a user is promoted from Level 1 to Level 2
  next month, the timelines of old tickets must not silently rewrite themselves.
- `approval_dedup_key` holds `{ticket_id}:{approval_step_id}` for `approved` rows and `null`
  for everything else, with a **unique index**. MySQL permits multiple nulls in a unique
  index, which gives partial-index behaviour without partial-index support — a
  database-level guarantee against double approval of the same step.
- `sequence` is unique per ticket and gives a stable ordering independent of timestamp
  collisions.

### 3.5 `outbox_messages` / `outbox_attempts`
See §6 — these belong to the dispatch module and know nothing about tickets.

### 3.6 Media
Provided by an existing in-house service. See §7. **Do not design a media table.**

### 3.7 `TicketLogAction` enum

```php
enum TicketLogAction: string
{
    case Created           = 'created';
    case Approved          = 'approved';
    case Rejected          = 'rejected';
    case DispatchQueued    = 'dispatch_queued';
    case DispatchSucceeded = 'dispatch_succeeded';
    case DispatchFailed    = 'dispatch_failed';
}
```

**The enum records what happened. Who did it and at which step are columns.** A case named
`ApprovedByLevel1` would reintroduce, in the log, exactly the hard-coded level coupling
this design removes from the status. If adding an approval level requires touching an enum,
the enum is wrong.

Per-attempt HTTP detail does **not** go here — it lives in `outbox_attempts`. `ticket_logs`
records milestones only. Two sources of truth for the same fact is a defect.

### 3.8 Framework tables
`jobs`, `failed_jobs`, `notifications`, `sessions`, `password_reset_tokens`, `cache` — publish
Laravel's own migrations. `notifications` is required by §2.4.

---

## 4. Ticket Lifecycle & Approval Chain

### 4.1 Status enum — five states, level-agnostic

```php
enum TicketStatus: string
{
    case Pending        = 'pending';
    case Rejected       = 'rejected';
    case Dispatching    = 'dispatching';
    case Dispatched     = 'dispatched';
    case DispatchFailed = 'dispatch_failed';

    /** @return array<int, self> */
    public function allowedTransitions(): array { /* ... */ }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), strict: true);
    }

    public function isTerminal(): bool { /* ... */ }
    public function label(): string { /* human-readable, i18n-ready */ }
}
```

Transitions: `Pending → Rejected`, `Pending → Dispatching`, `Dispatching → Dispatched`,
`Dispatching → DispatchFailed`, `DispatchFailed → Dispatching` (retry).

### 4.2 The guard

`Pending → Dispatching` is not a free transition. It is guarded by:

```php
$ticket->current_step_order > ApprovalStep::maxOrder()
```

Guards are the standard state-machine mechanism for exactly this. The state machine did not
get weaker by dropping per-level statuses — it got smaller and gained a guard.

The dispatch decision is raised by the domain event `TicketFullyApproved`, fired when the
pointer passes the last step. **It is never derived by scanning and folding the log at
decision time.**

### 4.3 Approving

Every approval runs inside a transaction:

1. `lockForUpdate()` on the ticket.
2. Assert `actor.role === currentStep.required_role` — this rejects both out-of-order
   approval and duplicate approval.
3. Append the log row (with `approval_dedup_key`).
4. Advance `current_step_order`.
5. If the pointer passed the last step, transition to `Dispatching` and fire
   `TicketFullyApproved`.

Without the lock, two concurrent approvals can both conclude "the chain is complete" and
dispatch twice. This is the single most likely correctness bug in the project — the lock
and the unique index are two independent defences against it, and both are required.

### 4.4 Rejecting
Reason is mandatory. Write `rejected_at_step_id`, set status to `Rejected`, log with
`actor_id`, `actor_role`, `approval_step_id`, and the reason. Terminal.

### 4.5 Bulk approve
Operates only on tickets whose `current_step_order` matches the acting admin's level.
Non-eligible tickets are **skipped and reported** ("3 of 10 were not eligible"), not
silently dropped and not treated as an error. The operation is idempotent — resubmitting
the same IDs is a no-op.

### 4.6 Display
A single `Pending` status alone would tell the user very little. Compose the label in the
presentation layer: `status.label()` + `currentStep.name` → "Pending — technical review".
The database stays simple; the UI stays informative.

---

## 5. Module & Layer Structure

Modular monolith. Three modules plus core. Inside each module, dependencies point **inward**.

**`Modules/` is a plain PSR-4 namespace registered in `composer.json` — not a module package.
Do not install `nwidart/laravel-modules` or any equivalent.** For a four-day scope it adds
setup and configuration surface that earns nothing in the evaluation table, and forces the
reviewer to learn a tooling layer before reading the architecture. Each module gets its own
service provider, registered normally in `config/app.php` (or `bootstrap/providers.php`), which
binds its contracts and loads its routes and migrations. The module boundary is enforced by
discipline and code review, not by a package.

```
Modules/
├── Ticketing/
│   ├── Domain/
│   │   ├── Enums/            TicketStatus, TicketLogAction
│   │   ├── Events/           TicketSubmitted, TicketApproved, TicketRejected,
│   │   │                     TicketFullyApproved
│   │   ├── Exceptions/       InvalidTicketTransition, StepNotAssignableToActor
│   │   ├── Contracts/        TicketRepositoryInterface
│   │   └── StateMachine/     TicketStateMachine, ApprovalChain
│   ├── Application/
│   │   ├── Actions/          CreateTicket, ApproveTicket, RejectTicket, BulkApproveTickets
│   │   └── DTOs/             CreateTicketData, ApprovalDecisionData
│   ├── Infrastructure/
│   │   └── Persistence/      EloquentTicketRepository
│   ├── Http/                 Controllers{Web,Api,Admin}, Requests, Resources, Middleware
│   ├── Listeners/            HandOffToDispatch, RecordStatusChange, SendDecisionNotification
│   ├── Models/               Ticket, TicketLog, ApprovalStep
│   ├── Policies/             TicketPolicy
│   ├── Notifications/        TicketDecisionNotification (ShouldQueue)
│   └── Database/             migrations, seeders, factories
│
├── Dispatching/              §6 — knows nothing about tickets
│   ├── Domain/Contracts/     MessageTransportInterface, OutboxRepositoryInterface
│   ├── Domain/Events/        MessageDispatched, MessageFailed
│   ├── Application/Actions/  QueueMessage, AttemptDelivery
│   ├── Infrastructure/       HttpMessageTransport, FakeMessageTransport,
│   │                         LoggingTransportDecorator
│   ├── Console/              outbox:retry-pending
│   ├── Jobs/                 DeliverOutboxMessage
│   └── Models/               OutboxMessage, OutboxAttempt
│
└── Media/                    Pre-existing in-house service — see §7. DO NOT REBUILD.
```

**Non-negotiable dependency rules:**
- `Domain` imports nothing from `Infrastructure` or `Http`.
- `Application` depends on `Domain` contracts only.
- **`Dispatching` never imports anything from `Ticketing`.** The dependency runs one way.
- Cross-module communication is by **domain event or published contract**, never by direct
  class import of another module's internals.
- Bind interfaces to implementations in each module's own service provider.

Use `Relation::enforceMorphMap()` in a core service provider for any polymorphic relation in
the project. Class strings in the database break the day a namespace moves; morph aliases do not.

---

## 6. Dispatch Module — Outbox Pattern

The dispatch layer is a standalone module implementing the **transactional outbox** pattern.
It accepts an opaque payload and guarantees eventual delivery. It has no concept of a ticket.

### 6.1 `outbox_messages`
`id`, `idempotency_key` (unique), `target`, `payload` (json), `status`, `attempt_count`,
`next_attempt_at`, `last_error`, `reference_type`, `reference_id`

### 6.2 `outbox_attempts`
`id`, `outbox_message_id`, `attempt_number`, `status_code`, `response_body` (truncated),
`duration_ms`, `error_message`, `attempted_at`

### 6.3 Why two tables
With attempts alone, answering "should I retry this?" means aggregating attempt rows — the
same log-folding mistake §3.2 avoids, re-entering through the back door. `outbox_messages`
holds current state; `outbox_attempts` holds history. The scheduler query is:

```sql
where status = 'pending' and next_attempt_at <= now()
```

with a composite index on `(status, next_attempt_at)`. Nothing else.

### 6.4 Retry
Hourly, per the brief. Implement with a queued job carrying `$tries` plus a `backoff()` of
hourly intervals, **and** an hourly scheduled command that re-queues anything stuck in
`pending` past its `next_attempt_at`. The job self-heals; the scheduler catches what the
queue dropped. Use `WithoutOverlapping` keyed by message ID so the two paths can never
double-deliver. Document the choice in the README.

### 6.5 Reporting back
`Dispatching` emits `MessageDispatched` / `MessageFailed`. `Ticketing` listens and updates
the ticket status. This is the **only** channel between the modules.

`reference_type` / `reference_id` exist for tracing and debugging **only**. The moment a
`if ($message->reference_type === 'ticket')` appears inside `Dispatching`, the module has
lost its independence — treat that line as a build failure.

### 6.6 Idempotency
`idempotency_key` is `ticket:{id}` (set by the caller, opaque to the module). If a final
approval is somehow recorded twice, only one outbox message exists.

### 6.7 Consistency note
`Dispatching`/`Dispatched`/`DispatchFailed` on the ticket are projections of outbox state —
the same principle as `current_step_order`. Keep it consistent; do not invent a second
mechanism.

---

## 7. Media — Existing In-House Service

**A media/file service already exists and will be present in the repository before you start.
Do not design a media table, do not install a media package, do not build an upload pipeline.**

Your job:

1. **Read the existing service first.** Locate its module, service provider, contracts, and
   migrations before writing any code that touches files.
2. **Conform to its API.** Use its documented interface for storing and retrieving the ticket
   attachment. Match its conventions for disks, paths, and collections.
3. **Do not modify it** to fit the ticketing module. If it genuinely cannot express what the
   ticket flow needs, say so explicitly and propose the change — do not fork or work around it.
4. **State the integration point in the README** — one short paragraph naming the service and
   the interface used.

What remains your responsibility, regardless of what the service does:

- Validation at the request boundary: mandatory attachment, real MIME sniffing
  (`mimetypes:application/pdf,image/jpeg,image/png,image/webp`), and a hard size cap.
- Authorisation on download: an attachment must never be reachable by anyone who cannot read
  the parent ticket, and never by guessing a filename.

---

## 8. Design Patterns — Use With Intent

The brief asks for **Strategy, Adapter, or Repository** in the web-service layer. Use each
where it genuinely earns its place, and **justify each one in the README**:

- **Outbox** — decouples the approval transaction from an unreliable external call, and makes
  retry a property of the data rather than of a running process.
- **Repository** — decouples use cases from Eloquent and makes the workflow unit-testable
  with an in-memory fake.
- **Adapter** — `HttpMessageTransport` adapts the external HTTP contract to the domain port
  `MessageTransportInterface`. The domain never learns what a status code is.
- **Strategy** — the transport implementation is swapped at container level (`Http` in
  production, `Fake` in tests) with no conditional in the domain.
- **Decorator** — `LoggingTransportDecorator` records attempts as a cross-cutting concern
  instead of scattering `Log::info()` through business logic.
- **State machine with guards** — §4.
- **Action / Command** — one use case per class, single `handle()`. The highest-leverage move
  against fat controllers and fat services.

**Anti-pattern guard:** do not add a pattern with exactly one implementation and no
foreseeable second one, and do not write a factory for something the container already
solves. Over-engineering scores no better than under-engineering.

---

## 9. Coding Standards

**SOLID, applied concretely:**

- **S** — `ApproveTicketAction` approves. It does not also notify, log, and call HTTP; it
  raises an event and listeners handle the rest.
- **O** — a new approval level requires a seeder row. A new transport requires a class.
  Neither requires editing a `switch`.
- **L** — `FakeMessageTransport` is substitutable for `HttpMessageTransport` everywhere,
  including exception behaviour.
- **I** — narrow interfaces. `MessageTransportInterface` has one method. Do not build a
  `TicketServiceInterface` with fourteen.
- **D** — controllers and actions type-hint **interfaces**; the container resolves them.

**Hard rules:**

- Controllers: **max ~15 lines per method.** Validate (FormRequest) → authorise (Policy) →
  call action → return Resource. Nothing else.
- **Actions are this project's service layer.** One use case per class, one `handle()` method.
  Do not also build a `TicketService` that delegates to them — a class whose only job is to
  forward a call is a dead layer. A fat service also drags every use case's dependencies into
  one constructor, so testing `create` ends up mocking the transport. The single permitted
  service is a thin **published contract** at a module boundary (e.g. `TicketingService`)
  whose only purpose is to keep other modules out of this module's internals.
- `declare(strict_types=1);` in every PHP file. Typed properties, typed returns.
- Readonly DTOs across layer boundaries. No associative arrays as pseudo-objects.
- Eloquent models: relations, casts, scopes. **No business logic.**
- No code anywhere assigns `$ticket->status` directly — every transition goes through the
  state machine. That invariant is what the whole design protects.
- Every state-changing operation runs in a transaction; approvals take a row lock.
- No N+1 queries. Eager-load explicitly; enable `Model::preventLazyLoading()` in local/testing.
- No `env()` outside `config/`.
- English identifiers and comments. Comment the **why**, never the **what**.
- **Laravel Pint** for formatting, **Larastan** at level 5 minimum.
- Conventional Commits, small and atomic. The commit history is part of what a reviewer judges.

---

## 10. Security

- Attachment validation and download authorisation as described in §7.
- `TicketPolicy` on every read and write path. Level checks live in the policy or middleware,
  never inline in a controller `if`.
- Rate-limit ticket creation and login (`throttle`).
- The mock web-service endpoint must not be an open relay — token-guard it or bind it to the
  local environment.
- Explicit `$fillable`; never pass `$request->all()` into a model.
- Never render user-supplied HTML. Vue escapes by default — do not reach for `v-html`.
- Truncate response bodies before persisting them. Never log file contents or credentials.

---

## 11. Testing

Minimum bar is one unit test. **Deliver a suite** — it costs an hour and it is 10% of the score.

**Unit (no DB):**
- `TicketStatus::canTransitionTo()` — the full legal/illegal transition matrix.
- `TicketStateMachine` throws `InvalidTicketTransition` on an illegal move.
- The `Pending → Dispatching` guard: false while steps remain, true once the pointer passes
  the last step.
- `LoggingTransportDecorator` records an attempt on both success and failure paths.

**Feature:**
- Happy path: create → L1 approves → L2 approves → outbox message queued → delivered →
  status `Dispatched`.
- **Adding a third approval step via seeder extends the chain with no code change.** This is
  the test that proves the central design claim — do not skip it.
- Rejection at each step: reason required, `rejected_at_step_id` set, status `Rejected`, and
  the user can see which step and which admin.
- A user cannot approve. A Level 2 admin cannot approve a ticket still awaiting Level 1.
- Double approval of the same step is rejected by the unique index.
- A user cannot read another user's ticket or download its attachment (**403**).
- Creation without an attachment, or with an `.exe` renamed to `.pdf`, fails validation.
- Failed delivery → `DispatchFailed`, `next_attempt_at` roughly one hour out, retry queued.
- The same `idempotency_key` never produces two outbox messages.
- Bulk approve is idempotent, transitions only eligible tickets, and reports the skipped count.
- API endpoints return the documented JSON shape (Vue depends on this contract).

Use `Storage::fake()`, `Queue::fake()`, `Notification::fake()`, `Event::fake()`, `Http::fake()`.
Never hit the network or the real filesystem. Seed via factories. SQLite in-memory for speed.

---

## 12. Execution Plan (4 days)

| Day | Deliverable |
|---|---|
| **1** | Scaffold, Docker Compose up, module skeletons, migrations + factories + seeders, `TicketStatus` enum, approval chain, state machine, **unit tests for transitions and the guard green** |
| **2** | Repository, Actions, FormRequests, Policies, auth, approval flows (single + bulk), logging, integration with the existing media service |
| **3** | Dispatching module: outbox tables, transport port + Adapter + Decorator, mock endpoint, queued job with hourly backoff, scheduler command, cross-module events, notifications |
| **4** | Vue list + detail against the API, feature tests, README, Pint + Larastan clean, seeded demo data, final review pass |

**Ship a working vertical slice by end of Day 1.** Do not build every layer horizontally and
integrate on Day 4 — that is how assessments get submitted broken.

---

## 13. Deliverables Checklist

- [ ] Public GitHub repository, meaningful commit history — no remote is configured in this
      local clone; pushing to GitHub is outside what a file edit can complete
- [x] `README.md` (**English**) containing:
    - [x] Setup & run instructions — Docker path *and* bare-metal path
    - [x] Architecture overview + module boundaries and the dependency rule
    - [x] **Why** each design pattern was chosen — this is what the reviewer reads first
    - [x] The three-way separation of lifecycle state, chain position, and audit history
    - [x] How to add a third approval level (one seeder row) — demonstrate the claim
    - [x] The outbox design and the retry strategy, with the trade-off named
    - [x] The media service integration point
    - [x] Default admin credentials (Level 1 and Level 2)
    - [x] Feature list and **explicit design assumptions**
    - [x] State machine diagram (Mermaid renders natively on GitHub)
    - [x] API endpoint reference for the Vue-consumed routes
    - [x] How to trigger and observe a retry locally
    - [x] **Known Limitations**, written verbatim from §14.1–14.2
- [x] Migrations + seeders (2 admins, approval steps, sample users, tickets across every status)
- [x] Sample test data
- [x] At least one unit test covering ticket workflow logic
- [x] `docker-compose.yml` (app, DB, queue worker, scheduler) + `.env.example`
- [x] `make setup` / `composer setup` one-command bootstrap
- [x] GitHub Actions CI running Pint, Larastan, and the test suite

---

## 14. Known Limitations — Required README Section

The README ends with a `## Known Limitations` section. Not `Future Work` — that heading reads
as a wish list and gets skipped. `Known Limitations` says you know where the edges of your own
system are, and reviewers read it.

Every entry follows the same three-part shape: **name the limitation precisely, state why it
costs nothing at the current scope, and show the migration path.** Never write "due to time
constraints" — a deliberate scope decision and an unfinished feature look identical on the
page, and only the wording tells them apart.

### 14.1 Template

> **&lt;Limitation stated as a property of the design, not as an absence&gt;.**
> This means &lt;the concrete capability that is unavailable&gt;. At the current scope this costs
> nothing because &lt;reason&gt;. The migration path is &lt;specific, bounded change&gt;.

### 14.2 Required entry — workflow instance

Copy this into the README essentially as written:

> **A ticket carries its position in the approval chain directly, rather than through a
> separate workflow-instance record.** This means a ticket has exactly one pass through the
> chain: a rejected ticket cannot be revised and resubmitted as a second, independently tracked
> round; a ticket cannot sit in two parallel chains at once; and an in-flight ticket cannot be
> pinned to a flow version, so changing the chain while tickets are in progress would require a
> data decision rather than a configuration change. At the current scope none of these cost
> anything — the chain is linear, single-pass, and changes between deployments rather than
> during them. The migration path is bounded: move `current_step_order` and
> `rejected_at_step_id` out of `tickets` into a `ticket_workflow_instances` table with a
> `flow_version` column, and move the row lock in the approval transaction (§4.3) onto the
> instance row. `approval_steps`, the state machine, and the dispatch module are unaffected.

**The lock detail is not optional.** If the pointer moves to another table and the lock stays
on `tickets`, the double-dispatch race returns — and returns silently, because the code still
appears to lock something. Naming it here is what makes the migration path credible rather than
hand-waved.

### 14.3 Other candidate entries

Add these only if they are actually true of what you shipped:

- Approval steps are linear — no branching, no conditional routing, no parallel approvers.
- The mock endpoint is not a real integration; no contract test guards the payload shape.
- Notifications are queued but not deduplicated across rapid successive decisions.
- No soft deletes on tickets; the audit log is the only record of history.

---

## 15. Definition of Done

1. `php artisan test` is green.
2. `pint --test` and Larastan report no issues.
3. A fresh clone reaches a working app in **one documented command**.
4. No business logic in a controller, model, or Blade template.
5. No status assigned outside the state machine.
6. `Dispatching` contains zero references to tickets.
7. Every new behaviour has a test.
8. The README explains the *why*, not just the *how*.

---

## 16. Operating Protocol

**Before writing code:**
1. Restate the requirement in one sentence. If it is ambiguous, record your assumption in the
   README — documented assumptions score, silent ones don't.
2. Name the module and the layer the change belongs to. If it does not fit cleanly, the design
   is wrong; fix the design, don't force the file.
3. Check whether an existing abstraction — including the media service — already covers it.

**While writing code:**
- Smallest change that fully satisfies the requirement. No speculative generality.
- Tests alongside the code, not bolted on afterwards.
- If you find yourself writing a third conditional on `status` or on an admin level, stop —
  that logic belongs in the state machine or in the approval chain data.

**After writing code:**
- Re-read the diff as a hostile reviewer. Would you approve this PR?
- Run the Definition of Done checklist.
- Update the README in the same commit as the behaviour it describes.

**When blocked or uncertain:**
- Ask **one** sharp question with your recommended default attached.
- Never invent an API, package version, or config key. Verify against the installed version.

**Never:**
- Commit secrets, `.env`, `vendor/`, or `node_modules/`.
- Run destructive commands (`migrate:fresh` on anything non-local, `git push --force`) without
  explicit confirmation.
- Claim something is tested or working when it has not been executed.
- Leave `dd()`, `dump()`, `console.log`, or commented-out code in a commit.

---

## 17. Vue.js Guidance

- **Vue 3, Composition API, `<script setup>`.** Vite over Mix (Mix is legacy; if you choose Mix
  because the brief mentions it, say so in the README).
- Two views: `TicketList.vue` (paginated, filter by status) and `TicketDetail.vue` (metadata,
  attachment link, and the **approval timeline** built from `ticket_logs` — step name, actor,
  decision, reason, timestamp). The timeline is how the user learns which admin rejected the
  ticket and why; it is a requirement, not decoration.
- One thin `services/api.js` wrapper around Axios/fetch — components never build URLs inline.
  Interceptor for CSRF/auth and for surfacing 401/403/422.
- **Always render three states**: loading, empty, error. A spinner that never resolves is the
  single most common way a good backend looks broken in a demo.
- Surface Laravel `422` errors field-by-field, next to the input.
- Keep API shapes stable via `JsonResource`. A shape change is a breaking change.
- Skip Pinia unless shared cross-component state genuinely appears. Composables first.
- Basic a11y: labelled inputs, keyboard-reachable actions, sane focus order.

---

## 18. Additional Capabilities

Add these **only after** the required scope is complete and green:

1. **Structured, correlated logging** — a dedicated `ticketing` channel, a correlation ID per
   dispatch chain, JSON lines. Show you can debug production, not just localhost.
2. **Projection rebuild command** — `ticketing:rebuild-projections` recomputes
   `current_step_order` and `rejected_at_step_id` from the log. This is what makes the
   "reconstructible cache" claim in §3.2 true rather than aspirational.
3. **Health endpoint** — `/health` reporting DB, queue, and storage status.
4. **`.env.example` that actually works** — a reviewer with four days of submissions will not
   debug your config. First run must succeed.
5. **Seeded demo narrative** — tickets in *every* status, including `DispatchFailed` with prior
   attempt rows, so the retry mechanism is visible without waiting an hour.
6. **Artisan convenience command** — `outbox:deliver-now {message}` to force an immediate
   attempt. Removes all friction from evaluating the hardest-to-observe feature.
7. **API documentation** — an OpenAPI spec or a clean README table of the internal endpoints.
8. **Graceful degradation** — if the mock service is unreachable entirely (not just 500), log a
   distinct failure class and still schedule a retry.
9. **A short `ARCHITECTURE.md`** — one page: module boundaries, the dependency rule, and the
   three decisions you would revisit at 10× scale. Reviewers remember candidates who can
   articulate trade-offs.
10. **Self-review pass** — clone into a clean directory, follow your own README verbatim, time
    it. If setup takes more than five minutes, the README is the bug.

---

## 19. Quick Reference

```bash
# Bootstrap
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run dev

# Runtime (three terminals, or Docker Compose)
php artisan serve
php artisan queue:work --tries=1
php artisan schedule:work

# Quality gate — must pass before every commit
./vendor/bin/pint
./vendor/bin/phpstan analyse
php artisan test
```

**Default seeded accounts** — document the real values in the README:

| Role | Email | Password |
|---|---|---|
| Level 1 Manager | `level1@example.test` | `password` |
| Level 2 Manager | `level2@example.test` | `password` |
| Demo user | `user@example.test` | `password` |

---

## 20.Eloquent models

Use `$guarded` for mass assignment, never `$fillable`. Guard `id`,
`created_at`, `updated_at`, `deleted_at` (if soft-deleting), and any column
that must not be mass assigned. Never leave `$guarded` empty.


*Deadline: 4 days from receipt. Architecture and code quality are 50% of the score — when time
runs short, cut scope, never cut structure.*
