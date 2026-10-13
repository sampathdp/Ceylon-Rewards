# Ceylon Rewards — Deployment Architecture

Status: Phase 0 proposal. Depends on Open Question Q1 (hosting).

---

## 1. Current state (as audited)

Static `next build` export → FTPS mirror (`lftp`, certificate verification **disabled**) → Apache shared hosting, `.htaccess` for clean URLs, PHP twin for the selfie API. There is no staging, no server runtime, no database, no secrets beyond FTP credentials.

This model is retained **only** for the marketing site until the API exists (Stage A). It cannot host Laravel + queues + Redis + Next SSR.

## 2. Target topology

| Component | Runtime | Notes |
| --- | --- | --- |
| `apps/web`, `apps/admin` | Node 20/22 LTS container, `output: "standalone"` | Behind a reverse proxy. Alternative: a Next-capable PaaS. Static export is dropped for `web` once pages read the API (ADR-0009). |
| `apps/api` | PHP 8.3+ FPM + nginx container | Stateless; scale horizontally. |
| Queue workers | Same image, `php artisan horizon` (or `queue:work`) | Supervisor/systemd/compose service. |
| Scheduler | Same image, `php artisan schedule:work` (or cron `* * * * *`) | One instance only. |
| MySQL 8.x | Managed DB preferred; else dedicated container/VM with PITR | Private network only. |
| Redis 7 | Managed or container | Cache, sessions, queues, limiters. |
| Object storage | Cloudflare R2 (or any S3-compatible) | Public bucket via CDN domain `media.<domain>`; private bucket never public. |
| Edge | Cloudflare | DNS, TLS (Full strict), WAF, rate rules, Turnstile, caching of `/api/v1/public/*`, optional Access on `admin.*`. |
| Mail/SMS | Transactional provider (SES/Postmark/…) | DKIM/SPF/DMARC configured. |

Starting size (50 partners): **one VPS/VM (2 vCPU / 4 GB) running docker compose** for everything except backups (off-host) is sufficient; split DB/Redis to managed services first when scaling, then add API replicas behind the proxy.

Domains: `<domain>` (web), `admin.<domain>`, `api.<domain>`, `media.<domain>`. Single registrable domain (Q2).

## 3. Environments

| Env | Purpose | Data | Deploy trigger |
| --- | --- | --- | --- |
| local | Dev | Seeded demo data | `docker compose up` (+ `npm run dev` outside Docker on Windows for speed) |
| ci | Tests | Ephemeral MySQL/Redis service containers | every PR |
| staging | Pre-prod mirror, UAT, ZAP | Anonymized/demo | merge to `main` |
| production | Live | Real | tagged release (`v*`) with manual approval (GitHub Environment) |

Config differs only by environment variables; no `if (production)` branches in domain code.

## 4. Repository infrastructure layout

```
infrastructure/
  docker/
    api.Dockerfile           # multi-stage: composer install --no-dev → php-fpm, non-root
    web.Dockerfile           # multi-stage: npm ci → next build (standalone) → node slim, non-root
    nginx/default.conf
  compose/
    docker-compose.yml       # local: api, nginx, web, admin, mysql, redis, mailpit, minio
    docker-compose.prod.yml  # prod overrides: no dev services, restart policies, resource limits
  scripts/                   # backup, restore-test, rotate-keys, smoke
  cloudflare/README.md       # records, rules, WAF config as documented code
```

## 5. CI/CD (GitHub Actions, path-filtered)

Workflows: `api.yml`, `web.yml`, `admin.yml`, `docs.yml` (link/markdown lint), `release.yml`.

**api.yml (PR + push):** composer validate → `composer install` (cached) → Pint (style) → Larastan → `php artisan test --parallel` against MySQL 8 + Redis services → OpenAPI export + breaking-change diff → `composer audit` (non-blocking for unfixable transitive advisories, as today's npm audit policy).

**web/admin.yml:** `npm ci` → `npx next typegen` (needed because route types are generated and gitignored — already learned in the existing workflow) → `tsc --noEmit` → `eslint` → Vitest → `next build` → (staging only) Playwright E2E.

**Release (main → staging, tag → prod):**
1. Build immutable images tagged with git SHA, push to registry (GHCR).
2. Deploy: pull images → `php artisan down --retry=60` only if a destructive migration (rare; expand/contract avoids it) → `php artisan migrate --force` (migrator DB user) → swap containers (health-checked rolling or blue/green behind proxy) → `config:cache route:cache event:cache view:cache` → `queue:restart` (graceful) → smoke tests → `up`.
3. Rollback = redeploy previous image tag; migrations are backward-compatible for one release, so no automatic down-migration.
4. Deploys authenticate via SSH key / OIDC to the host; **no FTP**, no disabled TLS verification.

Required checks before merge: all of the above green + 1 review. Branch protection on `main`; secrets only in GitHub Environments.

## 6. Environment variables

Names only; values never committed. Each app ships a `.env.example` (committed). Validated at boot (Laravel: `config` assertions in a service provider; Next: Zod schema in `src/env.ts` that throws on startup).

### apps/api (Laravel)

| Variable | Purpose |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG` (false outside local), `APP_URL`, `APP_KEY`, `APP_PREVIOUS_KEYS` | core |
| `FRONTEND_WEB_URL` | CORS allow-list, mail links, Sanctum stateful domains |
| `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`, `SESSION_LIFETIME` | cookie auth |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSL_CA`, `DB_MIGRATOR_USERNAME`, `DB_MIGRATOR_PASSWORD` | MySQL |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_TLS` | Redis |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `redis` in prod; `database`/`file` fallbacks |
| `FILESYSTEM_PUBLIC_DISK`, `FILESYSTEM_PRIVATE_DISK`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET_PUBLIC`, `AWS_BUCKET_PRIVATE`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`, `MEDIA_PUBLIC_URL` | storage (R2 = S3-compatible) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | mail |
| `SMS_PROVIDER`, `SMS_API_KEY` | later |
| `WEB_REVALIDATE_URL`, `WEB_REVALIDATE_SECRET` | cache revalidation webhook |
| `IP_HASH_SECRET` | HMAC for IP hashing |
| `TURNSTILE_SECRET_KEY` | bot protection |
| `HIBP_ENABLED` | breached-password check |
| `SENTRY_LARAVEL_DSN`, `LOG_CHANNEL`, `LOG_LEVEL` | observability |

### apps/web & apps/admin (Next.js)

| Variable | Exposure | Purpose |
| --- | --- | --- |
| `NEXT_PUBLIC_SITE_URL` | public | canonical URL (already used by `site.ts`) |
| `NEXT_PUBLIC_API_URL` | public | API base for browser calls |
| `API_INTERNAL_URL` | server only | API base for server-side fetch (private network) |
| `REVALIDATE_SECRET` | server only | verify Laravel revalidation webhook |
| `NEXT_PUBLIC_TURNSTILE_SITE_KEY` | public | bot widget |
| `NEXT_PUBLIC_SENTRY_DSN` / `SENTRY_AUTH_TOKEN` | public / CI | error tracking |

Rule: anything prefixed `NEXT_PUBLIC_` is public by definition — no secrets there.

## 7. Observability & operations

- Logs: JSON to stdout, shipped to a managed aggregator; retention 30 d (security logs 1 yr).
- Metrics/alerts: uptime probe on `/up` and web home; 5xx rate; p95 latency; queue depth/failed jobs (Horizon); MySQL connections/slow queries; disk; cert expiry; backup success.
- Backups: DB nightly dump + binlog PITR, object storage versioning, config in git; **restore drill before launch and quarterly**. RPO ≤ 15 min, RTO ≤ 4 h (initial targets).
- Runbooks in `docs/deployment/runbooks/`: deploy, rollback, restore, rotate secrets/`APP_KEY`, queue stuck, incident/breach.

## 8. Performance targets (validate with k6 before launch)

| Path | p95 | Sustained |
| --- | --- | --- |
| `/api/v1/verify` | < 150 ms | 50 rps (burst 200) |
| Public directory reads (cache hit at edge) | < 50 ms | CDN-bound |
| Public directory reads (origin) | < 250 ms | 100 rps |
| Authenticated `me/*` | < 300 ms | 30 rps |

## 9. Migration path from today (staged, each stage shippable)

- **Stage A (now):** unchanged static site on shared hosting. Fix FTPS verification when feasible. Nothing breaks while we build.
- **Stage B:** stand up staging infra (compose, CI). API deployed to staging only; `apps/web` moved into the monorepo; still exports statically for production.
- **Stage C:** production API + DB + Redis + storage live; `web` switches to Node (standalone) behind Cloudflare; PHP selfie twin and `src/app/api/selfie-session` removed; `STATIC_EXPORT` path deleted.
- **Stage D:** `admin` deployed on its own host; Cloudflare Access/IP restriction.
- DNS cut-over by Cloudflare record swap (low TTL) with the static site kept as a warm rollback target for one week.

## Card verification requirements (Phase 8)
`TRUSTED_PROXIES` must list the load balancer / Cloudflare ranges: card-verification rate limits and lockouts are keyed by client address. Do not log request bodies or full `/verify/*` URLs at the web server or CDN. See [VERIFICATION-SECURITY-REVIEW](../security/VERIFICATION-SECURITY-REVIEW.md) section 5.

## Admin panel (same domain, `/admin`)

The admin panel is part of the web app (`apps/web/src/app/admin`, code in `apps/web/src/admin`) and ships in the same static export as the public site: **no Node server and no subdomain**. Pages are static; every page loads its data in the browser from the Laravel API at `/api/v1/admin/*` on the same origin. Laravel is the only backend: it signs the admin in, keeps the HttpOnly `cr_admin_session` cookie, enforces CSRF (double-submit XSRF token), idle timeout, rate limits and every permission.

How it fits the host:

- `public/.htaccess` serves `/admin/...` like any other exported page. Detail pages (`/admin/cards/<id>/`, customers, memberships, offers, partners) are served from one placeholder page per module (`.../_/index.html`), which reads the id from the address, like the public partner pages.
- `public/.htaccess` adds stricter headers for `/admin`: enforced same-origin-only CSP, `Cache-Control: no-store`, `X-Robots-Tag: noindex`, `Referrer-Policy: no-referrer`, camera/microphone off, COOP. Optional: uncomment the `Require ip` block to restrict the panel to known networks.
- CI (`deploy-frontend`) fails the deploy if the admin pages are missing from the export.
- Nothing admin-specific needs configuring on the host: no extra env vars, no Node.js app.

Local development: `npm run dev:all` starts the API and the web app; open `http://localhost:3000/admin`. In dev, Next proxies `/api/v1/*` to the API (`API_INTERNAL_URL`) so the browser stays same-origin, exactly as on the host.

Security notes: the admin pages hold no data and are public like any static file; access control is entirely the API session. There is no dev auth bypass. The session cookie is never readable by JavaScript.
