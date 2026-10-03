# ADR-0005: Separate identities and guards; Sanctum cookie sessions; mandatory admin MFA

Status: Proposed

## Context
Customers and staff have different risk profiles. A shared `users` table with roles makes privilege escalation a data bug. First-party SPAs on the same registrable domain can use HttpOnly cookies, avoiding token storage in JS.

## Decision
- Tables/guards: `customers` (`customer`), `admin_users` (`admin`), later `partner_users` (`partner`). Different models, providers, cookies, session lifetimes, login routes.
- Browser clients use Laravel Sanctum stateful cookie authentication with CSRF protection; `web`, `admin`, `api` share one registrable domain.
- Admin: mandatory TOTP MFA + recovery codes, 30 min idle / 12 h absolute, no remember-me, step-up re-auth for privilege changes.
- Passwords: argon2id, ≥12 chars, breached-password check, throttled login with generic errors.
- Sanctum personal access tokens reserved for future non-browser clients (scoped abilities, expiry).

## Alternatives
- JWT in localStorage: XSS-exfiltratable, revocation hard. Rejected.
- Next.js BFF holding tokens in cookies: viable and removes same-domain constraint, but forces `web` off static hosting and adds a second auth layer; revisit if domains cannot be unified (Q2).
- Passport/OAuth server: unnecessary until third-party clients exist.
- Single guard with roles: rejected above.

## Consequences
+ No tokens in JS; clean separation; strong admin posture.
− Requires single registrable domain and correct CORS/cookie config in every environment (documented in DEPLOYMENT env table).
− Cookie auth needs CSRF bootstrap in the API client.
