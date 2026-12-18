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
