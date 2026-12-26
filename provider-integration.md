# Provider Integration — Pending Owner Inputs (hosted providers)

> Status: **SMTP configured**. `SmtpProvider` (`EMAIL_PROVIDER=smtp`) delivers through the SMTP server
> configured with `EMAIL_SMTP_*` (Mailpit on `127.0.0.1:1025` locally). The `null` driver remains the
> test default and refuses to send. This document lists what is still needed to add a **hosted provider
> API adapter** (webhooks, status APIs) — nothing in this repository guesses a provider, endpoint,
> header or payload schema.

## 1. Adapter contract (implemented)

Folder: `app/Services/Email/`

```php
interface EmailProviderInterface {
    public function name(): string;
    public function send(ProviderMessage $message): ProviderResult;
    public function supportsCallbacks(): bool;
    public function verifyCallback(array $headers, string $rawBody): bool;
    public function parseCallback(array $headers, string $rawBody): ?ProviderEvent;
}
```

DTOs:
- `ProviderMessage` (fromEmail, fromName, toEmail, toName, replyTo, subject, htmlBody, textBody, headers[], metadata[])
- `ProviderResult` (accepted, providerMessageId, errorCode, errorMessage, raw[])
- `ProviderEvent` (type: `delivered` | `bounced` | `failed`, providerMessageId, occurredAt, raw[])

`ProviderManager` resolves the driver named by `config('email.provider')` from
`config('email.providers.<name>.driver')`. Register a new adapter there and set `EMAIL_PROVIDER`
in `.env` (never in source).

Semantics:
- `send()` **accepted** → status `submitted` (provider accepted the request). NOT delivery.
- `delivered` / `bounced` may only be set from verified provider feedback (callback/status query).
- Unconfigured/unknown driver → `ProviderNotConfiguredException` (loud failure, never fake success).

## 2. Required from the owner for a hosted provider (still missing)

The SMTP adapter needs no provider documentation — only env values. The items below are for adding an
API-based provider (SendGrid, Postmark, SES, …) on top of the existing pipeline.

### A. Provider identity & environment
- [ ] Provider name / product.
- [ ] Sandbox vs production base URL(s).
- [ ] Whether the provider is reachable from this server (network/egress).

### B. Send API
- [ ] Exact endpoint URL and HTTP method for sending an email.
- [ ] Authentication scheme (API key header name / bearer / basic / HMAC …) — exact header names.
- [ ] API credential source (env var names; values delivered out-of-band, never committed).
- [ ] Request schema: field names for from, to, reply-to, subject, html, text, headers, attachments.
- [ ] Required/optional fields, limits (payload size, recipients, attachments).
- [ ] Response schema: HTTP success codes and the field holding the provider message ID.
- [ ] Error schema: error codes/messages for: invalid recipient, rate limit, auth failure,
      temporary vs permanent failures (so retries can be classified).
- [ ] Rate limits and recommended backoff behaviour.

### C. Delivery feedback (callbacks or status API)
- [ ] Is there a webhook/callback? If yes: URL shape, HTTP method, payload schema, event names.
- [ ] Signature verification mechanism (header name, hash algorithm, secret, timestamp tolerance).
- [ ] Mapping of provider event names → `delivered` / `bounced` / `failed`.
- [ ] Which field in the callback identifies the message (must match `provider_message_id`).
- [ ] If no callbacks: polling/status API endpoint + response schema + how to query by message ID.
- [ ] Deduplication behaviour (are callbacks retried? idempotency key/event ID field?).

### D. Message semantics
- [ ] Sender domain requirements (verified domain / from address constraints).
- [ ] Bounce classification (hard vs soft) and how it is represented.
- [ ] Any provider-specific headers that must/must not be sent.
- [ ] Tracking / unsubscribe requirements, if any.

## 3. What will be built once the above is supplied
1. `app/Services/Email/Providers/<Provider>Provider.php` implementing the interface exactly per docs.
2. Register driver in `config/email.php` (`providers.<name>`), `EMAIL_PROVIDER=<name>` in `.env`/`.env.example`
   with empty credential placeholders only.
3. Callback route `POST /api/v1/provider/callbacks/{provider}` only if `supportsCallbacks()` is true.
4. Tests with `Http::fake()` for the documented request/response shapes.

## 4. Not done, by design
- No hosted-provider HTTP client, no guessed URLs, no guessed auth headers, no guessed schemas (SMTP is complete; API adapters await docs).
- No credentials stored in source; `.env.example` has empty `EMAIL_PROVIDER_*` placeholders.
