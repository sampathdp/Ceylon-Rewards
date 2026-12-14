# Ceylon Rewards customer mobile app: implementation plan and status

Status as of 2026-12-13. Companion docs: [architecture](MOBILE_APP_ARCHITECTURE.md), [features](MOBILE_APP_FEATURE_SPECIFICATION.md), [API requirements](MOBILE_API_REQUIREMENTS.md), [app README](../apps/mobile/README.md).

## Phases

| Phase | Content | Status |
| --- | --- | --- |
| 0. Audit | Read auth, memberships, card/QR, catalogue, organizations, notifications, conventions, ADRs. Findings in the architecture doc §1. | Done |
| 1. Backend: mobile auth | `customer_access_tokens` table, `CustomerTokens` service, `customer_token` guard, `/auth/tokens*` endpoints, bearer-aware customer surface (`CustomerSurface`, `AuthenticateCustomer`), revocation on password change, reset and suspension, config `security.mobile_tokens`. | Done |
| 2. Backend: catalogue and inbox | Organization-scoped partner and offer detail; offer search, category and expiring filters (public and organization lists); partner filters on the organization list; notification `unread_count` and read-all. | Done |
| 3. Backend: docs and governance | ENDPOINTS.md, `openapi-mobile.yaml`, database dictionary and ERD regenerated, index strategy, schema-governance tests updated. | Done |
| 4. App foundation | Flutter project, design tokens and themes, API client, secure token store, session controller, router with guard, shell with bottom navigation, shared widgets, cache store. | Done |
| 5. App features | Login (password and SMS), forgot password, splash, home, card and QR, offers, offer detail, partners, partner detail, memberships, notifications, profile, edit details, change password, support. | Done |
| 6. Tests and CI | Backend feature tests (`MobileApiTest`), app unit and widget tests, CI job `mobile` (format, analyze, test). | Done |
| 7. Release builds | Android release APK builds (debug-signed until a keystore is provided). iOS project configured. | Partly done (see below) |
| 8. Acceptance on real backend | Manual run of the acceptance checklist (feature spec §5) against staging on Android and iOS devices. | **Not done** |
| 9. Store submission | Listings, signing, review account, privacy forms. | **Not authorized; not done** |

## Test results (2026-12-13)

| Suite | Result |
| --- | --- |
| Backend `tests/Feature/Api/MobileApiTest.php` (isolated MySQL test database) | 21 tests pass |
| Backend full suite (`php artisan test`) | 637 tests, 6,335 assertions, all pass |
| PHPStan (`vendor/bin/phpstan analyse`) | 0 errors |
| Pint | Clean on changed files |
| Flutter `flutter analyze` | No issues |
| Flutter `flutter test` | 34 tests pass (API client, models, session and router guard, end-to-end widget flows) |
| `flutter build apk --release` | Builds (53.7 MB universal APK; use `--split-per-abi` or an app bundle for distribution) |

App widget tests use a fake HTTP adapter whose responses follow the real API shapes; the backend tests exercise the real endpoints on MySQL. A run of the app against a real API (phase 8) is still required for final acceptance.

## Deployment steps (backend)

1. Deploy the API code.
2. `php artisan migrate --force` (adds `customer_access_tokens`).
3. Optional environment: `MOBILE_TOKEN_IDLE_DAYS`, `MOBILE_TOKEN_ABSOLUTE_DAYS`, `MOBILE_TOKEN_MAX_PER_USER`.
4. Confirm the API host is HTTPS and reachable from mobile networks; CORS is not involved (native app).

No change to the website or admin is required; cookie sessions behave as before (covered by tests).

## Release steps (app)

See `apps/mobile/README.md`. In short: create `env/production.json`, provide `android/key.properties`, `flutter build appbundle`; on macOS set the signing team and `flutter build ipa`.

## Open decisions and follow-ups

| Item | Owner | Notes |
| --- | --- | --- |
| Production API host, support email, app ids | Business | Defaults in the README are placeholders until confirmed. |
| Release keystore and Apple Developer account | Business | Required for store builds. |
| Push notifications | Business + backend | Needs Firebase project and the endpoints in MOBILE_API_REQUIREMENTS §4.1. |
| Notification preferences | Product + backend | §4.2. |
| Offer images and structured terms | Backend | §4.3; the app will show them as soon as the resource carries them. |
| Announcements | Product + backend | §4.4. |
| Concurrent memberships in several organizations | Product decision | §4.5; database currently allows one live membership. |
| In-app email change | Product | §4.6; currently on the website. |
| Designer launcher icon and store artwork | Design | Current icon is generated from the logo. |
| Crash reporting / analytics | Business | None included; needs a privacy decision before adding an SDK. |
| Certificate pinning | Security | Not added; consider once the production certificate chain is fixed. |
