# ADR-0016: How authentication and authorization are implemented (Phase 3)

Status: Proposed. Implements ADR-0005 and ADR-0006 on top of ADR-0015.

## Context
Phase 3 delivers customer and admin authentication, RBAC, policies, rate limiting, CSRF/session security and audit. ADR-0005 named Laravel Sanctum cookie sessions; building it showed what is actually needed.

## Decision

**Core Laravel sessions, no Sanctum yet.** Sanctum's SPA mode is Laravel's session guard plus a CSRF-cookie route and a "stateful domains" check. We need two surfaces with separate cookies, so we use the framework's session, cookie-encryption and CSRF middleware directly and write our own CSRF endpoints (`GET /auth/csrf`, `GET /admin/auth/csrf`). Sanctum is added when personal access tokens are needed (mobile app, partner devices); nothing here blocks that.

**Two surfaces, decided by the URL path.** A global `SurfaceSession` middleware maps `/api/v1/admin/*` to the admin surface and everything else to the customer surface *before* any session middleware runs. It sets the cookie name (`cr_admin_session` / `cr_session`), the idle lifetime (30 / 120 min) and the default guard. Public endpoints (directory, contact) opt out of sessions entirely.

**Two guards over one table.** `customer` and `admin` are session guards using a `typed` user provider that only resolves users of its own `type`, that are `active`, and that have the matching profile row. Consequences: a customer id never resolves on the admin guard; suspending an account ends its sessions on its next request (no session cleanup job); an admin-type user without a profile cannot sign in.

**Login behaviour.** One `AttemptLogin` action for both surfaces: identical 401 `invalid_credentials` for wrong password, unknown email, suspended account and "right password, wrong surface", with equalised hashing work; session id regenerated on success; admin sessions never use remember-me and record an absolute start time (12 h cap enforced by `EnforceAdminSessionLifetime`). Passwords are argon2id (OWASP minimum parameters), 12-128 characters, breached-password check in production.

**Registration does not reveal accounts.** `POST /auth/register` returns the same `202` whether the email is new or already registered (the existing owner gets an "you already have an account" email). The new account is always an unverified active customer; `type`, `status`, verification and roles are never read from input (only `validated()` fields pass through; the `User` model also refuses to mass-assign them). Verification links are signed, expiring, identify the user by public id, and are bound to the email address by a hash. Forgot-password always answers `202`; reset tokens are single-use, hashed, expire in 60 minutes, and a reset ends other sessions. Only customers have a public reset flow.

**Sessions die when they should.** `AuthenticateSession` stores a password-hash fingerprint in the session: changing or resetting a password ends every other session of that user while the current one continues. Logout invalidates the session and rotates the CSRF token.

**CSRF.** Laravel's double-submit `XSRF-TOKEN` / `X-XSRF-TOKEN` check on both surfaces (subclassed only so tests can enforce it, since the framework skips it under test). Cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` (forced on in production).

**Authorization in three layers.** (1) Authentication middleware per surface. (2) `can:<ability>` route middleware: one Gate per permission, defined from the `Ability` enum; abilities exist only for *active admins* and are resolved from their roles on each request (nothing is cached across requests, so revoking a role takes effect immediately). (3) Policies for record-level rules (`UserPolicy`, `NotificationPolicy`) invoked in controllers. Route binding is scoped (`{customer}` only matches customers, `{adminUser}` only admins, `{notification}` starts from the signed-in user's rows), by **public id only**; wrong type, someone else's row and numeric ids are all 404.

**Privilege escalation rules** live in one action (`SyncAdminRoles`), used by every endpoint that changes roles, including admin creation: no self-service role changes; you may only add or remove a role whose permissions you hold; the last active Super Admin cannot lose the role. Each change is audited.

**Rate limiting** by named limiters keyed on identifier + IP and on IP alone (login 5/20 per minute, admin login 3/10, registration 5/hour, password flows 3/hour, verification 6/min, contact 5/hour, plus per-user limiters for sensitive and admin endpoints). All values come from `config/security.php`.

**Audit and security events.** `AuditLogger` records admin mutations (who, what, which entity by public id, changed fields only, request id, hashed IP) and drops any key that looks like a secret. `AuthEventRecorder` records login/logout/password events with hashed IP, user agent and attempted identifier. Passwords, tokens and raw IPs are never stored.

**Production safety.** `ProductionGuard` refuses to boot a production web process with debug on, no app key, insecure/non-HttpOnly cookies, wildcard or non-HTTPS CORS origins, or no hash key.

## Known gaps (explicit, tracked)
- **Admin MFA update (Phase 1 hardening):** the existing encrypted `admin_profiles.mfa_*` columns now back TOTP enrollment and login challenge. Password login creates a pending admin session; `admin.mfa` middleware blocks all privileged routes until a valid TOTP or one-time recovery code completes the session. Recovery-code hashes are encrypted at rest. A verified manager can reset another admin's MFA after password re-entry; the reset increments `mfa_version` and invalidates that admin's prior MFA sessions. Deployment still requires migrations and an end-to-end smoke test.
- Customer email verification is available but not yet required by any endpoint (the `verified` middleware exists and is tested); Membership phases will apply it.
- CSP on the Next.js apps is report-only until checked in a browser.
- No account lockout beyond rate limiting; no "new device" notification; no session listing UI.

## Alternatives
- Sanctum now: adds a package and a stateful-domain model that cannot express two cookie surfaces; revisit for tokens.
- JWT access tokens: rejected in ADR-0005 (XSS exfiltration, revocation).
- Spatie permissions: replaced by our own tables in ADR-0015.

## Consequences
+ Small, framework-native, fully tested; every rule above has a test.
- Tests need a persistent, clock-aware session driver (`apc` over an array cache) and a small cookie-carrying helper; documented in `tests/Concerns/InteractsWithSecurity.php`.
- Per-request ability resolution costs one indexed query per authorised admin request; cache with explicit invalidation if it ever matters.
