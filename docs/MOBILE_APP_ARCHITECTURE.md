# Ceylon Rewards customer mobile app: architecture

Status: implemented (Phases 1 to 6 of [MOBILE_APP_IMPLEMENTATION_PLAN.md](MOBILE_APP_IMPLEMENTATION_PLAN.md)); not yet published to any store.
Code: `apps/mobile` (Flutter). Backend changes: `apps/api` (Identity, Organizations, Offers, Partners, Communication modules).
Related: [MOBILE_APP_FEATURE_SPECIFICATION.md](MOBILE_APP_FEATURE_SPECIFICATION.md), [MOBILE_API_REQUIREMENTS.md](MOBILE_API_REQUIREMENTS.md), [api/openapi-mobile.yaml](api/openapi-mobile.yaml).

## 1. What the repository audit found

| Area | Finding before this work | Consequence for the app |
| --- | --- | --- |
| Mobile app | None in the repository. | New Flutter app (`apps/mobile`), as the brief specifies when none exists. |
| Customer auth | Cookie sessions only (`customer` session guard, `cr_session` cookie, double-submit CSRF). Email + password (`POST /auth/login`) and phone + SMS code (`/auth/otp/*`). ADR-0016: "Sanctum is added when personal access tokens are needed (mobile app)". | A native app cannot use the browser cookie + XSRF model well. **Added bearer tokens** for customers (section 3). Both existing sign-in methods are reused. |
| Registration | `POST /auth/register` exists for the website. | The app never calls it and has no registration screen. The token endpoints have no registration path. |
| Profile | `GET/PATCH /me`, `PUT /me/password`, `GET/POST/DELETE /me/photo`, `POST /me/email` (verified email change). `UpdateProfileRequest` allow-lists the editable fields. | Reused as is. The app edits only the allow-listed fields; email change stays on the website. |
| Memberships | `GET /me/memberships`, `GET /me/membership`. A database unique key allows **one live membership per customer** (pending, active or suspended); others are history. Status returned is the *effective* status. | "Multiple memberships" means one current plus history; the app shows both groups. No membership selector is needed for the card. |
| Digital card + QR | `GET /me/card` (card face, `qr_available`) and `POST /me/card/qr` (issues a fresh credential, stores only a hash, returns the verification URL with the token in its fragment, ADR-0008). Refuses with 409 unless entitled. | Reused as is. The app never makes its own QR identifier and never stores the payload. |
| Partners and offers | Public directory (`/public/partners`, `/public/offers`, `/public/categories`) plus an organization-scoped catalogue (`/me/organization/partners|offers`) that applies organization assignments. No offer detail, no organization-scoped partner detail, no offer search or category filter. | **Added** organization-scoped detail endpoints and filters (section 4). The app uses only the organization-scoped catalogue so the server decides visibility. |
| Organizations | `GET /me/organization` returns the member's organization and permitted branding (colours, logo). The platform organization sees the whole network. | Used for branding on the home header and the card. |
| Notifications | In-app inbox (`GET /me/notifications`, `POST /me/notifications/{id}/read`). Written by membership changes, expiry reminders and application events. No push infrastructure, no device-token table, no preference storage. | Inbox implemented. **Added** unread count and "mark all read". Push is documented as missing backend work. |
| Response format | `{"success": true, "data": ...}` envelope; RFC 9457 problem+json errors with stable `code`; Laravel pagination `meta`. | One API client maps every error by `code` and status. |
| Media | Public images carry absolute URLs; the profile photo is private and streamed only to its owner. | Public images through a disk image cache; the photo is fetched with the bearer token into memory. |
| OpenAPI | Planned by ADR-0011, not present. `docs/api/ENDPOINTS.md` is the enforced route catalogue. | ENDPOINTS.md updated (test-enforced); **added** `docs/api/openapi-mobile.yaml` for the mobile surface. |

## 2. Technology

| Choice | Why |
| --- | --- |
| Flutter 3.41 / Dart 3.11 | Brief's default when no app exists; one codebase for Android and iOS. Matches the installed toolchain. |
| flutter_riverpod 2 | State and dependency injection; easy to override in tests. |
| go_router | Declarative routes, a redirect guard driven by the session, `StatefulShellRoute` for tabs that keep their own stacks. |
| dio | HTTP with timeouts and a pluggable adapter (tests replace it with a fake). |
| flutter_secure_storage | Token in Android Keystore-backed storage / iOS Keychain (`first_unlock_this_device`). |
| shared_preferences | Display preference and a cache of **public** catalogue data only. |
| cached_network_image | Disk cache for partner images. |
| qr_flutter | Renders the payload the server issued. |
| screen_brightness | Full brightness while the QR is full screen, restored on exit. |
| url_launcher, intl | External links, dialer, email; date formatting. |

No analytics, crash-reporting or push SDK is included (none is configured in the platform; see MOBILE_API_REQUIREMENTS §4).

## 3. Authentication design

### Backend (new)

- Table `customer_access_tokens`: `user_id`, `token_hash` (SHA-256, unique), `name` (device label), `last_used_at`, `expires_at`. The raw token (`crt_` + 48 random characters) is returned once and never stored.
- Guard `customer_token` (`config/auth.php`), driver `customer-token`, resolving users through the existing **typed customer provider**: only active customers with a customer profile resolve; admins never do.
- Endpoints (`RouteGroups::TOKEN_AUTH`: no session, no cookie, `no-store`), reusing the existing actions and rate limiters:
  - `POST /auth/tokens`: email + password + `device_name` (`AttemptLogin::customerWithoutSession`, same timing equalisation and identical 401 for every failure).
  - `POST /auth/tokens/otp/request` and `POST /auth/tokens/otp`: SMS code (`RequestLoginOtp`, `VerifyLoginOtp::verify`).
  - `POST /auth/tokens/forgot-password`: same controller as the website.
  - `DELETE /auth/tokens/current`: revokes the calling device's token.
- Lifetime: 30 days idle, 180 days absolute (env `MOBILE_TOKEN_IDLE_DAYS`, `MOBILE_TOKEN_ABSOLUTE_DAYS`); at most 10 devices per account (`MOBILE_TOKEN_MAX_PER_USER`). Password change revokes all other tokens (keeps the caller's); password reset and suspension revoke all.
- **One customer surface for both clients.** `RouteGroups::CUSTOMER` now uses `customer.surface` (`CustomerSurface`) and `auth.customer` (`AuthenticateCustomer`):
  - no `Authorization: Bearer` header: the unchanged cookie-session stack (cookie encryption, session, `AuthenticateSession`, CSRF) and the `customer` session guard;
  - bearer header: no session is started and no cookie is read or set; **only** the token guard is consulted. A cookie sent alongside a bearer header is ignored, so the CSRF check can never be bypassed by adding a header.
- No refresh token: the sliding idle window keeps an active user signed in, and a revoked token cannot be refreshed. Documented in MOBILE_API_REQUIREMENTS §3.

### App

- `SessionController` (`lib/core/auth/session_controller.dart`) restores the token at launch and confirms it with `GET /me`:
  - 401: token deleted, login screen;
  - offline or 5xx: token kept, a "cannot reach" screen with retry (nothing personal is shown until the server confirms the session).
- Any 401 on an authenticated request signs the user out locally (`ApiClient.onSessionExpired`).
- Sign-out calls `DELETE /auth/tokens/current` (best effort), then deletes the token and the public cache.
- The router guard (`redirectFor`, unit tested) sends restoring sessions to `/splash`, signed-out users to `/login`, and signed-in users away from login.

## 4. Catalogue and organization visibility

The app calls only `/me/organization/*` for partners and offers. The server picks the organization from the token (the current membership's organization, else the account's, else the platform) and applies `OrganizationCatalogue`: platform members see the full active network; organization members see only assigned partners and offers. Detail endpoints answer 404 (never 403) outside that scope. The app never sends an organization id.

Filters (shared with the public endpoints so behaviour is identical): partners `q` (full text, 3+ characters), `category`, `district`, `featured`; offers `q` (title, summary or partner name, 2+ characters), `category`, `partner`, `featured`, `expiring_within_days` (sorted by end date).

## 5. App structure

```
apps/mobile/lib/
  main.dart, app.dart
  core/
    api/        ApiClient (envelope, errors, auth header), PageOf, PagedController
    auth/       TokenStore (secure storage), SessionController
    config/     AppConfig (--dart-define values)
    errors/     AppFailure (kind + API code)
    routing/    GoRouter, redirect guard, AppShell (bottom navigation, Android back)
    storage/    CacheStore (public data only)
    theme/      tokens.dart (design tokens), app_theme.dart (Ivory light, Ink dark)
    utils/      formatting, tolerant JSON readers
    widgets/    brand, states (skeleton/empty/error), status pill, images, discovery, detail, offline banner
  features/<feature>/{data,presentation}
    authentication, home, memberships, digital_card, offers, partners,
    notifications, profile, settings, organization
```

Layering: widgets read Riverpod providers; providers call repositories; repositories call `ApiClient`. Models are typed and parse tolerantly (an unknown status becomes `unknown`, not a crash). Business rules (entitlement, visibility, QR issuance) stay on the server; the app only displays the server's answer.

Session-scoped providers watch `sessionKeyProvider` (the customer id), so signing in as another account rebuilds every data provider and no data leaks between accounts.

## 6. Caching and offline policy

| Data | Cached? | Where |
| --- | --- | --- |
| Bearer token | Yes | Secure storage only |
| Categories, first unfiltered page of partners and offers | Yes, 7 days, cleared on sign-out | shared_preferences (`cache.v1.*`) |
| Partner and offer images | Yes | cached_network_image disk cache |
| Theme preference | Yes | shared_preferences |
| Profile, memberships, card face | No (memory only for the session) | |
| QR payload | **Never** (widget state only; replaced on each issue) | |
| Profile photo | No (memory) | |

Offline: an "Offline" banner appears when a request fails for lack of network; catalogue screens fall back to the cached pages; the card screen explains that the QR needs a connection. Timeouts: 10 s connect, 20 s receive.

## 7. Security summary

- Tokens: hashed at rest server-side; secure storage on device; never in URLs or logs; revocable per device.
- Customers can only reach their own data: every `/me` endpoint resolves the subject from the token; notification binding starts from the caller's rows (404 otherwise). Tested for customer A versus customer B.
- No admin endpoint accepts a customer token (admin routes use the admin session guard and MFA); tested.
- The QR contains only the verification URL and a random credential (no personal data); the app never fabricates or caches it.
- Android: `allowBackup="false"` (token and cache are not copied into device backups); cleartext HTTP only in debug builds; release builds are HTTPS only. iOS: ATS on, local networking allowed for development only.
- Release builds read signing secrets from `android/key.properties` (git-ignored).

## 8. Design system

Tokens in `lib/core/theme/tokens.dart`; themes in `app_theme.dart`.

| Token group | Values |
| --- | --- |
| Colour | Ink `#0B0E17` (deep navy, near black), Ink soft / raised for dark surfaces; Paper `#FBF8F2` and Ivory `#F4EEE2` for light surfaces; brand gold `#DFB74A` (same as the website), champagne `#CDB077`, deep gold `#8E6C1C` for text on light; status success, warning, danger, info. |
| Typography | Display: Cormorant Garamond 500/600 (headlines, card). Body/UI: Manrope 400 to 700. Both are the website's fonts (OFL), bundled under `assets/fonts`. |
| Spacing | 4, 8, 12, 16, 20, 24, 32, 48; page gutter 20. |
| Radius | 8, 14, 20, 28, pill. |
| Shadow | One soft shadow for floating surfaces; one deeper shadow for the membership card. Cards otherwise use a 1 px line, not elevation. |
| Motion | 160 / 260 / 420 ms, ease-out cubic; skeleton pulse respects "reduce motion". |
| Components | Filled / outlined / text buttons (52 dp min height), inputs, chips, cards, bottom navigation, status pill, tag, skeletons, empty and error states, section header, offline banner, membership card. |

Light ("Ivory") and dark ("Ink") themes; the user can pick either or follow the device. The login and splash screens are always Ink. Accessibility: 48 dp minimum tap targets, semantic labels on the card, QR and icon buttons, status never conveyed by colour alone, text scales with system font size.

Organization branding: the card and home header use the organization's validated hex colours and logo from the API when the member belongs to a non-platform organization; everything else keeps the Ceylon Rewards system so the app stays consistent. A future white-label build would change `AppConfig` and the theme tokens only (section 10).

## 9. Navigation

Bottom navigation: Home, Offers, Partners, My Card, Profile (`StatefulShellRoute.indexedStack`, each tab keeps its stack and scroll position). Detail screens (offer, partner, memberships, notifications, profile edit, password, support, full-screen QR) open above the bar. Android back: pops a detail screen; on a tab other than Home returns to Home; on Home leaves the app. Predictive back is enabled on Android.

## 10. Configuration, build and release

Build-time values (`--dart-define`):

| Name | Default | Purpose |
| --- | --- | --- |
| `API_ORIGIN` | `http://10.0.2.2:8000` | Laravel origin (no `/api/v1`). Production: the HTTPS API host. |
| `WEB_ORIGIN` | `https://ceylonrewards.lk` | Privacy, terms, contact, how-it-works links. |
| `SUPPORT_EMAIL` | `support@ceylonrewards.lk` | Help screen. Confirm the real address before release. |
| `SMS_LOGIN_ENABLED` | `true` | Hide the mobile-number sign-in where no SMS provider is configured. |

Commands, signing and store steps are in `apps/mobile/README.md`. Identifiers: Android `applicationId` `lk.ceylonrewards.app` (min SDK 23); iOS bundle id `lk.ceylonrewards.app`. Confirm both before the first store upload; they cannot change afterwards.

Backend deployment needs the new migration (`2026_12_13_000300_create_customer_access_tokens_table`) and nothing else; no new environment variable is required (defaults apply).

Multi-app future: every brand-specific value lives in `AppConfig`, `tokens.dart` and `assets/brand`. Separate organization-branded apps would be Flutter flavors over the same code, each with its own defines, assets and store identifiers; no feature code changes.
