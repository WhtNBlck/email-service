# Features — Status & Reliability Design

Delivery pipeline documentation. The API intake (`POST /api/v1/emails`), `SendEmailJob` on the `emails`
queue, and the SMTP provider adapter are implemented; template/delivery CRUD, provider callbacks and
rate limiting are not.

## 1. Delivery statuses (`App\Support\Email\EmailStatus`)

| Status | Meaning | Set by |
|---|---|---|
| `pending` | Accepted by the API, queued; nothing sent yet. | API intake (`EmailController::store`). |
| `processing` | A worker has claimed the record and is preparing it for the provider. | `SendEmailJob`. |
| `submitted` | The provider ACCEPTED the request. **Not proof of delivery.** | Provider adapter `send()` result (`ProviderResult::accepted`). |
| `delivered` | Verified by provider feedback (callback/status query). | Provider callback/status adapter only. |
| `bounced` | Verified by provider feedback. | Provider callback/status adapter only. |
| `failed` | Could not be submitted or retries exhausted. | `SendEmailJob` error handling / `failed()` hook. |

### Transition rules (implemented in `EmailStatus::canTransitionTo`)
```
pending    → processing, failed
processing → pending (stale reset), submitted, failed
submitted  → delivered, bounced, failed
delivered, bounced, failed → (terminal — no transitions)
```

Never allowed: `pending → delivered`, `pending → bounced`, `processing → delivered` — a successful API submission
must never be recorded as delivery.

## 2. Idempotency & duplicate prevention (implemented)

- `email_deliveries` carries `idempotency_key` with a unique index on `(application_id, idempotency_key)`
  — the database is the final duplicate guard.
- The consuming app sends an `Idempotency-Key` header (a UUID is derived when absent). Re-submitting the
  same key returns the existing delivery record instead of creating a new one; a concurrent replay that
  hits the unique index (`23000`) also resolves to the winner.
- Config placeholder: `config('email.idempotency.window_hours')`.

## 3. Retry limits (implemented in `SendEmailJob`)

- `attempts` counter on `email_deliveries` (incremented when the job claims a `pending` record).
- `EMAIL_RETRY_MAX_ATTEMPTS` (default 3) and `EMAIL_RETRY_BACKOFF` (default `60,300,900` seconds) in `config/email.php`
  map to `SendEmailJob::$tries` / `$backoff`.
- `ProviderNotConfiguredException` (unknown/`null` driver) fails immediately without retry (`provider_not_configured`).
- Other provider exceptions and rejected results go through `retryOrFail`: a `retrying` event is recorded, the
  status returns to `pending`, and the job throws so the queue retries with backoff. Once `attempts >= tries`
  the record moves to `failed` with `last_error_code` / `last_error_message`. The `failed()` hook marks the
  record `failed` (`job_failed`) if the queue exhausts the job unexpectedly.

## 4. Error logging & delivery logs

- `email_delivery_events` is the append-only delivery log: status changes, provider feedback, errors
  (`event_type`, `provider_event_id`, `payload`, `occurred_at`).
- Laravel application logging stays in `storage/logs/laravel.log` (`LOG_CHANNEL=stack`, `LOG_STACK=single`).
- Debugging notes live in `debugging/backend.log` and `debugs.md`.

## 5. Queue processing (implemented)

- `QUEUE_CONNECTION=database`; tables `jobs`, `failed_jobs`, `job_batches` already migrated.
- Dedicated queue name `EMAIL_QUEUE` (default `emails`); connection configured in `config/email.php`.
- Worker command: `php artisan queue:work --queue=emails --tries=3`.
- Stale processing safety: `SendEmailJob::recoverStaleProcessing` resets a record stuck in `processing`
  longer than `EMAIL_PROCESSING_TIMEOUT_SECONDS` (default 300) back to `pending`
  (`processing → pending` transition is explicitly allowed).
- The job sets the tenant `ApplicationContext` before touching models (the `BelongsToApplication`
  global scope throws without it) and always writes `application_id` explicitly on events.

## 6. What is intentionally NOT implemented

- Template / delivery CRUD endpoints.
- Provider HTTP client beyond the SMTP adapter (no hosted-provider API adapter; no callbacks —
  `SmtpProvider::supportsCallbacks()` is `false`).
- Callback webhook endpoint and signature verification.
- Rate limiting (placeholder only in `api.md`).
