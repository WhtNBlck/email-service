# Email Service

Standalone, application-agnostic email delivery service. Any consuming application (e.g. the Planner App) talks to it
over an authenticated, versioned REST API (`/api/v1/`). The Email Service owns delivery processing, provider
integration, templates, delivery records, statuses, retries, logs, application auth and per-application config.

> **This repository is the setup foundation.** The external provider is **not configured** (owner has not supplied
> documentation yet) and the actual delivery endpoints/jobs are intentionally not implemented.
> See `provider-integration.md` for what is still needed.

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
| `debugging/backend.log` | Append-only debugging log |

## Directory highlights

```
app/Http/Controllers/Api/V1/    HealthController, ApplicationController
app/Http/Middleware/            AuthenticateApplication, RequireAbility
app/Models/                     Application, EmailTemplate, EmailDelivery, EmailDeliveryEvent
app/Models/Concerns/            BelongsToApplication (tenant isolation scope)
app/Services/Email/Contracts/   EmailProviderInterface + DTOs (ProviderMessage/Result/Event)
app/Services/Email/Providers/   NullProvider (default), ProviderManager
app/Services/Applications/      ApplicationProvisioner, ProvisionedApplication
app/Support/                    ApplicationContext; Support/Email/EmailStatus
app/Console/Commands/           CreateApplicationCommand (email:application:create)
config/email.php                provider driver, queue, retry/idempotency/processing settings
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
6. **Run the server**:
   ```
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Queue worker (once jobs exist): `php artisan queue:work --queue=emails`.

## API quick check

```
curl http://127.0.0.1:8000/api/v1/health
# 200 {"service":"Email Service","status":"ok","api_version":"v1","database":"ok","provider":"null",...}

curl -i http://127.0.0.1:8000/api/v1/application
# 401 {"error":{"code":"missing_credentials",...}}

curl -H "X-App-Id: <key_id>" -H "X-App-Secret: <secret>" http://127.0.0.1:8000/api/v1/application
# 200 {"application":{...}}
```

## Testing

```
php artisan test
```

- Tests use SQLite in-memory (`phpunit.xml`). Migrations are SQLite- and MariaDB-compatible.
- Suites: `HealthTest`, `ApplicationAuthTest`, `ApplicationIsolationTest`, `EmailStatusTest`, `ProviderManagerTest`.
- Expected: 19 passed (45 assertions).

## Environment variables (see `.env.example`)

| Variable | Purpose |
|---|---|
| `EMAIL_PROVIDER` | Provider driver name (`null` until owner supplies provider docs) |
| `EMAIL_QUEUE` | Queue name for delivery jobs (default `emails`) |
| `EMAIL_RETRY_MAX_ATTEMPTS`, `EMAIL_RETRY_BACKOFF` | Retry limits (design values; enforced later) |
| `EMAIL_IDEMPOTENCY_WINDOW_HOURS` | Duplicate-prevention window |
| `EMAIL_PROCESSING_TIMEOUT_SECONDS` | Stale `processing` reset threshold |
| `EMAIL_PROVIDER_BASE_URL/API_KEY/WEBHOOK_SECRET` | Placeholders — leave empty until provider docs arrive |

## Known incomplete dependencies

- **External email provider**: not chosen/configured — see `provider-integration.md` for the list of required inputs.
- **Delivery endpoints and queue job**: intentionally not implemented in setup.
- **Git**: this folder is not a git repository yet (`git init` before committing).
- **IDE language server**: after the vendor repair, reload VS Code if intelephense shows stale errors (`debugs.md`).
