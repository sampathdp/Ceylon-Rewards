# Current Hostinger / FTPS deployment runbook

Production is deployed by `.github/workflows/deploy.yml` on every push to `main` or `master`, after the full CI in `.github/workflows/ci.yml` passes (it runs as the deploy's first job). Pull requests and other branches run CI only. The host is Hostinger shared hosting: an ordinary PHP website, FTP only, no SSH. The web app ships as a Next.js static export (ADR-0009 keeps it that way until Node hosting is chosen). The older deployment architecture document is a proposal for a future hosting topology. Corporate programme setup and the permission matrix are in [Phase 2 implementation and deployment](../phase-2-implementation-and-deployment.md).

## Layout

One domain serves everything. Paths are relative to the FTP login folder; with Hostinger's main FTP account that is the home folder, which holds `domains/<domain>/public_html`.

| Remote path (repository variable) | What | Served at |
| --- | --- | --- |
| `REMOTE_APP_DIR/backend`, e.g. `/domains/<domain>/ceylon-rewards/backend` | Laravel app without `public/`, plus its `.env` | not web-reachable |
| `REMOTE_WEB_DIR`, e.g. `/domains/<domain>/public_html` | static export: pages, `_next/`, `.htaccess`, `api/selfie-session.php` | `https://SITE/` |
| `REMOTE_WEB_DIR/backend` | Laravel `public/` (`index.php`, `ops.php`, `.htaccess`, `media` link) | `https://SITE/backend/` |
| `REMOTE_WEB_DIR/backend/downloads/mobile` | Android APK and `latest.json` | `https://SITE/backend/downloads/mobile/` |

The site's `.htaccess` rewrites `https://SITE/api/v1/*` to `backend/index.php`, so the browser, the admin panel and the mobile app call the API on the same origin: the session cookies apply and no CORS is needed.

## One-time host setup

1. **PHP 8.4** for the website (hPanel > Websites > the site > Advanced > PHP Configuration). composer.lock needs PHP >= 8.4.1.
2. **Laravel settings** in `REMOTE_APP_DIR/backend/.env`, or keep the existing `domains/envs/ceylon_rewards.env` (bootstrap/app.php prefers it when present). The pipeline never uploads or overwrites either. Set `APP_URL=https://SITE`, `FRONTEND_WEB_URL=https://SITE`, `MEDIA_PUBLIC_URL=https://SITE/backend/media`, `MEDIA_PUBLIC_ROOT=<absolute path to REMOTE_WEB_DIR>/backend/media` (Hostinger disables PHP `symlink()`, so uploads are stored in the served folder rather than linked; `ops.php` adds an `.htaccess` there that blocks scripts), MySQL credentials, cookie settings, mail/SMS credentials, and `OPS_TOKEN` (32+ random characters). Retain the existing `APP_KEY`: it protects encrypted application answers and import emails.
3. **GitHub settings** (Settings > Secrets and variables > Actions):
   - Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` (an FTP account whose folder is the home folder, not `public_html`), `OPS_TOKEN` (same value as the server), and for the Android app `ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`.
   - Variables: `SITE_URL` (for example `https://ceylonrewards.lk`, no trailing slash), `REMOTE_WEB_DIR` and `REMOTE_APP_DIR` (defaults `/public_html` and `/ceylon-rewards`), optional `MEDIA_URL`, `CONTACT_*` and social URLs. Unknown contact values are omitted from the site; never publish a guessed number or profile.

### Moving from the old layout

The earlier pipeline uploaded the whole Laravel app into `public_html/backend` behind a deny-all `.htaccess`. The new `backend/.htaccess` serves that folder, so the deploy refuses to run while the old app is still there. Once, in hPanel File Manager:

1. Take and verify a database backup, and download the current `public_html/backend` for rollback.
2. If the settings are in `public_html/backend/.env`, move that file to `REMOTE_APP_DIR/backend/.env`. Add `OPS_TOKEN` and the values from step 2 above.
3. Move `public_html/backend/storage/app` to `REMOTE_APP_DIR/backend/storage/app` (uploaded media and private documents), then empty `public_html/backend`.
4. Push to `main`/`master` (or re-run the deploy). Between the backend and frontend jobs of this first run, `/api/v1` is briefly unavailable until the new site `.htaccess` is uploaded.

## What each deploy does

Each push checks and deploys only what it touched: `apps/api` (API checks, backend upload, migrations), `apps/web`, `packages/` or the root `package.json`/lockfile (web checks, static export upload), `apps/mobile` (Flutter checks, APK). Prettier always runs. A change under `.github/workflows/`, a first or forced push, or a manual run counts as touching everything. The backend uploads all of `vendor/` only when `composer.json`/`composer.lock` changed (or the server has none); otherwise only `vendor/composer` and `vendor/autoload.php`.

1. Runs the full CI: Laravel Pint, Larastan, migrations on an isolated MySQL test database, PHPUnit and Composer audit; web typecheck, ESLint, Vitest, build and production npm audit; Prettier; Flutter format, analyze and tests.
2. **Backend**: installs production Composer dependencies, uploads the app to `REMOTE_APP_DIR/backend` and `public/` to `REMOTE_WEB_DIR/backend` (with `index.php` and `ops.php` pointed at the app folder), then calls `ops.php` to create the storage folders and the media link and to clear the Laravel caches.
3. **Migrations**: when the pushed commits add or change files in `apps/api/database/migrations/`, only those files are run through `ops.php?action=migrate`. A failed migration is a warning, not a failed deploy: apply it by hand. Seeders never run on an ordinary push. Additive migrations only: put the API in maintenance mode first for anything that rewrites data.
4. Lists any migrations still pending on production (as a warning). Migrations that an earlier push did not add, for example ones from before this pipeline, never run automatically: take a backup, then dispatch the workflow by hand with `run_pending_migrations` ticked (every pending migration, no seeders).
5. Checks `https://SITE/backend/up` (must answer 200) and `/backend/api/v1/health` (warning only).
6. **Frontend**: builds `apps/web` with `STATIC_EXPORT=1`, checks the `.htaccess`, the admin placeholder pages, the required routes and the sitemap, and uploads the export to `REMOTE_WEB_DIR` (`_next/` with old chunks deleted). Smoke-tests `/`, `/partners/`, `/admin/login/`, `/api/v1/health` and `/backend/up`.
7. **Android app** (off until the repository variable `ANDROID_RELEASE` is `true` and the signing secrets are set; then only when `apps/mobile` changed, or on a manual run with `build_mobile`): builds a signed release APK against `https://SITE` and publishes it with `latest.json` to `/backend/downloads/mobile/`.

### First install

Dispatch the workflow by hand with `first_install` ticked. It runs every migration, then the `ReferenceDataSeeder` (roles, permissions, lookups). With `admin_email` filled in it also creates the first Super Admin and prints a one-time password in the log: sign in, change it, then delete that run's logs.

### `ops.php`

`https://SITE/backend/ops.php` answers only requests whose `X-Ops-Token` header equals `OPS_TOKEN` in the server `.env`. With `OPS_TOKEN` empty or shorter than 32 characters it answers 404 to everyone. Actions: `fix-storage`, `reset`, `pending` (GET); `migrate`, `migrate-all`, `seed`, `create-admin` (POST). Rotate `OPS_TOKEN` in the `.env` and the GitHub secret together if it may have leaked.

## After releasing

Smoke-test `/api/v1/health`, `/`, `/partners`, `/offers`, `/membership`, `/contact`, `/admin/login`, admin MFA enrollment/challenge, `/admin/programmes`, `/admin/applications`, customer login, `/account/membership`, and QR verification with controlled test data. Keep new programme registration closed until programme terms, eligibility and branding are approved. Check logs without recording tokens or passwords.

## Rollback

Revert the commit on `main`/`master` and push: the pipeline redeploys the previous code. If the pipeline itself is broken, re-upload the previous Laravel release (keeping the server settings file untouched) or the previous static export and its `.htaccess`. Additive migrations remain in place during an ordinary code rollback so data is not lost. Resolve incompatible data before any explicit down-migration. Restore the database backup only after an operator has assessed and approved the data-loss impact.

## Exposed database credential procedure

The previous tracked production example contained a database password value. Repository history can retain it after the working tree is fixed. An operator must determine whether that value ever matched the live database credential. If it did or this cannot be ruled out: create a replacement password in the database, update the host secret store in a coordinated change, restart/reload the API, verify health and a real application query, revoke the old credential, and inspect database access logs for unusual use. Do not paste either password into tickets, logs, commits or chat. Do not rotate `APP_KEY` as part of a database-password rotation; that would invalidate encrypted application data and sessions.
