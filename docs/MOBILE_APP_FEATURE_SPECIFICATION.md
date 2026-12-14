# Ceylon Rewards customer mobile app: feature specification

Audience: product, QA and engineers. Describes what the app does, screen by screen, and which backend rule decides each behaviour.
Architecture: [MOBILE_APP_ARCHITECTURE.md](MOBILE_APP_ARCHITECTURE.md). Endpoints: [MOBILE_API_REQUIREMENTS.md](MOBILE_API_REQUIREMENTS.md).

## 1. Scope

The app is for **existing** Ceylon Rewards customers. Accounts and memberships are created on the website or by administrators.

In scope: sign in (password or SMS code), session restore and sign-out, home dashboard, digital membership card and QR code, partner and offer discovery, membership history, in-app notifications, profile and password, help.

Out of scope (deliberately absent):

- Registration, "create account" or any membership application. No screen, button or link offers it; the app calls no registration endpoint.
- Card assignment, issuance, replacement or blocking.
- Offer redemption or point earning inside the app (the partner scans the member's QR code with the existing verification flow).
- Push notifications (no backend support yet; MOBILE_API_REQUIREMENTS §4.1).
- Any administrator or partner function.

Brand: Ceylon Rewards name, logo and fonts from the existing website; deep ink, ivory and champagne-gold palette. Layout and copy are original; the Spa Ceylon Rewards app served only as general inspiration for a premium loyalty experience.

## 2. Navigation map

```
Splash ──► Login ──► (Forgot password)
  │
  └──► Shell (bottom navigation)
        Home │ Offers │ Partners │ My Card │ Profile
          │      │         │          │        ├─ Edit details
          │      │         │          │        ├─ Change password
          │      │         │          │        ├─ Memberships ─► Membership detail
          │      │         │          │        └─ Help and support ─► Licences
          │      │         │          └─ Full-screen QR
          │      └─ Offer detail ─► Partner detail
          └─ Notifications
```

Android back: closes the top screen; from any tab other than Home goes to Home; on Home exits the app.

## 3. Screens

### 3.1 Splash and session restore

- On launch the stored token (if any) is checked with `GET /me`.
- Valid: Home. Invalid or expired (401): token deleted, Login.
- No network or server error: a "Cannot reach Ceylon Rewards" panel with Retry. The token is kept; no personal data is shown until the server confirms the session.

### 3.2 Login

- Always in the dark Ink theme with the Ceylon Rewards logo.
- Segmented choice: **Email** (email + password) or **Mobile** (Sri Lankan mobile number + 6-digit SMS code). The Mobile option is hidden when the build sets `SMS_LOGIN_ENABLED=false`.
- Validation before submitting: email format, password present, phone format, code is 6 digits.
- SMS: "Send code", then a 60-second resend cooldown. The server always says a code was sent if the number is eligible, so the app never reveals whether a number has an account.
- Errors: one message for any failed sign-in ("The email or password is incorrect" / "That code is incorrect or has expired"); too many attempts shows the server's wait time; offline shows the connection message.
- Links: Forgot password, Privacy policy, Terms (website). There is no registration text or link.
- Forgot password: enter email; the server always answers "If an account exists, we sent a link"; the reset itself happens on the website.

### 3.3 Home

- Greeting by time of day and first name; notification bell with unread count badge.
- Membership summary, driven by the effective status the server returns for the current membership:
  - **Active**: card preview (tap opens My Card), plan, membership number, valid-until date.
  - **Pending**: card preview with a "Pending" status and an explanation that the card works once the membership is approved and paid.
  - **Expired**: status "Expired" and guidance to renew through Ceylon Rewards (no renewal flow in the app).
  - **Suspended**: status "Suspended" and a pointer to support.
  - **None**: "No membership yet" with a link to explore offers.
- Quick actions: My Membership, My QR Card, Discover Offers, Explore Partners, My Profile.
- Shelves (from the member's organization catalogue): Featured offers, Featured partners, Recently added offers. Each has loading skeletons, an empty message and a retry on error.
- Pull to refresh reloads the profile, memberships, card, notifications count and shelves.
- Organization branding: for members of a non-platform organization, the card uses that organization's colours and logo returned by `GET /me/organization`.

### 3.4 My Card

- Shows the membership card (holder name, membership number, plan, valid-until, organization) and status details.
- The QR code is **not** shown until the member taps "Show my QR code"; the app then calls `POST /me/card/qr`, which issues a new short-lived credential. The QR encodes exactly the URL the server returns (the verification link with a random token); nothing personal is in it.
- "New code" issues another credential (the previous one stops working). "Full screen" opens a white, maximum-brightness view; brightness is restored when it closes.
- The QR lives only on screen. It is never written to storage and disappears when the member leaves the tab or signs out.
- States:
  - No membership: "No membership card".
  - Not entitled (pending, expired, suspended; server answers 409): "QR code unavailable" with the server's reason.
  - No card on the membership yet: the card face shows without a QR and explains that a card will be assigned.
  - Offline: explains that a connection is needed to show the code.
- Card blocking, replacement and lost-card reports are not in the app; the help text points to support.

### 3.5 Offers

- Default view: a Featured shelf, an "Ending soon" shelf (offers ending within 14 days, soonest first; hidden when empty), then every running offer.
- Search box (debounced, 2+ characters) and category chips (from `/public/categories`) switch to a single filtered list.
- Infinite scroll (25 per page), pull to refresh, skeletons, empty state per filter ("No offers match"), error with retry.
- Only offers running now and visible to the member's organization are returned by the server.
- Offline: shows the cached first page with the offline banner.

### 3.6 Offer detail

- Partner cover image (offers have no own image yet), partner logo and name, title, discount headline, validity dates with "ends in N days" when close.
- Description, "How to redeem" (open My Card, show the QR code to the partner, the partner scans it and applies the offer), Terms (general terms plus anything in the description; structured conditions are a backend gap).
- "Show my card" button opens My Card; an optional "More details" link opens the offer's `cta_url`.
- Partner section opens the partner detail. A 404 (offer ended or not visible to this organization) shows "This offer has ended or is no longer available."

### 3.7 Partners

- Search (3+ characters, server full text) and category chips; infinite scroll, pull to refresh, empty and error states, cached first page offline.
- Each tile: logo, name, primary category, district, featured mark, discount headline.

### 3.8 Partner detail

- Cover and logo, name, categories, About, Member benefits (discounts), current offers from this partner, locations (address, district, opening hours, Directions), and website, phone and email actions where the partner publishes them.
- 404 shows "This item is no longer available."

### 3.9 Memberships

- "Current" (the one live membership) and "History" (ended, expired, cancelled or replaced), each with plan, organization, status pill, membership number, dates.
- Membership detail: status explanation, period, organization, card number (masked as the server returns it). Read-only.

### 3.10 Notifications

- In-app inbox from the server: title, body, relative time, unread dot. Tapping marks it read. "Mark all read" in the app bar.
- Unread count drives the bell badge on Home.
- Empty state: "You are all caught up". The app never creates or simulates notifications and never asks for push permission.

### 3.11 Profile

- Photo (private, loaded with the session), name, member since, current membership summary.
- Details: name, email, mobile, date of birth, address.
- Edit details: first name, last name, mobile, date of birth, address line, district. Email is read-only with a note to change it on the website (it needs a confirmation link). Only these fields are sent; the server validates them again.
- "Offers and news by email" switch (`marketing_opt_in`).
- Appearance: system, light or dark (stored on the device).
- Change password: current password, new password (the platform password policy: minimum length from `security.password.min_length`, at most 128 characters, not a known breached password where that check is on, different from the current one), confirmation. Other signed-in devices are signed out; this device stays signed in.
- Links: Memberships, Help and support, Privacy policy, Terms. Sign out with confirmation.

### 3.12 Help and support

- Email support, contact form and "How Ceylon Rewards works" on the website, open-source licences, lost-card advice.

## 4. Cross-cutting behaviour

| Concern | Behaviour |
| --- | --- |
| Session expiry | Any 401 on an authenticated call signs the member out on this device and returns to Login with "Your session has ended. Please sign in again." |
| Rate limiting | 429 shows "Too many attempts. Try again in N seconds." |
| Validation errors | 422 field errors are shown under the matching fields. |
| Server errors | "Something went wrong on our side" with Retry. |
| Offline | Top banner; cached public catalogue; personal screens show a retry panel. |
| Loading | Skeletons shaped like the content; no spinners on full screens. |
| Accessibility | 48 dp targets, semantic labels on card, QR and icon buttons, text scaling, status shown with text not only colour, reduce-motion respected. |
| Small screens | Layouts tested at 360 × 640 dp; text wraps, shelves scroll horizontally. |
| Orientation | Portrait. |
| Multiple accounts on one device | All data providers are keyed by the signed-in customer; sign-out clears the token and public cache. |

## 5. Acceptance checklist

| # | Check | Covered by |
| --- | --- | --- |
| 1 | No registration anywhere in the app | Widget test "login offers no registration"; code search |
| 2 | Wrong password, unknown email, suspended or admin account all get the same 401 | `MobileApiTest` |
| 3 | Token stored only in secure storage, hashed on the server | `MobileApiTest`; `SecureTokenStore` |
| 4 | Customer A cannot read customer B's profile, memberships, card or notifications | `MobileApiTest` isolation test |
| 5 | Organization members see only assigned partners and offers, including detail pages | `MobileApiTest` |
| 6 | Customer tokens are refused on admin routes | `MobileApiTest` |
| 7 | QR issued by the server, not cached, refused when not entitled | `MobileApiTest`; card widget flow test |
| 8 | Sign-out revokes only this device; password change keeps this device; suspension revokes all | `MobileApiTest` |
| 9 | Session restore, expiry and unreachable server | `session_test.dart` |
| 10 | Full journey: sign in, home, card QR, offers, offer detail, Android back, sign out | `app_flow_test.dart` |
| 11 | No membership and expired membership states | `app_flow_test.dart` |
| 12 | Against a real staging API on a real device | **Not yet done**: manual run before release |
