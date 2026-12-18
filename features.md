# Features — Status & Reliability Design

Design documentation for the pieces the setup foundation prepares but does not yet implement.
No delivery pipeline or queue job exists yet.

## 1. Delivery statuses (`App\Support\Email\EmailStatus`)

| Status | Meaning | Set by |
|---|---|---|
| `pending` | Accepted by the API, queued; nothing sent yet. | API intake (planned). |
| `processing` | A worker has claimed the record and is preparing it for the provider. | Queue worker (planned). |
| `submitted` | The provider ACCEPTED the request. **Not proof of delivery.** | Provider adapter `send()` result (`ProviderResult::accepted`). |
| `delivered` | Verified by provider feedback (callback/status query). | Provider callback/status adapter only. |
| `bounced` | Verified by provider feedback. | Provider callback/status adapter only. |
| `failed` | Could not be submitted or retries exhausted. | Worker / adapter error handling. |

### Transition rules (implemented in `EmailStatus::canTransitionTo`)
```
pending    → processing, failed
processing → pending (stale reset), submitted, failed
submitted  → delivered, bounced, failed
delivered, bounced, failed → (terminal — no transitions)
```

Never allowed: `pending → delivered`, `pending → bounced`, `processing → delivered` — a successful API submission
must never be recorded as delivery.

## 2. Idempotency & duplicate prevention (planned)

- `email_deliveries` carries `idempotency_key` with a unique index on `(application_id, idempotency_key)`
  — the database is the final duplicate guard.
- The consuming app sends an `Idempotency-Key` header (or the service derives one). Re-submitting the same key within
  `EMAIL_IDEMPOTENCY_WINDOW_HOURS` (default 24) returns the existing delivery record instead of creating a new one.
- Config placeholder: `config('email.idempotency.window_hours')`.

## 3. Retry limits (planned)

- `attempts` counter on `email_deliveries`.
- `EMAIL_RETRY_MAX_ATTEMPTS` (default 3) and `EMAIL_RETRY_BACKOFF` (default `60,300,900` seconds) in `config/email.php`.
- When attempts are exhausted the record moves to `failed` and the error is recorded in `last_error_code` / `last_error_message`.

## 4. Error logging & delivery logs

- `email_delivery_events` is the append-only delivery log: status changes, provider feedback, errors
  (`event_type`, `provider_event_id`, `payload`, `occurred_at`).
- Laravel application logging stays in `storage/logs/laravel.log` (`LOG_CHANNEL=stack`, `LOG_STACK=single`).
- Debugging notes live in `debugging/backend.log` and `debugs.md`.

## 5. Queue processing (foundation prepared)

- `QUEUE_CONNECTION=database`; tables `jobs`, `failed_jobs`, `job_batches` already migrated.
- Dedicated queue name `EMAIL_QUEUE` (default `emails`); connection configured in `config/email.php`.
- Planned worker command: `php artisan queue:work --queue=emails --tries=3`.
- Stale processing safety: if a record stays in `processing` longer than `EMAIL_PROCESSING_TIMEOUT_SECONDS` (default 300),
  a recovery step may reset it to `pending` (`processing → pending` transition is explicitly allowed).

## 6. What is intentionally NOT implemented in setup

- Email submission endpoint and queue job (`SendEmailJob`).
- Template / delivery CRUD endpoints.
- Provider HTTP client (no provider selected).
- Callback webhook endpoint and signature verification.
- Rate limiting (placeholder only in `api.md`).
