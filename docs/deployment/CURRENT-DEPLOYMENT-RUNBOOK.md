# Current Apache / FTPS deployment runbook

This describes the deployment implemented by `.github/workflows/ci.yml` through Phase 2. The older deployment architecture document is a proposal for a future hosting topology. Corporate programme setup and the permission matrix are in [Phase 2 implementation and deployment](../phase-2-implementation-and-deployment.md).

## Before releasing

1. Run CI: Laravel Pint, Larastan, migration on the isolated MySQL test database, the full PHPUnit suite and Composer audit; frontend typecheck, ESLint, Vitest, build and production npm audit; Prettier and tracked environment-example scan.
2. Confirm the production API can answer `/api/v1/health` and public catalogue routes. The static export now fails if partner/category lookup or sitemap generation fails.
3. Configure `SITE_URL` and verified public `CONTACT_*` and social URL repository variables. Unknown contact values are omitted from the site; never publish a guessed number or profile.
4. Take and verify a database backup. Keep the previous backend and frontend release artifacts available for rollback.

## Deploy

1. Put the API in maintenance mode before uploading code that requires new columns. From the main or master branch, dispatch the workflow with `deploy_target=backend`. The workflow first runs CI checks, then uploads `apps/api` production dependencies and code to `backend/`, excluding environment files. The host-maintained `backend/.env` remains in place behind the backend access-denial `.htaccess`; protect it with host file permissions and secret management. Ensure required `APP_KEY`, HTTPS `APP_URL`, MySQL credentials, cookie settings, mail/SMS credentials and trusted proxy configuration are present. `ProductionGuard` rejects missing or unsafe core settings on web requests.
2. An operator with host access runs `php artisan migrate --force` from `backend/` after verifying the selected database and backup, then `php artisan db:seed --class=ReferenceDataSeeder --force` to add corporate/HR roles and permissions. Run `php artisan up` and check API health and catalogue responses. The pipeline has no SSH and **does not run production migrations**. Migrations `2026_12_10_000100` (MFA event vocabulary/session version), `2026_12_10_000200` (newsletter subscriptions) and `2026_12_11_000100` (corporate programme foundation) are additive. Retain the existing `APP_KEY`: it protects encrypted application answers and import emails.
3. After migration and API health/catalogue checks, dispatch the same commit with `deploy_target=frontend`. The workflow again runs CI checks, builds `apps/web` with `STATIC_EXPORT=1` and the production site/API URL, validates required routes and sitemap, and uploads the export to the site root. The admin panel is included at `/admin` and calls Laravel on the same origin. Ordinary pushes and pull requests run CI only; they do not upload either stage.
4. Smoke-test `/api/v1/health`, `/`, `/partners`, `/offers`, `/membership`, `/contact`, `/admin/login`, admin MFA enrollment/challenge, `/admin/programmes`, `/admin/applications`, customer login, `/account/membership`, and QR verification with controlled test data. Keep new programme registration closed until programme terms, eligibility and branding are approved. Check logs without recording tokens or passwords.

## Rollback

If the frontend fails, re-upload the previous static export and `.htaccess`. If the API fails, re-upload the previous `backend/` release while keeping the production environment file untouched. The additive migrations remain in place during an ordinary code rollback so newsletter, MFA and corporate programme data are not lost. Resolve incompatible data before any explicit down-migration. Restore the database backup only after an operator has assessed and approved the data-loss impact.

## Exposed database credential procedure

The previous tracked production example contained a database password value. Repository history can retain it after the working tree is fixed. An operator must determine whether that value ever matched the live database credential. If it did or this cannot be ruled out: create a replacement password in the database, update the host secret store in a coordinated change, restart/reload the API, verify health and a real application query, revoke the old credential, and inspect database access logs for unusual use. Do not paste either password into tickets, logs, commits or chat. Do not rotate `APP_KEY` as part of a database-password rotation; that would invalidate encrypted application data and sessions.
