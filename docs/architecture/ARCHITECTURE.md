# Ceylon Rewards — Architecture

Status: Phase 0 (proposal for approval). Nothing in this document is implemented yet.
Related: [DATABASE](../database/DATABASE-ARCHITECTURE.md) · [SECURITY](../security/SECURITY-ARCHITECTURE.md) · [API](../api/API-ARCHITECTURE.md) · [DEPLOYMENT](../deployment/DEPLOYMENT-ARCHITECTURE.md) · [CODING STANDARDS](CODING-STANDARDS.md) · [ADRs](../decisions/README.md) · [Self-review](ARCHITECTURE-SELF-REVIEW.md)

---

## 1. Repository audit (what exists today)

| Area | Finding |
| --- | --- |
| Layout | Single Next.js app at repo root (`src/app`, `src/components`, `src/lib`). No `apps/`, `packages/`, Laravel or DB. |
| Framework | Next.js **16.3.8**, React 19.2.8, TypeScript 5, Tailwind CSS 4 (`@tailwindcss/postcss`), App Router, `src/` dir. |
| UI libs | `motion` 14 (the renamed Framer Motion successor), `lucide-react`, `qrcode`, `@mediapipe/tasks-vision`. |
| Data | All partner/category/site data is hard-coded in `src/lib/data/*.ts`. No API calls except the selfie hand-off. |
| Pages | Marketing + directory: home, about, membership, offers, partners (+`[slug]`), categories (`[slug]`), register, register/selfie, become-a-partner, contact, privacy, terms. |
| Selfie flow | Laptop creates a session, phone uploads a JPEG (base64 data URL) via QR, laptop polls. Next route handlers use an **in-memory Map** (`src/lib/selfie-store.ts`). Production uses a **PHP twin** (`public/api/selfie-session.php`) writing to the OS temp dir, wired by `.htaccess`. Face check runs **client-side** (MediaPipe, WASM/models committed under `public/mediapipe`). |
| Deploy | GitHub Actions: lint + `tsc` + `npm audit`, then `rm -rf src/app/api`, `STATIC_EXPORT=1 next build` (`output: "export"`), then FTPS mirror to Apache shared hosting. TLS verification is disabled for the FTPS step. |
| Not present | Auth, DB, API, tests, Docker, env documentation, `.env.example`. |

### Conflicts and gaps with the target architecture

1. **Static export vs. dynamic data.** A static export cannot render API-driven partner pages, authenticated account pages or `proxy.ts`. The current deploy model (FTP to Apache, no Node) is incompatible with the target stack. → [ADR-0009](../decisions/ADR-0009-web-rendering-and-hosting.md).
2. **Shared hosting vs. Redis/queues/Laravel.** Shared Apache hosting typically cannot run queue workers, Redis or a long-lived Laravel scheduler. Hosting must change for the API (see DEPLOYMENT). **Needs an owner decision** (Open Question Q1).
3. **Selfie hand-off exists twice** (Node in-memory + PHP temp files), neither production-grade (no rate limit, base64 JPEG in a JSON body, not tied to a customer, lost on restart). Replaced by a Laravel `Registration` flow backed by object storage (ADR-0013).
4. **Client-side-only face check** is a UX aid, not a control. Backend must remain authoritative (ADR-0013).
5. **Framer Motion naming.** Blueprint says Framer Motion; repo uses its successor package `motion`. Keep `motion`; it is the same library.
6. **Frontend data layer is static TypeScript.** `Partner`/`Category` types become generated API types (ADR-0011); `src/lib/data/*` becomes fixtures for tests/storybook only.
7. **Root-level package named `site`**, `.github` workflow assumes repo root. Both change when the app moves to `apps/web`.
8. **Next.js 16 differences** (per `node_modules/next/dist/docs`): `middleware.ts` is now `proxy.ts`; Cache Components (`use cache`) is the caching model; `next typegen` generates route types. All frontend work must read the bundled docs first (AGENTS.md).

---

## 2. Target system

```
                      Cloudflare (DNS, TLS, WAF, rate limit, CDN, R2 later)
                           │                │                 │
              ceylonrewards.lk       admin.ceylonrewards.lk    api.ceylonrewards.lk
                           │                │                 │
                   ┌───────▼──────┐  ┌──────▼───────┐  ┌──────▼──────────────────────┐
                   │ apps/web     │  │ apps/admin   │  │ apps/api (Laravel, PHP-FPM) │
                   │ Next.js      │  │ Next.js      │  │ modular monolith, /api/v1   │
                   │ customers    │  │ staff        │  └──┬──────┬──────┬──────┬─────┘
                   └──────┬───────┘  └──────┬───────┘     │      │      │      │
                          └── HTTPS REST ───┴─────────────┘      │      │      │
                                                          MySQL 8  Redis  Object   Queue
                                                          (source  cache/ storage  workers +
                                                          of truth) limits (S3/R2)  scheduler
```

- Three deployables, one database, one backend codebase. **No microservices.**
- The two Next.js apps are pure clients of the API. They contain **no business rules** and never touch MySQL.
- Laravel owns all state, rules, auth, authorization, verification and audit.

### Application boundaries

| App | Audience | Responsibility | Never does |
| --- | --- | --- | --- |
| `apps/web` | Public, customers, partner staff scanning | Marketing, directory, search, registration/login, account, card display, public verification landing | Authorization decisions, direct DB/storage access |
| `apps/admin` | Super Admin, Admin, Content Manager | CRUD for every domain, reports, CMS, logs | Anything customers can reach; shares no routes/cookies with `web` |
| `apps/api` | Both frontends, later mobile/partner devices | Domain logic, persistence, auth, files, queues | Rendering HTML (except mail) |

### Proposed repository structure (refined from the blueprint)

```
ceylon-rewards/
  apps/
    web/                  # today's root app, moved here in Phase 1 (git mv, history kept)
    admin/                # created in the first admin phase, not before (YAGNI)
    api/                  # Laravel
  packages/
    config/               # shared eslint, tsconfig, prettier, tailwind tokens   (create in Phase 1)
    types/                # GENERATED from OpenAPI — never hand-edited           (create when API has endpoints)
    ui/                   # created only when admin needs components web already has
  docs/
    architecture/ database/ api/ security/ deployment/ decisions/
  infrastructure/         # docker-compose, nginx/php-fpm configs, cloudflare notes, backup scripts
  .github/workflows/      # one workflow per app, path-filtered
  package.json            # npm workspaces (apps/web, apps/admin, packages/*) — apps/api is PHP, outside npm
```

Deviations from the blueprint, with reasons:

- **npm workspaces, no Turborepo/pnpm yet.** The repo already uses npm + `package-lock.json` and CI uses `npm ci`. Two Next apps do not justify a build orchestrator. Revisit when CI exceeds ~10 min. (ADR-0002)
- **`packages/ui` and `packages/types` are created lazily.** An empty shared package is cost without value. `types` is generated, so it needs an API first; `ui` needs a second consumer.
- **`apps/admin` is deferred** until its first feature phase; the layout reserves the slot.

---

## 3. Backend: modular monolith

Laravel (latest stable major at Phase 1 start — pin and record in ADR; PHP ≥ 8.3, MySQL 8.x) organized **by domain, not by technical layer**.

```
apps/api/
  app/
    Modules/
      <Module>/
        Actions/            # one business operation per class (invokable), transactional
        Models/             # Eloquent; relationships + scopes only, no workflows
        Enums/ DTOs/        # backed enums for statuses; readonly data objects across module borders
        Policies/
        Events/ Listeners/ Jobs/
        Http/
          Controllers/      # thin: validate → authorize → call Action → return Resource
          Requests/         # FormRequests: validation + authorize()
          Resources/        # API Resources: the ONLY serialization path
        routes.php          # module routes, loaded by the module's service provider
        <Module>ServiceProvider.php
    Shared/                 # cross-cutting: ApiResponse, Problem exceptions, Ulid trait, Money, Pagination, AuditContext
  database/migrations/      # single ordered stream; table prefix by domain in names, not folders
  tests/{Unit,Feature,Architecture}/
```

Rules that keep it a *modular* monolith instead of a ball of mud:

1. A module talks to another module only through its **public surface**: Actions, DTOs, Events, or an interface in `Contracts/`. No reaching into another module's Models for writes. Reads of another module's Eloquent relations are allowed only where a real FK exists and must be eager-loaded.
2. Cross-module side effects use **domain events** (`MembershipActivated` → card issuance listener, notification listener, audit listener).
3. An **architecture test** (Pest `arch()` or Deptrac) fails CI on forbidden cross-module imports and on `DB::`/`Model::` use inside controllers.
4. Controllers contain no business logic. Actions own transactions (`DB::transaction`) and call `Gate`/policies where rule-based.

### Domain modules

| Module | Owns | Phase need |
| --- | --- | --- |
| **Identity** | Customer registration, login, password reset, email/phone verification, customer profile, selfie photo | Core |
| **Access** | Admin users, roles, permissions, MFA, admin sessions | Core |
| **Membership** | Plans, memberships, lifecycle (pending → active → expired/suspended/cancelled), renewals | Core |
| **Cards** | Card issuance, numbers, secret credentials, status, QR/NFC payloads, replacement | Core |
| **Verification** | Verify endpoint, result codes, verification logs, abuse limits | Core |
| **Partners** | Partners, locations, hours, contacts, tags, districts | Core |
| **Catalog** | Categories (and later search indexing) | Core (tiny) |
| **Offers** | Discounts, special offers, terms, promotional banners | Core |
| **Agreements** | Partner agreements, versions, documents, validity windows | Core |
| **Content** | CMS pages, FAQs, site settings | Later |
| **Media** | Upload pipeline, media metadata, signed URLs, disks | Core |
| **Notifications** | Email/SMS templates, dispatch, preferences, delivery log | Later |
| **Audit** | Audit log writer + reader (admin actions, security events) | Core (from day one) |
| **Reporting** | Read-only aggregate queries, exports | Later |
| **Payments** | Payment intents, provider adapters, invoices | **Future** — only an interface and a `payments` placeholder in docs; no tables yet |

`Shared` is for mechanical helpers only; if a class knows a business term, it belongs in a module.

---

## 4. Frontend architecture (`apps/web`, `apps/admin`)

- **App Router, TypeScript strict, Tailwind 4, `motion`, `lucide-react`** (as in repo).
- **Server Components by default**; Client Components only for interactivity (forms, scanner, motion).
- **Data access** through one typed API client per app (`src/lib/api/`): wraps `fetch`, base URL from env, attaches cookies (`credentials: "include"`) for auth'd calls, maps RFC 9457 errors to a typed `ApiError`. Types come from `packages/types` (generated). No `fetch("/api/...")` scattered in components.
- **Public, cacheable pages** (home, directory, partner profile, categories, offers, CMS) fetch on the server with Next caching/tags; the API sends `Cache-Control`/`ETag`; admin edits trigger revalidation via a signed webhook from Laravel → Next (`revalidateTag`).
- **Authenticated pages** (account, card) are dynamic, no shared caching.
- **Route protection**: `proxy.ts` may do *optimistic* redirects only (is there a session cookie?). The real check is the API's 401/403. Never treat the frontend as an authorization layer.
- **Admin app** is a separate deployable with its own cookie name, CSP and host; no code is shared with `web` except `packages/*`.
- Migration of current code: `git mv` root app → `apps/web`, keep `src/` layout, swap `src/lib/data/*` for API calls page by page behind the same component props.

---

## 5. Authentication & authorization (summary)

Details in [SECURITY](../security/SECURITY-ARCHITECTURE.md), [ADR-0005](../decisions/ADR-0005-authentication.md), [ADR-0006](../decisions/ADR-0006-authorization.md).

- **Two identities, two tables, two guards:** `customers` (guard `customer`) and `admin_users` (guard `admin`). Never one `users` table with a role flag — a customer account can never accidentally become privileged.
- **Authentication** = Sanctum stateful cookie sessions for the first-party SPAs; Sanctum personal access tokens reserved for future mobile/partner devices.
- **Authorization** = spatie/laravel-permission **on the admin guard only** (roles: Super Admin, Admin, Content Manager; permissions like `partners.update`) + Laravel Policies for record-level rules. Customers have no roles; they own records, enforced by policies (`$card->membership->customer_id === $customer->id`).
- Admin requires MFA (TOTP). Super Admin is the only role that manages roles/permissions.

## 6. Storage

Details in [ADR-0007](../decisions/ADR-0007-media-storage.md).

- Laravel Filesystem disks: `public_media` (logos, banners, covers — CDN-cacheable) and `private_media` (selfies, agreement PDFs — signed temporary URLs only). `local` in dev; S3-compatible (Cloudflare R2/Spaces/MinIO) later via config only.
- DB holds `media` metadata rows (disk, key, mime, size, checksum, dimensions, owner, visibility). Never blobs.
- Server-generated object keys (`{ulid}.{ext}`), never user filenames. Re-encode images (strip EXIF), validate by content sniffing, size/dimension limits, no SVG upload from users.

## 7. Cache, queues, scheduler

| Concern | Choice | Notes |
| --- | --- | --- |
| Cache | Redis (`CACHE_STORE=redis`); fallback `database` | Tag-free keys with explicit TTL; cache public directory reads and reference data. Never cache per-user authorization decisions across requests. |
| Rate limiting | Laravel `RateLimiter` on Redis; Cloudflare WAF in front | Named limiters: `auth`, `verify`, `public-search`, `uploads`, `admin`. |
| Sessions | Redis (`SESSION_DRIVER=redis`); fallback `database` | Separate cookie name per surface. |
| Queues | Redis + Horizon (prod); `database`/`sync` in dev | Queues: `critical` (verification side-effects, auth mail), `default`, `low` (reports, exports, thumbnails). All jobs idempotent, `tries`/`backoff` set. |
| Scheduler | `schedule:run` each minute | Membership expiry sweep, card expiry, session/selfie temp cleanup, report pre-aggregation, audit retention. |
| Verification log writes | Queued (`critical`) with synchronous fallback | Log write must not add latency or fail a legitimate scan. |

## 8. Testing strategy

| Layer | Tooling | What |
| --- | --- | --- |
| API unit | Pest/PHPUnit | Actions, enums, money, status transitions |
| API feature | Pest + MySQL (not SQLite) in CI | Every endpoint: auth, **authorization matrix (IDOR/BOLA cases)**, validation, response shape |
| Architecture | Pest `arch()` / Deptrac | Module boundaries, no logic in controllers, no `$guarded = []` |
| Contract | OpenAPI generated from code (Scramble/Scribe) and diffed in CI | Breaking change in `/v1` fails the build; regenerates `packages/types` |
| Web unit/component | Vitest + Testing Library | Utilities, forms, API client |
| Web E2E | Playwright against docker-compose stack | Register → login → card; partner verify; admin CRUD smoke |
| Security | `composer audit`, `npm audit`, Larastan level 8+, secret scanning, OWASP ZAP baseline on staging | CI gates (audit non-blocking for transitive-without-fix, as today) |
| Load | k6 on `/verify` and directory reads before launch | Targets in DEPLOYMENT doc |

Coverage target: critical Actions and every authorization rule 100% branch-covered; no global percentage gate.

## 9. Scalability path

50 partners → thousands needs only: indexes (see DB doc), pagination everywhere, Redis cache on public reads, queued writes for logs, read replica for Reporting (config-only), monthly partitioning of `verification_logs`, search via MySQL FULLTEXT first and Meilisearch/OpenSearch only if needed. A module can be extracted to a service later because its boundary is already enforced; we do not pre-pay for that.

## 10. Phase roadmap (proposed, each needs approval)

0. Architecture (this) → 1. Monorepo scaffold, Laravel skeleton, CI, docker-compose, `apps/web` move → 2. Identity + Access + Audit foundations → 3. Partners/Catalog/Offers/Media + admin CRUD + web directory on real API → 4. Membership + Cards + Verification → 5. Agreements, CMS, Notifications → 6. Reports, hardening, load/security testing → 7. Payments.

## 11. Open questions (need owner answers before Phase 1)

- **Q1 Hosting:** Is the current shared hosting kept for the API, or do we move to a VPS/container host? (Recommendation: VPS + Docker, Cloudflare in front — see DEPLOYMENT.)
- **Q2 Domains:** `ceylonrewards.com` (in `site.ts`) vs `ceylonrewards.lk` (in contact email). Cookie scoping depends on a single registrable domain.
- **Q3 Partner staff:** do partners log in to verify cards (partner portal) or is verification a public scan page? (Recommendation: public scan returns minimal data; partner staff accounts in a later phase.)
- **Q4 Membership rules:** one active membership per customer? Card per membership or per customer? Price/payment at launch or manual issuance?
- **Q5 Selfie purpose:** identity check, or card photo? Drives retention and consent text (Sri Lanka PDPA No. 9 of 2022).
- **Q6 Languages:** English only, or Sinhala/Tamil? Affects schema (translation tables) — better decided now.
