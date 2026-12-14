# Ceylon Rewards mobile app: API integration map and requirements

Every call the customer app makes, which existed before, which were added for the app, and what is still missing.
Machine-readable contract: [api/openapi-mobile.yaml](api/openapi-mobile.yaml). Route catalogue (test-enforced): [api/ENDPOINTS.md](api/ENDPOINTS.md).

All paths are under `/api/v1`. "Bearer" = `Authorization: Bearer crt_…` from the sign-in endpoints.

## 1. Integration map

| Need | Method and path | Auth | Status |
| --- | --- | --- | --- |
| Customer login (email + password) | `POST /auth/tokens` | none | **Added** (reuses `AttemptLogin`) |
| Customer login (SMS code) | `POST /auth/tokens/otp/request`, `POST /auth/tokens/otp` | none | **Added** (reuses `RequestLoginOtp`, `VerifyLoginOtp`) |
| Forgot password | `POST /auth/tokens/forgot-password` | none | **Added** (same controller as the website) |
| Session refresh | none: 30-day sliding idle window, 180-day absolute | | By design (see §3) |
| Logout | `DELETE /auth/tokens/current` | bearer | **Added** |
| Customer profile | `GET /me` | bearer | Existing |
| Update profile | `PATCH /me` | bearer | Existing |
| Change password | `PUT /me/password` | bearer | Existing; **changed** to accept bearer and revoke other tokens |
| Profile photo | `GET /me/photo` | bearer | Existing |
| Memberships | `GET /me/memberships` | bearer | Existing |
| Current membership | `GET /me/membership` | bearer | Existing (app derives it from the list) |
| Digital card face | `GET /me/card` | bearer | Existing |
| QR credential | `POST /me/card/qr` | bearer | Existing |
| Organization and branding | `GET /me/organization` | bearer | Existing |
| Partners (list, search, filters) | `GET /me/organization/partners` | bearer | Existing; **filters added** |
| Partner detail | `GET /me/organization/partners/{slug}` | bearer | **Added** |
| Offers (list, search, filters, expiring) | `GET /me/organization/offers` | bearer | Existing; **filters added** |
| Offer detail | `GET /me/organization/offers/{id}` | bearer | **Added** |
| Categories | `GET /public/categories` | none | Existing |
| Notifications | `GET /me/notifications` (now with `meta.unread_count`) | bearer | Existing; **unread count added** |
| Mark one read | `POST /me/notifications/{id}/read` | bearer | Existing |
| Mark all read | `POST /me/notifications/read-all` | bearer | **Added** |
| Marketing preference | `PATCH /me` `{marketing_opt_in}` | bearer | Existing |
| Notification preferences | | | **Missing** (§4) |
| Push device registration | | | **Missing** (§4) |

The app does **not** call: `POST /auth/register`, `/auth/phone/*`, `/me/applications*` (new applications are out of scope until approved), any `/admin/*` route, or `/verify` (that is the partner side).

## 2. Added endpoints in detail

### POST /auth/tokens

Request: `{"email": string, "password": string, "device_name": string ≤ 100}`.
Response 201: `{"success": true, "data": {"token_type": "Bearer", "access_token": "crt_…", "expires_at": ISO-8601, "idle_timeout_days": 30, "customer": Customer}}`.
Errors: 401 `invalid_credentials` (wrong password, unknown email, suspended account, admin account; identical response and timing), 422 validation, 429 (limiter `auth-login`: 5/min per email+IP, 20/min and 100/h per IP) with `Retry-After`.
Authorization: none. Only active customers can ever receive a token (typed provider).

### POST /auth/tokens/otp/request · POST /auth/tokens/otp

Request: `{"phone"}` then `{"phone", "code" (6 digits), "device_name"}`. The request step always answers 202. Verify answers 201 like the password endpoint, or 401 `invalid_otp` (wrong, expired, used or never issued; a code dies after 5 wrong tries). Limiters `auth-otp-request` (5/h per phone, 20/h per IP) and `auth-otp-verify`.

### POST /auth/tokens/forgot-password

Request `{"email"}`. Always 202 (`reset_link_sent_if_account_exists`). The email link opens the website reset page. Limiter `auth-password`.

### DELETE /auth/tokens/current

Bearer only. 204. A cookie-session request gets 404 (there is no token to revoke). Records a logout authentication event.

### GET /me/organization/partners/{slug}

Bearer. 200 with the public partner shape (logo, cover, categories, active discounts, active locations with hours). 404 when the partner is not active, does not exist, or is not assigned to the member's organization. Not cached (`private, no-store`).

### GET /me/organization/offers/{id}

Bearer; `id` is the offer's 26-character public ULID. 200 with the public offer shape. 404 when the offer is not running now (status, date window, partner active) or not assigned (offer and partner) to the member's organization.

### Filters on the catalogue lists

| Endpoint | Parameter | Rule |
| --- | --- | --- |
| partners | `q` | 3-100 characters, MySQL full text on name and description |
| partners | `category`, `district` | slug |
| partners | `featured` | boolean |
| offers | `q` | 2-100 characters, matches title, summary or partner name (escaped `LIKE`) |
| offers | `category`, `partner` | slug |
| offers | `featured` | boolean |
| offers | `expiring_within_days` | 1-90; ends within N days; sorted soonest first |
| both | `page`, `per_page` | per_page 1-50, default 25 |

The same offer filters also apply to `GET /public/offers`.

### Notifications additions

`GET /me/notifications` adds `meta.unread_count`. `POST /me/notifications/read-all` (throttle `sensitive`) returns `{"marked_read": n}`.

## 3. Decisions on session refresh

No refresh-token endpoint was built. Each token slides: it stays valid while used at least once every 30 days, up to 180 days after sign-in, then the user signs in again. A refresh token would add a second secret to store and rotate without improving security for a first-party app whose tokens are already revocable per device. If the business wants shorter access tokens later, add `POST /auth/tokens/refresh` with rotation and reuse detection.

## 4. Missing backend work (not built; needs a decision)

### 4.1 Push notifications

There is no push provider (FCM/APNs) configured, no device-token storage and no delivery job. The app ships the in-app inbox only and never asks for notification permission. Required:

| Item | Proposal |
| --- | --- |
| Provider | Firebase Cloud Messaging (Android and iOS via APNs key). Needs a Firebase project, `google-services.json`, `GoogleService-Info.plist`, an APNs key. |
| Table | `customer_push_devices`: `user_id`, `customer_access_token_id` (cascade with the sign-in), `platform`, `push_token` (encrypted), `locale`, `last_seen_at`. |
| Endpoints | `PUT /me/push-device` `{platform, push_token}` (bearer; ties the device to the calling token) · `DELETE /me/push-device`. |
| Delivery | When `Notification` rows with channel `in_app` are created (membership changes, expiry reminders, application events), queue a push with the subject only; the body stays in the inbox. |
| App | Request permission after the first successful sign-in from a clear prompt (for example on the notifications screen), never at first launch. |

### 4.2 Notification preferences

No storage exists. Proposal: `customer_notification_preferences` (`user_id`, `category` in membership/card/offers/announcements, `push`, `email` booleans) with `GET/PUT /me/notification-preferences`. Membership and card security messages should not be switchable off. The app currently exposes only the existing marketing email opt-in.

### 4.3 Offer images and terms

Offers have an `offer_media` table but no admin upload and no public field; the app shows the partner's cover image. Discount rules (`discount_rules`: minimum spend, cap, weekdays, notes) are not in the public resource, so the app shows generic terms text plus the offer description. Proposal: add `image` (first `offer_media` with role cover) and `conditions` (rendered discount rules) to `OfferPublicResource`, loaded eagerly in the catalogue queries.

### 4.4 Organization announcements

No announcement model exists (organization websites have pages, not announcements). Until one exists the home screen shows featured offers and partners only. Proposal: `organization_announcements` with publish window and `GET /me/organization/announcements`.

### 4.5 More than one live membership

The database allows one live membership per customer (`uq_memberships_customer_live`). If a customer must hold concurrent memberships in several organizations, the unique key, `MyMembershipController::current`, the card endpoints (they would need a membership id) and the catalogue's organization choice all change. The app already lists memberships separately and would add a selector on Home and My Card.

### 4.6 Email change in the app

`POST /me/email` exists (password re-entry plus a confirmation link). The app links members to the website instead because the confirmation lands in a browser. Adding it in-app is a small change if wanted.

### 4.7 OpenAPI for the whole API

ADR-0011's generated `docs/api/openapi.json` is still to be built; `openapi-mobile.yaml` is hand-written and covers the mobile surface only.
