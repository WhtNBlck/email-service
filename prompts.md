# Prompts — Email Service

Reusable prompts for later implementation phases. Each assumes the setup foundation in this repo.

## 1. Implement the real provider adapter (only after owner supplies documentation)
```
Using the provider documentation supplied by the owner (attach it), implement an adapter for
App\Services\Email\Contracts\EmailProviderInterface in app/Services/Email/Providers/<Provider>Provider.php.
- Map ProviderMessage fields to the provider's request schema exactly as documented.
- Never invent endpoints, headers or response fields; ask me if any detail is missing.
- send() returns ProviderResult::accepted(providerMessageId) on provider acceptance only.
  Acceptance is status "submitted", never "delivered".
- Implement supportsCallbacks(), verifyCallback() with the documented signature scheme, and
  parseCallback() mapping documented event names to ProviderEvent::TYPE_DELIVERED/BOUNCED/FAILED.
- Register the driver in config/email.php and set EMAIL_PROVIDER in .env.example (no secrets).
- Add tests using Http::fake() for the documented request/response.
```

## 2. Email submission endpoint + queue job
```
Implement POST /api/v1/emails (middleware: application, ability:email:send).
- Validate: recipient, subject/template, payload; require Idempotency-Key header.
- Create an EmailDelivery with status pending; enforce unique (application_id, idempotency_key);
  if a record already exists for the key return it with 200 (instead of 202).
- Dispatch SendEmailJob onto queue config('email.queue.name') ('emails').
- SendEmailJob: pending -> processing -> provider send -> submitted (or failed after attempts exhausted).
- Respect EMAIL_RETRY_MAX_ATTEMPTS and EMAIL_RETRY_BACKOFF. Never set delivered/bounced here.
- Add feature tests for the endpoint and the job.
```

## 3. Template endpoints
```
Implement GET/POST /api/v1/templates and GET /api/v1/templates/{template}
with abilities templates:read / templates:write. All queries go through EmailTemplate
(global scope enforces application isolation). Return 404 for another app's template.
```

## 4. Delivery retrieval and status endpoints
```
Implement GET /api/v1/deliveries/{delivery} and GET /api/v1/deliveries/{delivery}/status
with ability deliveries:read. Include the event log on the full record.
Return 404 for another application's delivery record.
```

## 5. Provider callback endpoint
```
Once the provider adapter reports supportsCallbacks() === true, add
POST /api/v1/provider/callbacks/{provider} (no application auth; verified via adapter signature check).
On verified ProviderEvent, locate delivery by provider_message_id (scoped safely without application
context) and transition status only via EmailStatus::canTransitionTo; append an EmailDeliveryEvent.
```

## 6. Pre-implementation review prompt
```
Read architecture.md, api.md, features.md, rules.md and provider-integration.md. Confirm the provider
documentation is complete for adapter implementation. List any missing provider details before coding.
```

## 7. Admin status dashboard (Blade + Vite, fixed env credentials)
```
Add a read-only admin status dashboard inside this Laravel app (no separate frontend repo).

Auth (fixed credentials):
- Add config/dashboard.php reading DASHBOARD_ADMIN_EMAIL and DASHBOARD_ADMIN_PASSWORD_HASH from env;
  add placeholders to .env.example. If either is unset, deny login.
- Admin\AuthController: GET /admin/login, POST /admin/login, POST /admin/logout. Use the web session,
  Hash::check, session regenerate on login, invalidate on logout, CSRF, and throttle login attempts
  (e.g. 5/min). No registration or password reset.
- Add EnsureDashboardAdmin middleware (session check), alias it in bootstrap/app.php.
- Do NOT use consuming-application credentials (X-App-Id/X-App-Secret) for the dashboard and never
  expose secret_hash or SMTP credentials in any response or view.

Routes (routes/web.php, web middleware):
- /admin                 DashboardController@index — health (GET /api/v1/health data: DB, provider,
                         api_version, time) + stats: delivery counts by status, application/template
                         counts, jobs queue backlog, failed_jobs count, stale processing deliveries
                         (config email.processing.timeout_seconds), oldest pending age.
- /admin/deliveries      DeliveryController@index — paginated, filter by status and application.
- /admin/deliveries/{id} DeliveryController@show — metadata, timestamps, error code/message,
                         provider message id, event timeline (email_delivery_events).
- /admin/applications    ApplicationController@index — name, slug, key_id, abilities, is_active,
                         last_used_at (never secret_hash).
- /admin/templates       TemplateController@index and show — read-only.
- /admin/status          session-protected JSON for auto-refresh polling.
- Redirect /admin or / to the dashboard/login as appropriate; keep /api/v1/health public and unchanged.

Implementation notes:
- Dashboard reads across applications, so queries MUST use withoutGlobalScope('application');
  do not touch ApplicationContext. Never expose payload HTML bodies in list views.
- Health/readiness is DB/config based only; do not actively probe SMTP (could hang).
- UI: Blade layout + Tailwind v4 (already wired via Vite), views in resources/views/admin/,
  small resources/js/admin.js with periodic polling. Run npm run build.
- Must follow rules.md: no real secrets in source, explicit PHP types, small files, SQLite + MariaDB
  compatible, update docs when contracts change.

Tests (PHPUnit, RefreshDatabase):
- Guest redirected from /admin to login; invalid credentials rejected; valid login/logout works;
  login throttled.
- Each dashboard page renders and shows cross-application data.
- secret_hash, admin password/hash, and SMTP password never appear in responses.
- Existing /api/v1/health tests still pass.
- Add README.md section (dashboard route + env vars) and list files changed.

Verify: php artisan test && npm run build.
```
