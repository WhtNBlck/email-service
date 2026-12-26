# API Reference — Email Service (v1)

Base URL: `{APP_URL}/api/v1`

All responses are JSON. All timestamps are ISO-8601.

## Authentication

Every endpoint except `GET /api/v1/health` requires consuming-application credentials:

```
X-App-Id: <key_id>
X-App-Secret: <secret>
```

- Credentials are provisioned with the artisan command (see `README.md`).
- The secret is hashed (sha256) before storage and is shown only once at creation.
- Requests with missing, invalid, or revoked credentials → `401`; inactive application → `403`.
- Optional future upgrade: HMAC request signing (not implemented in setup).

## Permissions (abilities)

Applications are granted a list of abilities (stored on `applications.abilities`).
Routes declare required abilities via the middleware alias `ability:<name>`:

| Ability | Intended use |
|---|---|
| `email:send` | Submit email for delivery |
| `templates:read` | Read email templates |
| `templates:write` | Create/update email templates |
| `deliveries:read` | Read delivery records and statuses |

Missing ability → `403` with `error.code = "forbidden"`.

## Error format

```json
{
  "error": {
    "code": "missing_credentials",
    "message": "X-App-Id and X-App-Secret headers are required."
  }
}
```

Planned/known codes: `missing_credentials` (401), `invalid_credentials` (401), `application_inactive` (403),
`forbidden` (403), `not_found` (404), `validation_failed` (422), `rate_limited` (429), `server_error` (500).

## Implemented endpoints

### `GET /api/v1/health` — public

Liveness/readiness probe; checks DB connectivity.

```json
{
  "service": "Email Service",
  "status": "ok",
  "api_version": "v1",
  "database": "ok",
  "provider": "smtp",
  "time": "2026-12-18T15:06:47+00:00"
}
```

`200` when healthy, `503` with `"status":"degraded"` when the database is unreachable.

### `GET /api/v1/application` — authenticated

Identity self-check for the calling application (returns its own record; never another's).

```json
{
  "application": {
    "id": 1,
    "name": "Planner App",
    "slug": "planner-app",
    "key_id": "ems_app_...",
    "abilities": ["email:send"],
    "is_active": true,
    "last_used_at": "2026-12-18T15:07:16+00:00"
  }
}
```

## Planned endpoints (NOT implemented yet)

These are the reserved API surface, documented now so the contract is clear.
Template management, delivery retrieval, status and provider-callback routes below are not implemented.

### Email submission — `POST /api/v1/emails` (ability: `email:send`) — **implemented**

Request:

| Field | Rules |
|---|---|
| `to` | required email, max 254 |
| `to_name` | optional string, max 255 |
| `reply_to` | optional email |
| `template` | optional active template slug (application-scoped); mutually used instead of inline content |
| `subject` | required unless `template` is given; max 998 |
| `html` | required unless `template` or `text` is given; max 1,000,000 |
| `text` | required unless `template` or `html` is given; derived from `html` (tags stripped) when omitted |
| `variables` | optional map used for `{{var}}` interpolation in subject/html/text |
| `metadata` | optional arbitrary map stored on the delivery |

Headers: optional `Idempotency-Key` (max 191 chars; a UUID is generated when absent).

Behaviour: resolves the template (422 `template` error when no active template matches), interpolates
variables, persists an `EmailDelivery` with status `pending`, records a `queued` event, dispatches
`SendEmailJob` on the `emails` queue, and answers `202`:

```json
{ "id": 1, "status": "pending" }
```

Re-submitting the same `Idempotency-Key` returns the existing record with `202` (a concurrent replay
races are resolved via the unique `idempotency_key` constraint).

### Application authentication
Authentication is credential-based (headers above); there is no login endpoint.

### Template management (abilities: `templates:read`, `templates:write`)
- `GET /api/v1/templates` — list the application's templates.
- `POST /api/v1/templates` — create a template (`slug`, `name`, `subject`, `html_body`, `text_body`, `variables`).
- `GET /api/v1/templates/{template}` — read one template (scoped to the calling application).

### Delivery record retrieval — `GET /api/v1/deliveries/{delivery}` (ability: `deliveries:read`)
Returns the delivery record including status, timestamps and event log (scoped to the calling application).

### Delivery status retrieval — `GET /api/v1/deliveries/{delivery}/status` (ability: `deliveries:read`)
Lightweight status response:

```json
{ "id": 123, "status": "submitted", "submitted_at": "...", "delivered_at": null }
```

### Provider callback handling — `POST /api/v1/provider/callbacks/{provider}` (if supported)
Only exists once the owner supplies provider documentation and the adapter reports `supportsCallbacks() === true`.
That adapter is responsible for signature verification (`verifyCallback`) and event translation (`parseCallback`).
No callback route is exposed in setup.
