# Debugs — Environment & Setup Notes

Recorded issues encountered during setup, what was found, and how to avoid them.

## 1. Empty `.env` and missing APP_KEY (original state)
- **Symptom:** `.env` existed at 0 bytes; `php artisan` would fail without a key.
- **Action:** copied `.env.example` → `.env` for local use, set MySQL `root`/empty password and database
  `email_service`, then ran `php artisan key:generate`.
- **Note:** `.env` is git-ignored; never commit real secrets. `.env.example` holds placeholders only.

## 2. Interrupted Composer install / missing `vendor/autoload.php`
- **Symptom:** `php artisan --version` failed: `require(...vendor/autoload.php): No such file or directory`.
  `vendor/` had packages but no `autoload.php` and `vendor/composer/` was full of `tmp-*.zip` leftovers.
- **Cause:** an earlier `composer install` was interrupted mid-download.
- **Action 1:** `composer dump-autoload --no-interaction` restored `vendor/autoload.php`; artisan then booted (Laravel 12.77.0).
- **Action 2 (later):** a detached `composer install` (slow GitHub dist download for `laravel/pint`,
  timed out then failed extracting, corrupted 0-byte temp zip) left `vendor/` partially wiped.
  A second detached `composer install --no-interaction --prefer-dist` completed all 111 installs and regenerated the autoloader.
- **Lesson:** on this machine GitHub `codeload` dist downloads can be very slow. Do not run a foreground
  `composer install` that gets cut off — run it detached and watch the log:
  `composer install --no-interaction --prefer-dist > storage/logs/composer-install.log 2>&1`.
  Do **not** delete files in `vendor/composer/tmp-*` while Composer is running.

## 3. `EMAIL_PROVIDER=null` becomes PHP `null`
- **Symptom:** health endpoint returned `"provider": null`; `ProviderManager` threw
  `Email provider driver [] is not configured`.
- **Cause:** Laravel's `env()` converts the literal string `"null"` to PHP `null`.
- **Fix:** `config/email.php` uses `env('EMAIL_PROVIDER') ?: 'null'`; `ProviderManager` also falls back
  with `config('email.provider') ?: 'null'`. Tests cover this (`ProviderManagerTest`, `HealthTest`).

## 4. Test DB vs dev DB
- `phpunit.xml` sets `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`; migrations are written to be
  SQLite-compatible (string status column, json columns). Production/dev use MariaDB `email_service`.

## 5. IDE (intelephense) spurious errors
- After the broken vendor state, VS Code's intelephense reported many false errors
  ("Undefined type Illuminate\...", "Undefined function env", "Unexpected '*'") even though
  `php -l` passes and tests pass.
- This is a stale language-server index. Reload the VS Code window (Developer: Reload Window) or
  restart the PHP language server to re-index `vendor/`.

## 6. `php artisan serve` background tracking
- The shell tool reported the server as "exited" but the PHP built-in server stayed reachable via curl.
  Verified with `curl.exe http://127.0.0.1:8124/api/v1/health` → 200. Stop it via the owning PID
  (`Get-NetTCPConnection -LocalPort 8124`).

## 7. Temporal verification results (setup)
- `php artisan --version` → `Laravel Framework 12.77.0`
- `php artisan migrate --force` → all 7 migrations DONE on `email_service`
- `php artisan route:list --path=api` → `api/v1/health`, `api/v1/application`
- `php artisan test` → **19 passed (45 assertions)**
- HTTP: `/api/v1/health` 200; `/api/v1/application` 401 (no creds) / 200 (valid creds from
  `email:application:create`); `last_used_at` updated.
- The verification-only application record was deleted afterwards (its secret had been printed to the
  terminal); provision a fresh one when needed.
