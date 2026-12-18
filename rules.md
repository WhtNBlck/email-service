# Rules — Email Service

## Provider rules (hard)
- Do NOT guess the external provider.
- Do NOT invent API endpoints, authentication headers, request/response schemas, or webhook behavior.
- Provider details come ONLY from the owner's documentation (see `provider-integration.md`).
- Do NOT store real credentials in source code. Real values go in local `.env` only (git-ignored); `.env.example` keeps placeholders.
- Until a real adapter is implemented, `EMAIL_PROVIDER=null` and `NullProvider` refuses to send.

## Delivery truthfulness
- A successful submission to the provider API sets status `submitted` — never `delivered`.
- `delivered` and `bounced` may only be set from verified provider feedback (callback/status query).
- The consuming application is responsible for business decisions (when/why/recipient) and never implements provider delivery logic.

## Application isolation
- Every tenant-owned row belongs to one `application_id`.
- All tenant queries go through models using `BelongsToApplication` (global scope) — never bypass the scope for request-facing code.
- One application must never access another application's records.
- Consuming applications do not share this service's database or users; authentication is per-application credentials only.

## API rules
- All endpoints live under the versioned prefix `/api/v1/`.
- All API errors use the JSON envelope `{ "error": { "code", "message" } }`.
- All endpoints except `/api/v1/health` require `X-App-Id` + `X-App-Secret` authentication and an ability check where declared.
- Do not implement delivery endpoints outside an agreed implementation phase (setup is foundation only).

## Security rules
- Secrets stored only as hashes (`secret_hash`); plain secrets shown once at provisioning.
- Compare secrets with `hash_equals`.
- Never commit `.env`.
- Application context is cleared at the start and end of every authenticated request.

## Engineering rules
- Explicit TypeScript-style PHP types, no `any`-equivalents (avoid `mixed` where a shape is known), small focused files.
- PHPUnit tests for new logic; run `php artisan test` before finishing.
- Keep migrations SQLite-compatible (tests run on sqlite `:memory:`) and MariaDB/MySQL-compatible (production DB).
- Update the docs in this repository whenever a contract changes.
