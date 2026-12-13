# Ceylon Rewards — Security Architecture

Status: Phase 0 design; **implemented in Phase 3** (see the table below). Principle: the backend is authoritative; every frontend input is hostile; deny by default.

## Implementation status (Phase 3)

How each part of this document maps to code. Decisions and rationale: [ADR-0015](../decisions/ADR-0015-single-users-table-with-enforced-types.md), [ADR-0016](../decisions/ADR-0016-authentication-implementation.md). Every row has automated tests in `apps/api/tests/Feature/Security`.

| Area | Status | Where |
| --- | --- | --- |
| Customer register / login / logout / verify email / forgot + reset password | Done | `app/Modules/Identity` |
| Admin login / logout / password change, separate cookie + guard | Done | `app/Modules/Access`, `SurfaceSession` |
| Admin MFA (TOTP) | Implemented in Phase 1 hardening; deployment needs the new migration and end-to-end smoke test | `Access/Services/Totp`, `AdminMfaController`, `RequireAdminMfa`, `admin_profiles.mfa_*` |
| RBAC: roles, permissions, role_permissions, user_roles; 33 granular abilities | Done | `Access\Enums\Ability`, `ReferenceDataSeeder` |
| Gates per ability, policies, scoped route binding by public id | Done | `SecurityServiceProvider`, `UserPolicy`, `NotificationPolicy` |
| Privilege-escalation rules (no self change, hold-what-you-grant, last Super Admin) | Done | `SyncAdminRoles` |
| IDOR/BOLA: no numeric ids, ownership-scoped queries, 404 for "not yours" | Done | route bindings, `InboxController`, `ProfileController` |
| Form Requests everywhere; mass-assignment guards on models | Done | `*/Http/Requests`, `$fillable` + `ModelContractTest` |
| Rate limits (login, admin login, register, password, verification, contact, sensitive, admin, global) | Done | `Shared\Http\RateLimiters`, `config/security.php` |
| CSRF (double-submit), HttpOnly/SameSite/Secure cookies, session fixation, absolute admin lifetime | Done | `VerifyCsrfToken`, `AttemptLogin`, `EnforceAdminSessionLifetime` |
| Password reset/change ends other sessions | Done | `AuthenticateSession`, `ChangePassword` |
| Security headers on the API (CSP `default-src 'none'`, nosniff, frame, referrer, permissions, HSTS, no-store on session responses) | Done | `SecurityHeaders`, `NoStore`, `ProblemRenderer` |
| Security headers on the Next.js apps and the Apache static deploy | Done; **CSP is report-only** until browser-verified | `apps/*/next.config.ts`, `apps/web/public/.htaccess` |
| CORS: exact origins, credentials, no wildcard; production guard | Done | `config/cors.php`, `ProductionGuard` |
| Audit trail (admin changes) + authentication events, no secrets, hashed IPs | Done | `AuditLogger`, `AuthEventRecorder` |
| Partner-staff identity, rotating NFC tags, GeoIP/anomaly alerts | Later phases | |


---

## 1. Assets and threat model (short)

| Asset | Threat | Primary controls |
| --- | --- | --- |
| Customer PII, selfies | Leak, IDOR, over-retention | Private storage, signed URLs, policies, minimization, retention jobs |
| Card credentials (QR/NFC) | Guessing, scraping, cloning, replay | 128-bit random token, hashed at rest, rate limits, block/replace, (future) NTAG 424 DNA |
| Admin accounts | Credential stuffing, privilege escalation | Separate guard/table/host, MFA, permissions, audit, short sessions |
| Verification endpoint | Enumeration, DoS, member tracking | Opaque tokens, constant-shape responses, tiered rate limits, minimal data returned |
| Partner/offer data integrity | Unauthorized edits | Permissions + policies, audit log, soft delete |
| Infrastructure secrets | Leak via repo/CI | Env/secret store only, scanning, least-privilege keys |

Out of scope for v1: card-present fraud by a colluding partner (mitigated later by redemption records and anomaly reports).

## 2. Authentication

Two identity systems; never merged. (ADR-0005)

| | Customer | Admin | Partner staff (later) |
| --- | --- | --- | --- |
| Table / guard | `customers` / `customer` | `admin_users` / `admin` | `partner_users` / `partner` |
| Mechanism | Sanctum stateful cookie session | Sanctum stateful cookie session | Sanctum tokens or cookie, decided at that phase |
| Cookie | `cr_session` | `cr_admin_session` (different name, `__Host-` prefix where host-only) | separate |
| Idle / absolute | 2 h / 30 d with "remember me" | **30 min / 12 h**, no remember-me | TBD |
| MFA | Optional TOTP (later) | **Mandatory TOTP** + recovery codes | TBD |
| Host | `api.<domain>` serves all; cookie `SameSite=Lax`, `Secure`, `HttpOnly` | same API, different route group `/api/v1/admin` + CORS origin | |

- Passwords: argon2id (Laravel `hashing.driver=argon2id`), min length 12, breached-password check (HIBP k-anonymity) on set/change, no composition rules theatre, `Password::defaults()` centrally.
- Login throttling: per (identifier + IP) and per IP; exponential lockout window; generic error ("credentials do not match"), identical timing path for unknown user (dummy hash verify).
- Email verification required before a membership can activate. Password reset: single-use, hashed token, 60 min TTL, invalidates all sessions, no user enumeration in response.
- Session fixation: regenerate session id on login; invalidate on password/MFA change; "log out everywhere" supported.
- Same-site requirement: web, admin and api must share one registrable domain (Open Question Q2) for cookie SPA auth. CSRF: Sanctum `/sanctum/csrf-cookie` + `X-XSRF-TOKEN` double submit for every state-changing request.
- Tokens (personal access tokens) are for future non-browser clients only: abilities scoped, expiry set, stored hashed (Sanctum default), never in `localStorage`.

## 3. Authorization

Authentication says *who*; authorization says *what*. Never mixed in one middleware. (ADR-0006)

1. **Gate 1 — route:** `auth:admin` / `auth:customer` middleware (identity only).
2. **Gate 2 — capability (admin):** permission check, `can:partners.update`. Roles are bundles of permissions; code checks **permissions, never role names**.
3. **Gate 3 — record:** Policy (`$this->authorize('update', $partner)`) in every FormRequest::authorize() or controller. For customers this is ownership (`card.membership.customer_id == auth id`).
4. **Query scoping:** customer-facing queries are scoped from the authenticated customer (`$customer->memberships()`), never `Model::find($idFromRequest)`. This kills BOLA by construction.

Baseline matrix (permissions are `resource.action`):

| Capability | Super Admin | Admin | Content Manager |
| --- | :-: | :-: | :-: |
| Manage admin users, roles, permissions | ✔ | | |
| Customers, memberships, cards (view/manage) | ✔ | ✔ | |
| Partners, offers, agreements | ✔ | ✔ | view only |
| Banners, CMS, FAQs, media library | ✔ | ✔ | ✔ |
| Reports, verification logs | ✔ | ✔ | |
| Audit logs | ✔ | read | |
| Settings | ✔ | | |

Rules: last Super Admin cannot be removed/demoted; an admin cannot grant permissions they do not hold; privilege changes are audited and require re-authentication (password or TOTP step-up).

## 4. Input handling & injection

- **SQL injection:** Eloquent/Query Builder with bindings only. `DB::raw`/`whereRaw` banned unless bindings are used (Larastan/PHPCS rule + architecture test). Sorting/filtering columns come from allow-lists.
- **Mass assignment:** every model declares `$fillable` explicitly; `$guarded = []` forbidden (arch test). Actions receive validated DTOs from `$request->validated()`, never `$request->all()`.
- **Validation:** FormRequests for every write; unknown fields ignored/stripped; strict types and max lengths mirroring column limits.
- **XSS:** React escapes by default; `dangerouslySetInnerHTML` banned except JSON-LD from our own serializer (existing `JsonLd.tsx`) and CMS HTML rendered from **server-sanitized** markdown (HTMLPurifier allow-list). Strict CSP (below). User-supplied URLs validated to `https:`/`mailto:`/`tel:` only.
- **CSRF:** cookie-auth routes protected as above; token-auth routes exempt by design; CORS allow-list of exact origins, `supports_credentials` only for them.
- **SSRF / open redirect:** server never fetches user-supplied URLs; redirect targets are allow-listed relative paths.
- **File uploads (§6).**
- **Output / information leakage:** API Resources are the only serializer (explicit fields; `$hidden` as defense in depth). `APP_DEBUG=false` in non-local; generic 500 body with `request_id`; 404 (not 403) for records the caller may not know exist; no stack traces, SQL, or internal ids (bigint) in responses.

## 5. Rate limiting & abuse

Layered: Cloudflare WAF/rate rules → Laravel limiters (Redis) → per-account lockouts.

| Limiter | Key | Starting limit (tune with data) |
| --- | --- | --- |
| `auth.login` | email+IP / IP | 5/min per pair, 20/min per IP |
| `auth.register`, `auth.forgot` | IP / email | 5/h, 3/h |
| `verify` | IP / partner device | 30/min per IP; 5 consecutive `not_found` from one IP → 15 min block + alert |
| `public.search` | IP | 120/min |
| `uploads` | customer | 10/h |
| `admin` | admin id | 600/min |
| global | IP | 300/min |

Responses: `429` + `Retry-After`. Bot protection (Cloudflare Turnstile) on register/login/forgot/contact/partner-enquiry forms.

## 6. File upload security

(ADR-0007) Allow-list MIME **by content sniffing** (finfo) not extension/`Content-Type`; images: jpeg/png/webp only (no SVG from users — admin-uploaded SVG icons are committed, not uploaded); documents: PDF only for agreements (admin only). Max size per type (images 5 MB, PDFs 10 MB) enforced at web server and in validation; max dimensions; **re-encode images** (GD/Imagick) to drop EXIF/GPS and polyglot payloads; random server keys; never serve uploads from the app origin with executable handlers; `Content-Disposition`/`X-Content-Type-Options: nosniff`; private files via short-lived signed URLs (≤ 5 min); optional ClamAV scan job for documents; per-user quotas. Selfies are accepted only through the authenticated registration flow, not an anonymous hand-off token (ADR-0013).

## 7. Verification endpoint hardening

- `POST /api/v1/verify` (body token, not URL, so tokens never land in access logs/Referer; the QR deep-link is `https://<domain>/v#<token>`: the token sits in the URL *fragment*, which browsers never send to servers, CDNs or access logs; the page reads it, POSTs it and clears it from history).
- Credential: ≥128-bit CSPRNG; lookup by `SHA-256(token)` → equal-time; no timing/format oracle: malformed, unknown and inactive all return the same public shape to unauthenticated callers (`{valid:false}`); only the internal log distinguishes reasons.
- Unauthenticated (v1) response contains the **minimum**: valid flag, plan name, discount-relevant status, first name + masked surname, photo only if the customer consented. Never email/phone/DOB/ids.
- Every attempt (incl. failures) logged (hashed IP). Alerts on enumeration patterns and on a single card verified at many locations in a short window.
- Blocked/replaced/revoked cards fail immediately (no cache longer than 10 s on the verification path).
- NFC: tag carries the same opaque URL; UID alone never authenticates. Cloneable-static risk accepted for v1, documented; NTAG 424 DNA (per-tap signed counter) is the hardening path (ADR-0008).

## 8. Browser & transport security

- HTTPS only (Cloudflare "Full (strict)"), HSTS 1 year + includeSubDomains after staging soak, TLS ≥ 1.2.
- Headers on both Next apps (via `next.config` `headers()` / `proxy.ts`) and API: `Content-Security-Policy` (nonce-based, no `unsafe-inline` scripts; `connect-src` = API origin; `worker-src`/`wasm-unsafe-eval` only on the registration page that needs MediaPipe), `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera only on registration/selfie routes), `frame-ancestors 'none'` (+ `X-Frame-Options: DENY`), COOP/CORP as applicable.
- Admin host additionally: `noindex`, no third-party scripts, optional Cloudflare Access / IP allow-list.
- Cookies: `Secure; HttpOnly; SameSite=Lax`; admin `__Host-` prefix when host-only is feasible.

## 9. Secrets, config, supply chain

- No secrets in git; `.env*` gitignored (already); `.env.example` per app documents variables (names only). Prod secrets in the host's secret store / GitHub Environments. `APP_KEY` rotation procedure documented; encrypted columns use `Crypt` with `APP_PREVIOUS_KEYS`.
- CI: `composer audit`, `npm audit`, dependency review, secret scanning (gitleaks), Larastan, ESLint security rules, Dependabot weekly.
- Lockfiles committed; `npm ci`/`composer install --no-dev --prefer-dist` in builds.
- **Existing issue to fix in Phase 1:** deploy workflow runs FTPS with `ssl:verify-certificate no`. Replace with SSH/rsync or a verified-cert endpoint; never transmit credentials over an unverified channel.

## 10. Database & infrastructure

- App DB user has DML only; `audit_logs`/`verification_logs` are INSERT+SELECT (tamper resistance); migrations run as a separate user. MySQL not publicly reachable (private network/SSH tunnel). TLS for DB and Redis connections when off-host.
- Redis: password + private network; separate logical DBs for cache/session/queue; no sensitive data in cache keys.
- Principle of least privilege for S3/R2 keys: app key can only access its buckets; public bucket is read-only via CDN; private bucket has no public access.
- Containers run as non-root, read-only FS where possible, no secrets in images.

## 11. Logging, audit, monitoring

- **Audit log** (business-significant, tamper-resistant, queryable): admin CRUD, permission/role changes, login/MFA events, membership & card state changes, exports, config changes. Records actor, action, subject, before/after, request id, hashed IP.
- **Application logs** (JSON, to stdout → aggregator): request id on every line; **never** log passwords, tokens, card credentials, selfie data, full PII.
- **Verification logs** are a separate domain table (DB doc), not mixed with audit.
- IP handling: store `HMAC(ip, secret)` for abuse analytics; raw IP only in short-lived infra/WAF logs (retention ≤ 30 d).
- Alerts: login-failure spikes, 429 spikes, verification `not_found` spikes, queue backlog/failed jobs, 5xx rate, cert expiry, backup failure. Error tracking (Sentry or similar) with PII scrubbing.

## 12. Privacy & compliance (Sri Lanka PDPA No. 9 of 2022 — confirm with counsel)

Lawful basis + explicit consent for marketing and for photo/biometric-adjacent processing with versioned consent text (`customer_profiles.consent_version`), purpose limitation, minimization (no NIC by default), retention schedule (DB doc §8), data-subject export/erasure procedures, breach-response runbook, processor agreements (Cloudflare, email/SMS vendors, storage). Payment card data is never stored (tokenized provider only — future).

## 13. Security testing & process

- Authorization matrix tests per endpoint (anonymous, other customer, customer vs admin, each admin role).
- Architecture tests for banned patterns (`$guarded = []`, raw SQL, `dd`, `env()` outside config).
- OWASP ASVS L2 as the checklist; ZAP baseline on staging; manual pen-test before launch; threat-model refresh when Payments starts.
- Security-impacting changes require ADR + review by a second person.

## 14. Known gaps accepted for v1 (tracked)

Static NFC UID cloning; no partner-staff identity at launch (public minimal verify); client-side face check is advisory only; email-only 2FA not offered (TOTP only).
