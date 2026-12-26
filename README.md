# Email Service

Standalone, application-agnostic email delivery service. Any consuming application (e.g. the Planner App) talks to it
over an authenticated, versioned REST API (`/api/v1/`). The Email Service owns delivery processing, provider
integration, templates, delivery records, statuses, retries, logs, application auth and per-application config.

> **Delivery pipeline implemented.** `POST /api/v1/emails` accepts mail, `SendEmailJob` processes the
> `emails` queue, and the SMTP adapter (`SmtpProvider`, `EMAIL_PROVIDER=smtp`) hands messages to a real
> SMTP server (Mailpit locally by default). The `null` driver remains for tests and refuses to send.
> Hosted-provider API adapters, callbacks and template/delivery CRUD are still pending — see
> `provider-integration.md`.

## Stack

- PHP 8.2, Laravel 12 (v12.77.0 locked), MariaDB/MySQL (`email_service` database), database queue driver, PHPUnit 11.

## Documentation map

| File | What it covers |
|---|---|
| `assessment.md` | Phase 1 repository/runtime assessment |
| `architecture.md` | Responsibilities, workflow, layers, isolation, provider adapter, queue |
| `api.md` | Auth headers, error format, implemented + planned `/api/v1/` endpoints |
| `features.md` | Statuses, transitions, idempotency, retry limits, logging, queue processing design |
| `rules.md` | Hard rules (no guessed provider, delivery truthfulness, isolation, security) |
| `tasks.md` | Setup checklist + next-phase tasks |
| `prompts.md` | Reusable prompts for the next implementation phases |
| `debugs.md` | Environment/setup issues and how they were resolved |
| `provider-integration.md` | Adapter contract + missing owner inputs |
| `daily-planner-integration.md` | Daily Planner app integration, per-app sender support, live deployment and verification |
| `debugging/backend.log` | Append-only debugging log |

## Directory highlights

```
app/Http/Controllers/Api/V1/    HealthController, ApplicationController, EmailController (POST /emails)
app/Http/Middleware/            AuthenticateApplication, RequireAbility
app/Http/Requests/              SendEmailRequest
app/Jobs/                       SendEmailJob (emails queue: pending → processing → submitted/failed)
app/Models/                     Application, EmailTemplate, EmailDelivery, EmailDeliveryEvent
app/Models/Concerns/            BelongsToApplication (tenant isolation scope)
app/Services/Email/Contracts/   EmailProviderInterface + DTOs (ProviderMessage/Result/Event)
app/Services/Email/Providers/   NullProvider (refuses to send), SmtpProvider (SMTP via Symfony Mailer), ProviderManager
app/Services/Applications/      ApplicationProvisioner, ProvisionedApplication
app/Support/                    ApplicationContext; Support/Email/EmailStatus
app/Console/Commands/           CreateApplicationCommand (email:application:create)
config/email.php                provider driver, SMTP config, queue, retry/idempotency/processing settings
routes/api.php                  /api/v1 routes
```

## Setup

1. **Install dependencies** (Laravel 12, vendor is git-ignored):
   ```
   composer install --no-interaction --prefer-dist
   ```
2. **Environment**:
   ```
   copy .env.example .env
   php artisan key:generate
   ```
   Set `DB_*` to your MySQL/MariaDB credentials. `.env.example` contains placeholders only — never commit real secrets.
3. **Create the database** (once):
   ```sql
   CREATE DATABASE email_service CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. **Run migrations**:
   ```
   php artisan migrate
   ```
   Creates the stock tables plus `applications`, `email_templates`, `email_deliveries`, `email_delivery_events`.
5. **Provision a consuming application** (prints `X-App-Id` and `X-App-Secret` **once**):
   ```
   php artisan email:application:create "Planner App" --abilities=email:send
   ```
   Optional per-application sender overrides:
   ```
   php artisan email:application:create "Daily Planner" --abilities=email:send --from-email=whtnblck.dev@gmail.com --from-name="Daily Planner"
   ```
   `--from-email` must be a sender the active provider accepts (for Gmail SMTP it must match the authenticated Gmail account or a verified alias); `--from-name` sets the display name per application. Applications without overrides use the global sender config.
   The Daily Planner backend stores those two values locally in `backend/.env` as `EMAIL_SERVICE_APP_ID` and `EMAIL_SERVICE_APP_SECRET` (never committed). Re-run this command only to issue a new secret; the old secret cannot be recovered.
6. **Run the server** on port **8001**. The Planner API already uses port 8000.
   ```
   php artisan serve --host=127.0.0.1 --port=8001
   ```
   Set `APP_URL=http://127.0.0.1:8001`, `EMAIL_PROVIDER=smtp`, and the `EMAIL_SMTP_*` / `EMAIL_FROM_*` values in `.env`. Start the queue worker: `php artisan queue:work --queue=emails --tries=3`. Local mail capture needs an SMTP listener such as Mailpit on `127.0.0.1:1025`.

## API quick check

```
curl http://127.0.0.1:8001/api/v1/health
# 200 {"service":"Email Service","status":"ok","api_version":"v1","database":"ok","provider":"smtp",...}

curl -i http://127.0.0.1:8001/api/v1/application
# 401 {"error":{"code":"missing_credentials",...}}

curl -H "X-App-Id: <key_id>" -H "X-App-Secret: <secret>" http://127.0.0.1:8001/api/v1/application
# 200 {"application":{...}}
```

## Admin status dashboard

Read-only Blade UI on this app (not the Planner frontend). It uses its own session login. It does not accept `X-App-Id` / `X-App-Secret`.

1. Hash a password locally (`php artisan tinker`, then `Hash::make('your-password')`).
2. Set `DASHBOARD_ADMIN_EMAIL` and `DASHBOARD_ADMIN_PASSWORD_HASH` in `.env`. Leave either blank and login is refused.
3. Open `http://127.0.0.1:8001/admin` (login at `/admin/login`).

Pages: status (`/admin`, JSON poll at `/admin/status`), deliveries, applications (no `secret_hash`), templates (bodies omitted). The status page has **Send test email**, which uses the same provider path as `php artisan email:test` (recipient defaults to `EMAIL_TEST_RECIPIENT`). Assets: `npm run build`.

## Testing

```
php artisan test
```

- Tests use SQLite in-memory (`phpunit.xml`). Migrations are SQLite- and MariaDB-compatible.
- Suites: `HealthTest`, `ApplicationAuthTest`, `ApplicationIsolationTest`, `EmailStatusTest`, `ProviderManagerTest`, `Admin\DashboardTest`.

## Environment variables (see `.env.example`)

| Variable | Purpose |
|---|---|
| `EMAIL_PROVIDER` | Provider driver name (`smtp` in `.env`, `null` in tests — `NullProvider` refuses to send) |
| `EMAIL_SMTP_HOST/PORT/ENCRYPTION/USERNAME/PASSWORD/TIMEOUT` | SMTP server connection used by `SmtpProvider` |
| `EMAIL_FROM_ADDRESS` / `EMAIL_FROM_NAME` | Default sender when a delivery has no override |
| `EMAIL_QUEUE` | Queue name for delivery jobs (default `emails`) |
| `EMAIL_RETRY_MAX_ATTEMPTS`, `EMAIL_RETRY_BACKOFF` | Job retry limits and backoff seconds |
| `EMAIL_IDEMPOTENCY_WINDOW_HOURS` | Duplicate-prevention window |
| `EMAIL_PROCESSING_TIMEOUT_SECONDS` | Stale `processing` reset threshold |
| `EMAIL_PROVIDER_BASE_URL/API_KEY/WEBHOOK_SECRET` | Placeholders — leave empty until hosted-provider docs arrive |

## Known incomplete dependencies

- **Hosted-provider API adapters**: no API-based provider selected — SMTP is implemented; see `provider-integration.md` for the inputs needed to add a hosted provider (webhooks, status APIs).
- **Template / delivery CRUD endpoints and rate limiting**: planned routes, not implemented.
- **Git**: this folder is not a git repository yet (`git init` before committing).
- **IDE language server**: after the vendor repair, reload VS Code if intelephense shows stale errors (`debugs.md`).
