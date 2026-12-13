# Ceylon Rewards

Membership and rewards platform: customers → memberships → physical cards (QR/NFC) → partner verification → discounts.

Monorepo, modular-monolith backend. Architecture and decisions live in [docs/](docs/) (start with
[ARCHITECTURE](docs/architecture/ARCHITECTURE.md) and the [ADR index](docs/decisions/README.md)).

| Path                     | What                                     | Stack                           |
| ------------------------ | ---------------------------------------- | ------------------------------- |
| `apps/web`               | Customer website and `/admin` panel      | Next.js 16, React 19, Tailwind 4 |
| `apps/api`               | REST API, served under `/api/v1`         | Laravel 13, PHP ≥ 8.4.1, MySQL 8 |
| `packages/config`        | Shared TypeScript base config            |                                 |
| `docs/`                  | Architecture, database, API, security, deployment, ADRs |                  |

Project status: active hardening. Customer, membership, card, partner, offer and admin features exist.
Corporate programme architecture and deployment are documented in [Phase 2 release notes](docs/phase-2-implementation-and-deployment.md); pending policy decisions are tracked in [Phase 2 business decisions](docs/phase-2-business-decisions-required.md).
The architecture proposals in `docs/architecture` describe earlier targets; use routes and the
[current deployment runbook](docs/deployment/CURRENT-DEPLOYMENT-RUNBOOK.md) for current operations.

## Prerequisites

- Node.js ≥ 22.12 and npm (workspaces)
- PHP ≥ 8.4.1 with `pdo_mysql`, `intl`, `mbstring`, `bcmath` and [Composer 2](https://getcomposer.org)
- MySQL 8.x (local install, e.g. WAMP/XAMPP)
- Optional: Redis (not required locally)

## First-time setup

```bash
# 1. JavaScript dependencies for the Next.js website and admin panel (run at the repo root)
npm install

# 2. PHP dependencies, env file and app key
cd apps/api
composer install
cp .env.example .env
php artisan key:generate

# 3. Database (see "Database" below), then:
php artisan migrate
php artisan db:seed --class=ReferenceDataSeeder
```

### Environment variables

Every app ships a committed template. Real values are never committed (`.env*` is git-ignored
except `*.example`).

| File                                | Environment | Purpose                                                           |
| ----------------------------------- | ----------- | ----------------------------------------------------------------- |
| `apps/api/.env.example`             | local       | Copy to `apps/api/.env`. Every variable is commented.             |
| `apps/api/.env.testing.example`     | testing     | Optional `.env.testing`; defaults are already in `phpunit.xml`.   |
| `apps/api/.env.production.example`  | production  | Checklist only. Set values in the host's secret store, not a file. |
| `apps/web/.env.example`             | local       | Copy to `apps/web/.env.local`.                                    |

Rules: `NEXT_PUBLIC_*` is embedded in the browser bundle, so it never holds secrets. In production
`APP_DEBUG=false`, `APP_KEY` is set, and cache/session/queue use Redis.
The full variable reference is in [DEPLOYMENT-ARCHITECTURE §6](docs/deployment/DEPLOYMENT-ARCHITECTURE.md).

### Database

The API uses MySQL 8 with `utf8mb4` / `utf8mb4_0900_ai_ci`, timestamps in UTC. The schema has 67 tables
across the existing domains and corporate programmes. Read these first: [ERD](docs/database/ERD.md) (design and diagrams),
[DATABASE-DICTIONARY](docs/database/DATABASE-DICTIONARY.md) (every column, key, constraint),
[INDEX-STRATEGY](docs/database/INDEX-STRATEGY.md) and
[STATUS-TRANSITIONS](docs/database/STATUS-TRANSITIONS.md).

```bash
cd apps/api
php artisan migrate:fresh --seed   # rebuild the dev database: reference data + fictional demo data
php artisan migrate                # apply new migrations (idempotent)
php artisan db:seed --class=ReferenceDataSeeder  # refresh roles and permissions after code updates
php artisan docs:database          # regenerate the dictionary and ERD after changing a migration
php artisan records:expire         # expire memberships/agreements/offers/discounts/banners past their end date
php artisan memberships:notify-expiring  # send in-app expiry reminders (also scheduled daily)
```

Seeding: `ReferenceDataSeeder` (Sri Lankan provinces/districts, permissions, roles) runs in every environment.
`DemoDataSeeder` (clearly fictional "Demo Partner N" data, `*@example.test` accounts, demo admin
`admin@example.test` / `password`) runs only when `APP_ENV` is `local` or `staging`, and refuses to run in production.

Create two databases, one for development and one dedicated to tests (tests wipe it):

```sql
CREATE DATABASE ceylon_rewards CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
CREATE DATABASE ceylon_rewards_test  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
```

Defaults: host `127.0.0.1`, port `3306`, user `root`, empty password. Change them in `apps/api/.env`
(development) and `apps/api/.env.testing` or the `DB_*` environment variables (tests).

### Redis

Optional locally; nothing requires it. Cache, sessions, queues and rate limiters are all
driver-configurable. To use Redis set `CACHE_STORE=redis`, `CACHE_LIMITER_STORE=redis`,
`SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis` and the `REDIS_*` variables (needs the `phpredis`
extension). Production uses Redis for all four ([ADR-0012](docs/decisions/ADR-0012-cache-queue-strategy.md)).

## Running locally

```bash
# API  -> http://localhost:8000   (readiness: http://localhost:8000/api/v1/health)
cd apps/api && composer dev

# Website and admin panel -> http://localhost:3000 and http://localhost:3000/admin
npm run dev:web-only
```

The admin panel requires an admin account and TOTP enrollment. There is no development auth bypass.

If you queue anything locally (Phase 2+): `php artisan queue:work`.

## Quality checks and tests

From the repo root (website and admin panel):

```bash
npm run lint          # ESLint
npm run typecheck     # next typegen + tsc --noEmit
npm test              # Vitest
npm run format:check  # Prettier (npm run format to fix)
npm run build:web
```

From `apps/api` (Laravel):

```bash
composer lint         # Laravel Pint, check only (composer lint:fix to apply)
composer analyse      # Larastan (PHPStan) level 6
composer test         # PHPUnit; needs the ceylon_rewards_test database
composer check        # lint + analyse + test
php artisan migrate:fresh --seed   # schema check (dev database)
```

Per-workspace commands also work, e.g. `npm run test -w @ceylon/web`.

## Build

```bash
npm run build:web     # Node server build (next start)
```

The current deployment uploads Laravel into `backend/` and a static export of `apps/web` (including
`/admin`) to Apache over FTPS. Production export requires a reachable API for partner and category
pages and sitemap generation. See the [deployment runbook](docs/deployment/CURRENT-DEPLOYMENT-RUNBOOK.md).

## API at a glance

- Base path `/api/v1`. There is no unversioned API.
- Errors are RFC 9457 `application/problem+json` with a stable `code` and a `request_id`.
- Every response carries `X-Request-Id`; security headers are applied globally; CORS is an exact-origin
  allow-list from `FRONTEND_WEB_URL` / `FRONTEND_ADMIN_URL`.
- `GET /up` is liveness; `GET /api/v1/health` is readiness (database and cache).
- Code lives in `apps/api/app/Modules/<Module>` (routes in each module's `routes.php`), shared
  mechanics in `app/Shared`. See [CODING-STANDARDS](docs/architecture/CODING-STANDARDS.md).

## Authentication and security

Cookie-session authentication with two separate surfaces (details: [ADR-0016](docs/decisions/ADR-0016-authentication-implementation.md), [SECURITY-ARCHITECTURE](docs/security/SECURITY-ARCHITECTURE.md)):

| Surface | URL prefix | Cookie | Idle / absolute lifetime |
| --- | --- | --- | --- |
| Customers (website) | `/api/v1/auth/*`, `/api/v1/me/*` | `cr_session` | 120 min / none (remember-me optional) |
| Admins (admin panel) | `/api/v1/admin/*` | `cr_admin_session` | 30 min / 12 h, no remember-me |

Browser clients call `GET /api/v1/auth/csrf` (or `/admin/auth/csrf`) once, keep the cookies, and send the `XSRF-TOKEN` cookie value back as the `X-XSRF-TOKEN` header on every `POST`/`PUT`/`PATCH`/`DELETE`, with `credentials: "include"`. Failures are `application/problem+json` with a stable `code` (`invalid_credentials`, `csrf_token_mismatch`, `rate_limited`, `forbidden`, ...).

- **Customer endpoints:** `POST auth/register`, `POST auth/login`, `POST auth/logout`, `GET auth/email/verify/{user}/{hash}` (emailed, signed), `POST auth/email/verification-notification`, `POST auth/forgot-password`, `POST auth/reset-password`, `GET|PATCH me`, `PUT me/password`, `GET me/notifications`, `POST me/notifications/{id}/read`, `POST public/contact`.
- **Admin endpoints:** `POST admin/auth/login|logout`, `GET admin/auth/me`, `PUT admin/auth/password`, `GET admin/customers[/{id}]`, `POST|DELETE admin/customers/{id}/suspension`, `GET|POST admin/users`, `PUT admin/users/{id}/roles`, `GET admin/roles`, `GET admin/audit-logs`.
- **Permissions** are granular abilities (`customers.view`, `partners.delete`, `memberships.renew`, `cards.block`, `users.manage`, ...) defined once in `app/Modules/Access/Enums/Ability.php`. Roles (`super_admin`, `admin`, `content_manager`) are seeded bundles; code checks abilities, never role names. The admin app's `permissions.ts` is checked against the enum by a test.
- **Admin MFA:** password login creates a pending session. Enroll or complete a TOTP challenge before any privileged endpoint is available. One-time recovery codes are shown at enrollment; a verified peer with `users.manage` can reset MFA after password re-entry.

Security tests live in `apps/api/tests/Feature/Security` (authentication, session security, RBAC, IDOR, rate limits, input handling, CSRF, headers/CORS/production guard, audit trail). Run them with `composer test` or `php artisan test tests/Feature/Security`.

New environment variables (all documented in `apps/api/.env.example`): `ADMIN_SESSION_*`, `CUSTOMER_SESSION_*`, `PASSWORD_CHECK_BREACHED`, `IP_HASH_KEY`, `CONSENT_VERSION`, `HASH_DRIVER` / `ARGON_*`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`.
In production the API refuses web requests with debug on, an insecure session cookie, a wildcard or non-HTTPS CORS origin, an invalid `APP_URL` or missing `APP_KEY`, `IP_HASH_KEY` or MySQL settings.
## CI

A single workflow, [ci.yml](.github/workflows/ci.yml), runs on every push and pull request:

- **api**: Pint, Larastan, fresh migrate on MySQL 8, PHPUnit, composer audit
- **frontend**: website and admin together (typecheck, lint, tests, build)
- **format**: Prettier
- **deploy**: manual `workflow_dispatch` stages on `main`/`master`: upload backend, apply host migrations and check health, then build and upload the static web export. See the [current deployment runbook](docs/deployment/CURRENT-DEPLOYMENT-RUNBOOK.md).

## Contributing

Conventional Commits (`feat:`, `fix:`, `docs:`...). Read [CODING-STANDARDS](docs/architecture/CODING-STANDARDS.md) first.
**Next.js note:** this repo uses Next.js 16, which differs from older versions (for example `proxy.ts`
replaces `middleware.ts`). Read the guides in `node_modules/next/dist/docs/` before writing Next code.
