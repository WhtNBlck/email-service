# Daily Planner Integration & Per-App Sender Deployment

This document describes the Email Service changes and live deployment made to support the Daily Planner application. It contains no secrets; real credentials live only in server `.env` files and are never committed.

## Live endpoints

| Service | URL |
|---|---|
| Email Service (primary) | `https://mail.18.178.148.64.sslip.io` |
| Email Service (legacy alias) | `https://18.178.148.64.sslip.io` |
| Email Service health | `https://mail.18.178.148.64.sslip.io/api/v1/health` |
| Email Service admin | `https://mail.18.178.148.64.sslip.io/admin/login` |
| Daily Planner | `https://planner.18.178.148.64.sslip.io` |

**Admin access:** both the Email Service dashboard and the Daily Planner admin portal use the same single administrator credential set (`whtnblck.dev@gmail.com`). The Email Service stores only `DASHBOARD_ADMIN_EMAIL` and a bcrypt `DASHBOARD_ADMIN_PASSWORD_HASH` in the server `.env`; Daily Planner stores the matching `role=admin` user with a bcrypt password. The old Email Service-only `admin@email-service.local` login has been removed and existing dashboard sessions were cleared.

The Email Service and Daily Planner share one EC2 host (`18.178.148.64`, hostname `ip-172-31-43-231`). Caddy terminates TLS and routes by hostname:

- `mail.18.178.148.64.sslip.io` and `18.178.148.64.sslip.io` → `/var/www/email-service/public`
- `planner.18.178.148.64.sslip.io` → Daily Planner SPA + Laravel API (configured in `docs/deployment.md` of the Daily Planner repository)

The live provider is `smtp` (Gmail SMTP, port 587), configured in `/var/www/email-service/.env` as `www-data:www-data` mode `640`.

## What was added to Email Service

### Per-application sender fields

| File | Change |
|---|---|
| `database/migrations/2026_12_26_000001_add_sender_fields_to_applications_table.php` | Adds nullable `from_email` and `from_name` to `applications`. |
| `app/Models/Application.php` | Adds `from_email` and `from_name` to `$fillable`. |
| `app/Services/Applications/ApplicationProvisioner.php` | Accepts optional `fromEmail` / `fromName` and stores them on the application. |
| `app/Console/Commands/CreateApplicationCommand.php` | Adds `--from-email` and `--from-name` options with validation. |
| `app/Http/Controllers/Api/V1/EmailController.php` | Snapshots the application sender override into each `email_deliveries` row; falls back when unset. |
| `app/Services/Email/Providers/SmtpProvider.php` | Prefers the message/delivery sender over global `EMAIL_FROM_ADDRESS` / `EMAIL_FROM_NAME`; preserves `Reply-To`. |
| `app/Http/Controllers/Api/V1/ApplicationController.php` | `GET /api/v1/application` self-check now returns `from_email` and `from_name`. |
| `resources/views/admin/applications/index.blade.php` | Admin applications table shows a `Sender` column. |
| `tests/Feature/Api/V1/ApplicationAuthTest.php` | Covers provisioning with sender fields, validation and application self-check output. |
| `tests/Feature/Api/V1/EmailSubmissionTest.php` | Covers sender override precedence, fallback to global sender and isolation of overriding app sender. |

Sender precedence:

1. Application override (`applications.from_email` / `from_name`), snapshotted onto the delivery at submission time.
2. Global fallback (`EMAIL_FROM_ADDRESS` / `EMAIL_FROM_NAME`) when the application has no override.

Per-application overrides are isolated by the existing `BelongsToApplication` tenant scope; one application cannot set or read another application's sender.

### Gmail sender constraint

With Gmail SMTP, the envelope/from address must be the authenticated Gmail account or a verified alias. Therefore the Daily Planner override currently uses:

- `from_email`: the authenticated Gmail address (`whtnblck.dev@gmail.com`)
- `from_name`: `Daily Planner`

Only the display name differs per application until a domain-verified provider (for example Brevo) is configured. Once `EMAIL_PROVIDER` points at a domain-verified provider, `applications.from_email` can be changed to a dedicated planner address without changing Daily Planner code.

## Provisioned Daily Planner application

The live Email Service contains an application record with:

- name: `Daily Planner`
- slug: `daily-planner`
- ability: `email:send`
- sender: `Daily Planner <whtnblck.dev@gmail.com>`

Creation/rotation command (run on the server as `www-data`; printed secret is shown once):

```bash
cd /var/www/email-service
sudo -u www-data php8.3 artisan email:application:create "Daily Planner" \
  --abilities=email:send \
  --from-email=whtnblck.dev@gmail.com \
  --from-name="Daily Planner"
```

Daily Planner stores the issued credentials only in `/var/www/daily-planner/backend/.env` as `EMAIL_SERVICE_APP_ID` and `EMAIL_SERVICE_APP_SECRET`. The plain secret is not stored in this repository or in this document.

## API contract used by Daily Planner

`POST /api/v1/emails`

Headers:

```http
X-App-Id: <daily-planner key id>
X-App-Secret: <daily-planner secret>
Idempotency-Key: <stable per logical email>
Accept: application/json
Content-Type: application/json
```

Body:

```json
{
  "to": "user@example.com",
  "to_name": "User Name",
  "subject": "Your Daily Planner account has been approved",
  "html": "<p>...</p>",
  "text": "...",
  "metadata": { "type": "account_approved", "user_id": 1 }
}
```

- `202` returns the delivery record; replaying the same `Idempotency-Key` returns the existing delivery rather than creating a duplicate.
- SMTP acceptance ends at status `submitted`; provider callbacks/status polling are not implemented yet, so `delivered` / `bounced` are not set by SMTP.
- The `emails` queue is processed by systemd `email-service-queue.service`.

## Deployment procedure used

1. Uploaded changed application files and migration to `/var/www/email-service`.
2. Fixed ownership (`www-data:www-data`) on deployed files.
3. Ran the new migration:

   ```bash
   cd /var/www/email-service
   sudo -u www-data php8.3 artisan migrate --force
   ```

4. Rebuilt caches and restarted workers:

   ```bash
   sudo -u www-data php8.3 artisan config:cache
   sudo -u www-data php8.3 artisan view:cache
   sudo systemctl restart php8.3-fpm caddy email-service-queue
   ```

5. Added the `mail.18.178.148.64.sslip.io` Caddy site block alongside the existing root site; validated the Caddyfile and reloaded Caddy. Backups kept on the server as `/etc/caddy/Caddyfile.bak.*` and `/etc/caddy/Caddyfile.bak.pre-planner`.
6. Provisioned the Daily Planner application record and verified `GET /api/v1/application` returned the sender fields.

## Verification results

| Check | Result |
|---|---|
| Email Service test suite | `32 passed (140 assertions)` |
| Health checks | `mail.` alias, root alias and planner API all return `200` with `database: ok` and expected provider |
| Application self-check | `GET /api/v1/application` authenticated with Daily Planner credentials returns `from_email` / `from_name` |
| Live queued delivery | Daily Planner `SendAccountApprovedEmailJob` processed through the `database` queue to Gmail SMTP; Email Service delivery reached `submitted` with `from_name=Daily Planner` and the expected `provider_message_id` |

## Operations and troubleshooting

- **Services:** `systemctl is-active mariadb php8.3-fpm caddy email-service-queue`
- **Logs:** `sudo journalctl -u email-service-queue -f` and `/var/www/email-service/storage/logs/laravel-$(date +%F).log`
- **After changing `.env`, Caddy or cached config:** rebuild `config:cache` / `view:cache` and restart both PHP-FPM and the queue worker. A long-running worker keeps its booted configuration; `queue:restart` or `systemctl restart email-service-queue` is required.
- **Gmail SMTP:** changing `from_email` to an unauthenticated address will fail at SMTP acceptance; use a verified alias or move to a domain-verified provider first.
- **Queue failures:** inspect `failed_jobs` and `email_deliveries.last_error_code` / `last_error_message`; retry with `php artisan queue:retry all` after fixing the cause.
- **Backups:** `sudo mariadb-dump --single-transaction email_service | gzip > ~/email_service-$(date +%F).sql.gz`
- **Temporary hostname:** `sslip.io` names are placeholders; switching to a custom domain requires DNS A record, `APP_URL`/`ASSET_URL` updates in `/var/www/email-service/.env`, Caddy hostname update and cache rebuild.

## Security notes

- Never commit `.env`, service account secrets, SMTP app passwords or the ignored `DEPLOYMENT.md` file.
- The existing `DEPLOYMENT.md` is confidential, excluded from git, and contains infrastructure credentials; keep it out of commits and shared artifacts.
- SSH access is restricted in the EC2 security group to the operator's current IP; update it if your IP changes.
- The `mail.` alias reuses the same TLS certificate flow via Caddy automatic HTTPS; no separate certificate management is required.
