# Architecture — Email Service

Standalone, application-agnostic email delivery service. Independent of the Planner App (or any other consumer) and reusable by any backend that needs to send email through an authenticated, versioned API.

## 1. Responsibility split

| Owner | Owns |
|---|---|
| **Consuming application** | Business decisions: *when* an email should be sent, *why* (reason / business context), the intended recipient. |
| **Email Service (this repo)** | Delivery processing, provider integration, templates, delivery records, processing statuses, retry handling, delivery logs, application authentication, application-specific configuration. |

A consuming application never implements provider delivery logic — it only calls the API.

Locally the first consumer is the Daily Planner. Its API stays on `http://localhost:8000`. This service runs on `http://127.0.0.1:8001`. The Planner backend keeps `EMAIL_SERVICE_APP_ID` and `EMAIL_SERVICE_APP_SECRET` (the `X-App-Id` / `X-App-Secret` values) in `backend/.env` only and posts to `POST /api/v1/emails`.

## 2. General workflow

```
Consuming App backend
   │  HTTPS  (X-App-Id + X-App-Secret)
   ▼
Email Service API  /api/v1/...
   │  AuthenticateApplication middleware   (credentials → ApplicationContext)
   │  RequireAbility middleware            (permission check)
   │  Validation + idempotency             (EmailController → email_deliveries pending)
   │  Queue                                (SendEmailJob on queue `emails`)
   │  Provider adapter (EmailProviderInterface)
   ▼
SMTP server (SmtpProvider; Mailpit locally) or NullProvider (refuses to send)
   │  delivery result
   ▼
Email Service records     (email_deliveries, email_delivery_events)
```

## 3. Layers in this repository

| Layer | Path | Purpose |
|---|---|---|
| HTTP controllers | `app/Http/Controllers/Api/V1/` | Thin JSON endpoints (`HealthController`, `ApplicationController`, `EmailController`). |
| Form requests | `app/Http/Requests/` | `SendEmailRequest` (inline content or template, variables, metadata). |
| Queue jobs | `app/Jobs/` | `SendEmailJob` — claims `pending`, calls the provider, records events/retries. |
| Auth middleware | `app/Http/Middleware/` | `AuthenticateApplication` (credentials), `RequireAbility` (`ability:...`). |
| Request context | `app/Support/ApplicationContext.php` | Holds the authenticated `Application` for the current request. |
| Domain models | `app/Models/` | `Application`, `EmailTemplate`, `EmailDelivery`, `EmailDeliveryEvent`. |
| Tenant isolation | `app/Models/Concerns/BelongsToApplication.php` | Global scope + auto-assigned `application_id`. |
| Status vocabulary | `app/Support/Email/EmailStatus.php` | Enum + transition rules. |
| Provider adapter | `app/Services/Email/Contracts/`, `.../Providers/` | `EmailProviderInterface`, DTOs, `NullProvider`, `SmtpProvider`, `ProviderManager`. |
| Application credentials | `app/Services/Applications/` | `ApplicationProvisioner` + `ProvisionedApplication` DTO. |
| Provisioning CLI | `app/Console/Commands/CreateApplicationCommand.php` | `php artisan email:application:create`. |
| Config | `config/email.php` | Provider driver, queue name, retry/idempotency/processing settings, credential placeholders. |
| Routing | `routes/api.php`, `bootstrap/app.php` | `/api/v1/` prefix, middleware aliases. |
| Migrations | `database/migrations/2026_12_18_*` | DB foundation. |

## 4. Application isolation

- Every tenant-owned table has `application_id` (FK → `applications.id`).
- `BelongsToApplication` adds a global Eloquent scope restricting every query to the application in `ApplicationContext`; creating models auto-assigns the context application.
- If no application is in context, tenant queries throw a `RuntimeException` rather than leak data.
- `AuthenticateApplication` clears context at request start and in a `finally` block, so context never leaks between requests.
- One application can never read another's records, even by primary key, because the scope applies to every query path.

## 5. Authentication

- Consuming apps have `key_id` (public) and `secret_hash` (sha256 of a 96-hex-char random secret).
- Secrets are printed once when provisioned and never stored in plain text.
- Requests carry `X-App-Id` + `X-App-Secret`; `hash_equals` comparison; inactive apps rejected with 403.
- Abilities (e.g. `email:send`, `templates:read`, `templates:write`, `deliveries:read`) guard routes via the `ability` middleware.
- No shared user database: consuming apps are separate systems; this service only knows their credentials and permissions.

## 6. Provider adapter (SMTP implemented; hosted providers pending)

`EmailProviderInterface`:
- `name(): string`
- `send(ProviderMessage): ProviderResult` — success means provider *accepted* the request, not delivery.
- `supportsCallbacks(): bool`
- `verifyCallback(array $headers, string $rawBody): bool`
- `parseCallback(array $headers, string $rawBody): ?ProviderEvent`

`ProviderManager` resolves the configured driver from `config/email.php` (`EMAIL_PROVIDER`). Two drivers ship:

- `smtp` (`SmtpProvider`) — real delivery through an SMTP server via Symfony Mailer/EsmtpTransport. Configured with `EMAIL_SMTP_*` and `EMAIL_FROM_*`; `smtp_not_configured` / transport errors return a rejected `ProviderResult`. `supportsCallbacks()` is `false`.
- `null` (`NullProvider`, used in tests) — refuses to send (`ProviderNotConfiguredException`), so a missing configuration fails loudly instead of faking success.

Hosted-provider API adapters (webhooks, status APIs) are still pending owner documentation — see `provider-integration.md`.

## 7. Queue processing

- `QUEUE_CONNECTION=database` (Laravel `jobs`, `failed_jobs`, `job_batches` tables already migrated).
- `config/email.php` defines queue connection/name (`EMAIL_QUEUE`, default `emails`) and retry settings.
- `SendEmailJob` runs on the `emails` queue with `$tries`/`$backoff` from config, `afterCommit`, stale-`processing` recovery, explicit tenant `ApplicationContext` (the `BelongsToApplication` scope throws in workers), and a `failed()` hook that marks the delivery `failed`.
- Worker command: `php artisan queue:work --queue=emails --tries=3`.

## 8. API organisation

- Versioned prefix `/api/v1/` (`routes/api.php`, `Route::prefix('v1')`).
- Implemented now: `GET /api/v1/health` (public), `GET /api/v1/application` (authenticated self-check), `POST /api/v1/emails` (ability `email:send`, idempotent, `202` + queued job).
- Planned (documented in `api.md`, intentionally not implemented): template management, delivery retrieval, delivery status, provider callbacks.

## 9. Status lifecycle (see `features.md` for details)

```
pending → processing → submitted → delivered | bounced
   ↓          ↓            ↓
 failed     failed       failed
```
Only `submitted` is reachable by a successful provider API submission. `delivered` / `bounced` require verified provider feedback.
