# Tasks — Email Service

## Phase 1 — Inspection (done)
- [x] Inspect repository, dependencies, PHP/Laravel versions
- [x] Check DB configuration and connectivity (MariaDB 10.4.32, root, database `email_service` created)
- [x] Identify broken state (empty `.env`, interrupted Composer install, empty stubs)

## Phase 2 — Planning (done, approved)
- [x] Present architecture, directory structure, DB foundation, auth, isolation, adapter, queue, API docs plan
- [x] Approval received (DB `email_service`, `X-App-Id` / `X-App-Secret` headers)

## Phase 3 — Setup (done)
- [x] Repair Composer install (vendor/autoload.php)
- [x] `.env.example` (placeholders only) + local `.env` + `APP_KEY`
- [x] Database `email_service` created and migrated
- [x] `config/email.php` (provider driver, queue, retry, idempotency, processing settings)
- [x] Versioned API routing `/api/v1/` registered in `bootstrap/app.php`
- [x] Application authentication (`applications` table, middleware, abilities, provisioning command)
- [x] Application isolation (`BelongsToApplication` global scope + `ApplicationContext`)
- [x] Database foundation (`applications`, `email_templates`, `email_deliveries`, `email_delivery_events`)
- [x] Provider adapter interface, DTOs, `NullProvider`, `ProviderManager`
- [x] Queue configuration foundation (database queue, queue name `emails`)
- [x] Health + application self-check endpoints; feature and unit tests
- [x] Documentation set (`architecture.md`, `api.md`, `features.md`, `rules.md`, `tasks.md`, `prompts.md`,
      `debugs.md`, `provider-integration.md`, `debugging/backend.log`)

## Phase 4 — Verification (done)
- [x] `php artisan --version` → Laravel 12.77.0
- [x] `php artisan migrate` on MariaDB `email_service` — 7 tables
- [x] `php artisan route:list --path=api` → `/api/v1/health`, `/api/v1/application`
- [x] `php artisan test` → 19 passed (45 assertions)
- [x] Live HTTP: `GET /api/v1/health` 200; `GET /api/v1/application` 401 without creds, 200 with provisioned creds
- [x] Incomplete dependencies documented (see `provider-integration.md`, `debugs.md`)

## Local consumer (done)
- [x] Planner App client provisioned (`email:application:create "Planner App" --abilities=email:send`)
- [x] `X-App-Id` and `X-App-Secret` stored only in Daily Planner `backend/.env` (not in this repo, not in git)
- [x] Local ports: Planner API `http://localhost:8000`, Email Service `http://127.0.0.1:8001`

## Delivery pipeline (done)
- [x] `SmtpProvider` (Symfony Mailer `EsmtpTransport`; `smtp_not_configured`/transport errors → rejected `ProviderResult`)
- [x] `config/email.php` `smtp` driver + `EMAIL_SMTP_*` / `EMAIL_FROM_*` settings; `.env` / `.env.example` (`EMAIL_PROVIDER=smtp`, `APP_URL=http://127.0.0.1:8001`)
- [x] `POST /api/v1/emails` (ability `email:send`): `SendEmailRequest`, template resolution + `{{var}}` interpolation, `EmailDelivery` `pending` + `queued` event, `Idempotency-Key` header with unique-index race fallback, `202 {id, status}`
- [x] `SendEmailJob` on queue `emails`: tenant `ApplicationContext` set/cleared, stale-`processing` recovery, `pending → processing → submitted/failed` transitions, config-driven `$tries`/`$backoff`, `retryOrFail`, `failed()` hook, explicit `application_id` on events
- [x] Daily Planner wired as consumer (`EMAIL_SERVICE_URL` / `EMAIL_SERVICE_APP_ID` / `EMAIL_SERVICE_APP_SECRET` + `EmailServiceClient` / `NotificationDispatcher`)
- [x] `phpunit.xml` pins `EMAIL_PROVIDER=null` so `ProviderManagerTest` keeps its default-null expectation
- [x] Documentation updated (`README.md`, `architecture.md`, `api.md`, `features.md`, `provider-integration.md`, `rules.md`)

## Next phase (requires owner input first)
- [ ] Hosted-provider API adapter: collect provider documentation → implement real `EmailProviderInterface` adapter
- [ ] Implement template endpoints
- [ ] Implement delivery retrieval / status endpoints
- [ ] Implement provider callback endpoint + signature verification when supported
- [ ] Implement rate limiting
- [ ] Feature tests for `POST /api/v1/emails` and `SendEmailJob` (not written yet; suite currently 19 passed / 45 assertions from setup)
