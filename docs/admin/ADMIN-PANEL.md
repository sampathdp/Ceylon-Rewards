# Admin Panel — Feature Reference

What the Ceylon Rewards admin panel contains today: every page, what it shows, what staff can do there, and which permission each action needs.

- **Address:** `/admin` on the same domain as the public site (static Next.js pages that call the Laravel API at `/api/v1/admin/*`).
- **Source:** pages in [apps/web/src/app/admin/](../../apps/web/src/app/admin/), screens in [apps/web/src/admin/views/](../../apps/web/src/admin/views/), forms and actions in [apps/web/src/admin/features/](../../apps/web/src/admin/features/).
- **Sidebar definition:** [apps/web/src/admin/config/navigation.ts](../../apps/web/src/admin/config/navigation.ts).
- **Permission list:** [Ability.php](../../apps/api/app/Modules/Access/Enums/Ability.php) (source of truth), mirrored in [permissions.ts](../../apps/web/src/admin/lib/auth/permissions.ts).

> The panel hides buttons and pages a user cannot use, but that is only presentation. The API checks the permission again on every request (`can:` middleware), so hiding is never the security boundary (ADR-0006).

---

## Contents

1. [Sign-in and security](#1-sign-in-and-security)
2. [Layout](#2-layout)
3. [Roles and permissions](#3-roles-and-permissions)
4. [Dashboard](#4-dashboard)
5. [Programmes and corporate organizations](#5-programmes-and-corporate-organizations)
6. [Applications](#6-applications)
7. [Customers](#7-customers)
8. [Memberships](#8-memberships)
9. [Cards](#9-cards)
10. [Card batches](#10-card-batches)
11. [Partners](#11-partners)
12. [Offers](#12-offers)
13. [Verification logs](#13-verification-logs)
14. [Audit logs](#14-audit-logs)
15. [Admin users and roles](#15-admin-users-and-roles)
16. [My account: change password](#16-my-account-change-password)
17. [Planned, not yet built](#17-planned-not-yet-built)
18. [Known gaps](#18-known-gaps)
19. [Appendix: page and API map](#19-appendix-page-and-api-map)

---

## 1. Sign-in and security

### Login — `/admin/login`

- Email and password form.
- The left panel lists what the workspace is for: approve applications and run memberships; issue, assign and block cards; manage partners and offers; watch card scans.
- An admin who is already signed in is sent to the dashboard (or to MFA if that step is still open).

### Two-factor authentication (MFA) — `/admin/mfa`

MFA is required for every admin. There are three states:

| State | What the admin sees |
|---|---|
| **Enroll** (first sign-in, or after an MFA reset) | "Begin setup", then a QR code and the manual key for an authenticator app. Entering a six-digit code confirms it. **Recovery codes** are shown once, with a warning to save them. |
| **Challenge** (every later sign-in) | Enter the six-digit authenticator code, or switch to "Use a recovery code". |
| **Ready** | Redirected to the dashboard. |

The QR code is generated in the browser; the secret is never sent to an outside QR service.

### Session rules

| Rule | Value (default) | Setting |
|---|---|---|
| Idle timeout | 30 minutes | `ADMIN_SESSION_MINUTES` |
| Absolute timeout | 720 minutes (12 h) | `ADMIN_SESSION_ABSOLUTE_MINUTES` |
| Cookie | `cr_admin_session`, separate from the customer session | `ADMIN_SESSION_COOKIE` |
| Login rate limit | 3/min per email+IP, 10/min and 40/h per IP | `config/security.php` |
| MFA rate limit | 5/min per user, 30/h per IP | `config/security.php` |
| General admin API limit | 600 requests/min per user | `config/security.php` |
| Sensitive actions | Extra `throttle:sensitive` limit on every write that changes money, status, access or cards | route files |

Other protections:
- Admin pages are marked `noindex, nofollow, nocache`.
- API responses for the admin surface are `no-store`.
- Every page inside the panel waits for the API to confirm the session; with no session it goes to login, with MFA pending it goes to `/admin/mfa`, and if the API cannot be reached it shows "The service is unreachable" with a **Try again** button.
- Opening a page without the required permission shows "You do not have access to this page".

---

## 2. Layout

- **Sidebar** grouped into sections: *Overview*, *Members*, *Network*, *Content*, *System*. Only pages that exist **and** that the user's permissions allow are listed; empty sections disappear. On small screens it opens from the menu button.
- **Top bar**: current section and page name, light/dark theme toggle, the admin's initials, name and email, a **Change password** shortcut and **Sign out**.
- **Lists** share the same building blocks: status filter chips, a search box, a data table with clickable rows, and page-number or cursor pagination. Filters live in the URL, so a filtered list can be bookmarked or shared.
- **Detail pages** share: a back link, header with status badge, a stat strip, grouped details, an action panel (each action opens a small form, often with an optional *Reason*), and timelines for history.
- Every change made in the panel is written to the audit log.

---

## 3. Roles and permissions

### 3.1 Built-in roles

Seeded by [ReferenceDataSeeder.php](../../apps/api/database/seeders/ReferenceDataSeeder.php). All are system roles. An admin can hold 1 to 5 roles; permissions add up.

| Role | Purpose |
|---|---|
| **Super Admin** | Everything, including admin users, roles and settings. |
| **Admin** | Day-to-day operations. Everything except the four privileged permissions: `users.manage`, `roles.manage`, `settings.update`, `programmes.manage`. |
| **Content Manager** | Website content and media; read-only on partners, offers and agreements. |
| **Membership Administrator** | Central programme and application operations: programmes, applications, memberships, corporate reports. |
| **Corporate Administrator** | Members, applications and reports of the programmes assigned to them only. |
| **HR Administrator** | Employee verification and employee imports for assigned programmes only. |

### 3.2 Permission matrix

✔ = role has it. Permissions are named `<resource>.<action>`.

| Permission | Super Admin | Admin | Content Mgr | Membership Admin | Corporate Admin | HR Admin |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| `dashboard.view` | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| `customers.view` | ✔ | ✔ | | ✔ | | |
| `customers.create` | ✔ | ✔ | | | | |
| `customers.update` | ✔ | ✔ | | | | |
| `customers.suspend` | ✔ | ✔ | | | | |
| `partners.view` | ✔ | ✔ | ✔ | | | |
| `partners.create` | ✔ | ✔ | | | | |
| `partners.update` | ✔ | ✔ | | | | |
| `partners.delete` | ✔ | ✔ | | | | |
| `memberships.view` | ✔ | ✔ | | ✔ | | |
| `memberships.create` | ✔ | ✔ | | ✔ | | |
| `memberships.renew` | ✔ | ✔ | | ✔ | | |
| `memberships.suspend` | ✔ | ✔ | | ✔ | | |
| `programmes.view` | ✔ | ✔ | | ✔ | ✔ | ✔ |
| `programmes.manage` *(privileged)* | ✔ | | | ✔ | | |
| `applications.view` | ✔ | ✔ | | ✔ | ✔ | ✔ |
| `applications.review` | ✔ | ✔ | | ✔ | | |
| `eligibility.verify` | ✔ | ✔ | | ✔ | ✔ | ✔ |
| `employee-imports.manage` | ✔ | ✔ | | ✔ | | ✔ |
| `corporate-reports.view` | ✔ | ✔ | | ✔ | ✔ | ✔ |
| `corporate-memberships.view` | ✔ | ✔ | | ✔ | ✔ | |
| `cards.view` | ✔ | ✔ | | | | |
| `cards.block` | ✔ | ✔ | | | | |
| `cards.replace` | ✔ | ✔ | | | | |
| `cards.assign` | ✔ | ✔ | | | | |
| `cards.batch` | ✔ | ✔ | | | | |
| `cards.export` | ✔ | ✔ | | | | |
| `offers.view` | ✔ | ✔ | ✔ | | | |
| `offers.create` | ✔ | ✔ | | | | |
| `offers.update` | ✔ | ✔ | | | | |
| `offers.delete` | ✔ | ✔ | | | | |
| `agreements.view` | ✔ | ✔ | ✔ | | | |
| `agreements.manage` | ✔ | ✔ | | | | |
| `content.view` | ✔ | ✔ | ✔ | | | |
| `content.update` | ✔ | ✔ | ✔ | | | |
| `media.manage` | ✔ | ✔ | ✔ | | | |
| `reports.view` | ✔ | ✔ | | ✔ | | |
| `verification-logs.view` | ✔ | ✔ | | | | |
| `audit-logs.view` | ✔ | ✔ | | | | |
| `settings.view` | ✔ | ✔ | | | | |
| `settings.update` *(privileged)* | ✔ | | | | | |
| `users.view` | ✔ | ✔ | | | | |
| `users.manage` *(privileged)* | ✔ | | | | | |
| `roles.manage` *(privileged)* | ✔ | | | | | |

### 3.3 What each role sees in the sidebar

| Role | Sidebar pages |
|---|---|
| Super Admin | All live pages |
| Admin | All live pages (Admin users is read-only; Programmes is view-only) |
| Content Manager | Dashboard, Partners, Offers (read-only). Content pages are not built yet. |
| Membership Administrator | Dashboard, Programmes, Applications, Customers, Memberships |
| Corporate Administrator | Dashboard, Programmes, Applications |
| HR Administrator | Dashboard, Programmes, Applications |

The live role matrix can also be viewed in the panel at **Admin users → Role permissions** (`/admin/admin-users/roles`).

---

## 4. Dashboard

**Page:** `/admin` · **Permission:** `dashboard.view` · **API:** `GET /admin/dashboard`

Each tile appears only if the admin can view the area it links to. Every figure is a link to the filtered list behind it.

**Header shortcuts:** *New membership* (`memberships.create`), *Add customer* (`customers.create`).

**Headline figures (KPI tiles)**

| Tile | Shows | Opens |
|---|---|---|
| Customers | Total, with number suspended | Customers |
| Active memberships | Count, % of all memberships on record (ring) | Memberships filtered to active |
| Cards | Total, active count, unassigned (in stock) count | Cards |
| Active partners | Count, number in draft | Partners filtered to active |
| Active offers | Count, number in draft | Offers filtered to active |
| Card scans (24 h) | Scans in last 24 h, and last 7 days | Verification logs |

**Health gauges**

- **Membership health** — active ÷ (active + pending + suspended). Green "Healthy" ≥ 80%, amber "Watch" ≥ 60%, red "Needs work" below.
- **Scan success** — valid scans ÷ all scans in the last 7 days. Green ≥ 90%, amber ≥ 75%, red below.

**Needs attention** — rows only appear when the count is above zero:
- Memberships expiring within the configured window (days)
- Memberships waiting for activation (pending)
- Blocked cards
- Lost cards
- Suspended customers
- Draft offers not yet published
- Draft partners

If nothing is waiting: "Nothing needs attention right now."

**Members & cards**
- **Cards by status** — donut of active / pending / unassigned / blocked / lost / replaced, with "issued of total".
- **Membership book** — stacked bar of active / pending / suspended, plus count expiring soon.
- **Partner network** — bars for active vs draft partners and offers.

---

## 5. Programmes and corporate organizations

A **programme** is a membership scheme (general, or branded for a corporate organization) with its own registration page, number format, plans, eligibility rules and reporting.

### 5.1 Programme list — `/admin/programmes`

**Permission:** `programmes.view`. Corporate and HR administrators see only programmes assigned to them.

**Columns:** programme name and slug, organization (or "General"), number code, member count, registration (open/closed), status.

**With `programmes.manage`:**
- **New programme** dialog: corporate organization (or General), programme name, URL slug, number code (A–Z/0–9, up to 6 characters; numbers look like `CR/<CODE>/0001`).
  New programmes are created **active** with **registration closed**, 12-month validity, 48 working-hour approval SLA, 4-digit number padding and default brand colours. Registration stays closed until it is configured.
- **New organization** dialog: name, slug.
- **Corporate organizations** table: name, slug, description, status, with **Edit** (name, slug, description, status: active / suspended / inactive).

### 5.2 Programme detail — `/admin/programmes/{id}`

**Header:** status, registration open/closed, organization. Buttons with `programmes.manage`: **Configure** and **Manage plans**.

**Overview tab**
- Logo (or a coloured initial), code and slug, description, and a link to the public registration page (`/register?programme=<slug>`).
- Stat strip: members, validity (months), approval SLA (hours), sample member number.
- **Report** (needs `corporate-reports.view`):
  - KPIs: expiring in 30 days, mean review time (working hours) against the SLA, number reviewed within SLA.
  - Bars: memberships by status, applications by status, employees (eligibility records) by status, status changes, with a **CSV** download of the report.
- Management tiles (need `programmes.manage`):
  - **Assignments** — see below.
  - **Employee import** (also needs `employee-imports.manage`).

**Memberships tab** (needs `corporate-memberships.view`)
- Status chips: All, pending, active, expired, suspended, cancelled.
- Table: membership number, member name and email, status, expiry date. Paged with Prev/Next.

**Configure dialog** (`programmes.manage`)

| Section | Fields |
|---|---|
| General | Name, status (active / suspended / inactive), description, **Registration enabled** (members can apply through the public registration page) |
| Branding | Primary colour, secondary colour, landing heading, landing body, programme logo (uploads immediately) |
| Membership rules | Membership number prefix, number padding, validity (months), approval SLA (working hours), eligibility fields (JSON array of `{key, label, type, required}`, type = `text`, `date`, `number` or `document`) |

**Manage plans dialog** (`programmes.manage`)
- Table of the programme's plans: name, code, active/inactive.
- **New plan**: plan code (A–Z, 0–9, `_`, `-`), plan name, price in minor units (e.g. `250000` = 2,500.00), currency code (e.g. `LKR`).

**Assignments dialog** (`programmes.manage`)
- Decides which partners, offers and administrators belong to the programme.
- Three text boxes, one public ID per line: partner IDs, offer IDs, and administrator lines as `userId,role` where role is `corporate_admin` or `hr`.
- Every offer must belong to an assigned partner.

**Import employees dialog** (`employee-imports.manage`)
- Upload a CSV with header `email,employee_number`.
- The file is validated and **previewed** first (up to 1,000 rows): counts imported / skipped / failed, plus per-row status and error code.
- **Commit import** saves the rows as **pending** eligibility records only.
- **Import history** table: import ID (click to re-open its preview), status, imported, skipped, failed.

---

## 6. Applications

Members apply to a programme from the public site. Staff check eligibility and decide.

### 6.1 Application list — `/admin/applications`

**Permission:** `applications.view`. Scoped to programmes the admin is assigned to.

- Status chips: All, Submitted, Information required, Approved, Rejected.
- Columns: reference, programme, member, status, submitted date.

### 6.2 Application detail — `/admin/applications/{id}`

**Header:** reference, status, programme, member name. A review note from an earlier decision is shown as a warning banner.

**Panels**
- **Submitted details** — the member's answers to the programme's eligibility fields.
- **Documents** — each uploaded document opens in a new tab; shows type, status and any review note.
  With `eligibility.verify`, pending documents have **Accept** and **Reject** buttons (rejection uses the review note, or "Please replace this document.").
- **History** — timeline of events with notes.
- **Eligibility checks** (`eligibility.verify`) — **Verify employee**, **Verify vehicle**.
- **Central review** (`applications.review`) — review note, membership plan picker, and:
  - **Approve** — needs a plan selected.
  - **Request info** — needs a note; status becomes "additional information required".
  - **Reject** — needs a note.

---

## 7. Customers

### 7.1 Customer list — `/admin/customers`

**Permission:** `customers.view`

- Filters: status (active, suspended), search "email starts with".
- Columns: name and email, phone, status, last sign-in, joined.
- **Add customer** button with `customers.create`.

### 7.2 Add customer — `/admin/customers/new`

**Permission:** `customers.create`. Same details as public registration, without the SMS check. The customer ID is generated on save.

| Section | Fields |
|---|---|
| Personal details | First name, last name, email, mobile number (international format, e.g. `+94771234567`; not SMS-checked, confirm with the customer) |
| Account | Temporary password (share privately; the customer can reset it with Forgot password), photo (optional, JPEG/PNG/WebP up to 2 MB, shown to partners on scan) |
| Consent | Marketing opt-in, **Terms accepted** (required) |

### 7.3 Customer detail — `/admin/customers/{id}`

- Stat strip: status, last sign-in, joined.
- Contact: email, email verified / not verified, phone.
- Preferences: marketing opted in/out, customer ID.
- Header buttons: **Memberships** (list filtered to this customer's email), **Create membership** (with `memberships.create`, only for active customers; the customer is pre-selected).
- **Account actions** (`customers.suspend`):
  - **Suspend customer** (active customers) — they cannot sign in or use their card until reinstated. Optional reason.
  - **Reinstate customer** (suspended customers). Optional reason.

---

## 8. Memberships

### 8.1 Membership list — `/admin/memberships`

**Permission:** `memberships.view`. Sorted by expiry date, soonest first.

- Filters: status (pending, active, expired, suspended, cancelled), search "membership number or email starts with", and `expires_before` (used by the dashboard "expiring" link).
- Columns: membership number, customer name and email, plan, card number (or "None"), status, starts, expires.
- **Create membership** button with `memberships.create`.

### 8.2 Create membership — `/admin/memberships/new`

**Permission:** `memberships.create`

- **Stock notice** (if the admin can view cards): how many unassigned cards are in stock, or a warning that there are none and the membership will be created without a card.
- Form:
  - **Member** — customer picker (type the customer's email); pre-filled when opened from a customer page.
  - **Plan** — name · duration in months · price.
  - **Start as** — *Active now* or *Pending (activate later)*, e.g. until payment.
  - **Start date** (optional) — up to one year ahead; empty means today.
- An **active** membership automatically receives the next unassigned card from stock.

### 8.3 Membership detail — `/admin/memberships/{id}`

- Header: membership number, status, plan; **View cards** button.
- Warning if there is no card:
  - pending — a card will be given on activation;
  - active — no stock was available; generate a batch, then assign a card from the Cards page.
- Stat strip: starts, expires, days left (colour: green > 30, amber ≤ 30, red once expired).
- Details: customer (link), email, plan, card number, membership ID (needed when assigning a card by hand).
- **Actions**

| Action | When available | Permission |
|---|---|---|
| Activate | Status pending | `memberships.create` |
| Renew (choose plan) | Status active or expired | `memberships.renew` |
| Suspend (optional reason) | Status active | `memberships.suspend` |
| Lift suspension (optional reason) | Status suspended | `memberships.suspend` |

- **Renewals and purchases** timeline: kind, price, purchase date, new expiry.
- **Status history** timeline: from → to, date, reason.

---

## 9. Cards

Physical member cards (with QR and NFC credentials) are produced in batches, start **unassigned**, and are given to memberships.

### 9.1 Card list — `/admin/cards`

**Permission:** `cards.view`

- Header shows total cards and number in stock; **Card batches** shortcut.
- Filters: status chips with live counts (unassigned, pending, active, blocked, lost, replaced); search by card number, membership number, member name or phone. Batch and kind filters are kept when coming from a batch.
- Columns: card number, status, kind (physical/digital), membership number and member name, batch code, issued date.

### 9.2 Card detail — `/admin/cards/{id}`

- Stat strip: issued, assigned, activated dates.
- Card: number, kind, batch (link to its cards), credential hint.
- Holder: membership number, member name.
- **Card actions** (each opens a dialog with an optional reason):

| Action | Card status | Permission |
|---|---|---|
| Assign to membership (enter the 26-character membership ID) | unassigned | `cards.assign` |
| Unassign | active | `cards.assign` |
| Block | active or pending | `cards.block` |
| Unblock | blocked | `cards.block` |
| Mark lost | active or blocked | `cards.block` |

- **Holders** timeline: every membership the card was assigned to, from/to dates, end reason, note.
- **Lifecycle** timeline: each event, status change from → to, reason.

---

## 10. Card batches

### 10.1 Batch list — `/admin/card-batches`

**Permission:** `cards.view`

- Columns: batch code (link to its cards), card count, manufacturer, status (generated, exported, production, received, completed), created, exported.
- With `cards.batch`: **Generate batch** button and a **Delete** button per batch. Deleting removes the batch and all its cards and cannot be undone; the API refuses once any card in the batch has been assigned or used.

### 10.2 Generate batch — `/admin/card-batches/new`

**Permission:** `cards.batch` (the download also needs `cards.export`)

- Fields: quantity (1 to 100,000; all cards are created together or none are), manufacturer (optional), notes (optional).
- After generating: **Download `<batch>.csv`** — the manufacturer file with card secrets.
  - It can be downloaded **once**, only by the admin who generated it, within **30 minutes**.
  - If the file is lost, generate a new batch.
- Manufacturer handling of the file: see [CARD-MANUFACTURER-INSTRUCTIONS.md](../operations/CARD-MANUFACTURER-INSTRUCTIONS.md).

---

## 11. Partners

Businesses that give benefits to members.

### 11.1 Partner list — `/admin/partners`

**Permission:** `partners.view`

- Filters: status (draft, active, inactive, suspended), name search (3+ letters).
- Columns: business name and slug, status, featured (star), offer count, last updated.
- **Add partner** with `partners.create`.

### 11.2 Add / edit partner — `/admin/partners/new`, `/admin/partners/{id}`

New partners start as **draft** and are published separately.

| Section | Fields |
|---|---|
| Business | Business name (2–150), legal name, slug (generated from the name if empty; changing it changes the public address), website, description (up to 5,000) |
| Categories | Up to 5 |
| Visibility | Featured (highlighted on the public site) |

Without `partners.update` the detail page shows a read-only profile (legal name, website, featured).

**Header buttons:** offer count (opens offers filtered to this partner), **Add offer** (with `offers.create`, partner pre-filled).

**Status actions** (`partners.update`, optional reason):

| From | Can move to |
|---|---|
| draft | Publish / set active, Set inactive |
| active | Set inactive, Suspend |
| inactive | Publish / set active, Suspend |
| suspended | Publish / set active, Set inactive |

**Delete partner** — `partners.delete`, only when the partner is not active.

---

## 12. Offers

### 12.1 Offer list — `/admin/offers`

**Permission:** `offers.view`

- Filters: status (draft, active, paused, expired); partner filter (from a partner page) with **Clear partner filter**.
- Columns: title and summary, partner, status, starts, ends.
- **Add offer** with `offers.create`.

### 12.2 Add / edit offer — `/admin/offers/new`, `/admin/offers/{id}`

New offers start as **draft**; publish them from the offer page.

| Section | Fields |
|---|---|
| Offer | Partner (create only; pre-filled from a partner page, otherwise paste the partner ID), title (2–150), summary (up to 300), description (up to 5,000) |
| Call to action | Button label, button link |
| Schedule & display | Starts (Sri Lanka time; empty = now), ends (optional), display order (lower shows first), featured on the public site |

Without `offers.update` the page shows the description only.

**Status actions** (`offers.update`, optional reason):

| From | Can move to |
|---|---|
| draft | Publish |
| active | Pause, End offer |
| paused | Resume, End offer |
| expired | — (final) |

**Delete draft** — `offers.delete`, only while the offer is a draft.

---

## 13. Verification logs

**Page:** `/admin/verification-logs` · **Permission:** `verification-logs.view`

Every card scan by partners, newest first. Only the last four digits of a card are shown.

- Filters: result, channel (`qr`, `nfc`, `manual`), partner ID, from date, to date.
- Results: `valid`, `expired`, `inactive_membership`, `card_not_active`, `not_found`, `rate_limited`, `malformed`.
- Columns: when, result, channel, card (•••• last 4), partner, location.
- Cursor pagination (older/newer).

---

## 14. Audit logs

**Page:** `/admin/audit-logs` · **Permission:** `audit-logs.view`

Who did what, newest first. Entries cannot be edited or deleted.

- Filters: action (e.g. `card.batch_exported`), subject type (e.g. `membership_card`), actor ID, from date, to date.
- Columns: when, action, actor email (or "system"), subject type and ID, and **View changes** (before / after values as JSON, plus request ID).
- Cursor pagination.

---

## 15. Admin users and roles

### 15.1 Admin user list — `/admin/admin-users`

**Permission:** `users.view`

- Columns: name, email and job title; status; role badges; last sign-in.
- **Role permissions** button (read-only matrix).
- With `users.manage`:
  - **Add admin**.
  - Per row: **Roles** (edit 1–5 roles), and for other admins only: **Password** (set a new password; all their other sessions are signed out) and **MFA** (reset their MFA after confirming the colleague's identity; requires *your own* current password; they must set up MFA again at next sign-in).

### 15.2 Add admin — `/admin/admin-users/new`

**Permission:** `users.manage`

| Section | Fields |
|---|---|
| Profile | Display name, job title (optional) |
| Sign-in | Email, temporary password (at least 8 characters; ask them to change it after signing in) |
| Roles | Pick 1 to 5, each with its description |

### 15.3 Roles — `/admin/admin-users/roles`

**Permission:** `users.view`. Read-only table of every permission (grouped by resource) against every role. Roles are changed by developers for now (seeder), not in the panel.

### 15.4 Command-line recovery

The first Super Admin, or a replacement when no Super Admin can sign in, is created on the server, outside the panel:

```bash
php artisan admin:create-super you@example.com --name="Super Admin"
```

Password and MFA resets for other admins are done in the panel by a Super Admin (section 15.1).

---

## 16. My account: change password

**Page:** `/admin/account/password` (key icon in the top bar). Any signed-in admin.

- Fields: current password, new password, repeat new password.
- Other sessions are signed out; the current one stays signed in.

---

## 17. Planned, not yet built

These sidebar entries are defined but switched off (`enabled: false`). Their permissions already exist and are assigned to roles.

| Entry | Path | Permission |
|---|---|---|
| Reports | `/reports` | `reports.view` |
| Agreements | `/agreements` | `agreements.view` |
| Banners | `/banners` | `content.update` |
| Pages (CMS) | `/cms` | `content.update` |
| Media | `/media` | `media.manage` |
| Settings | `/settings` | `settings.view` |

Turning one on means adding its route and flipping `enabled` to `true` in [navigation.ts](../../apps/web/src/admin/config/navigation.ts).

---

## 18. Known gaps

Found while writing this document. They are differences between the API, the roles and the screens, not confirmed bugs.

1. **Admin role cannot approve applications.** Approving needs a plan, and the plan list on the application page is only loaded for `programmes.manage`. The Admin role has `applications.review` but not `programmes.manage`, so its plan picker is empty and **Approve** stays disabled. Only Super Admin and Membership Administrator can approve.
2. **API features with no screen yet:**
   - Card replacement and issuing a new card for a membership (`cards.replace`: `POST /admin/cards/{id}/replacement`, `POST /admin/memberships/{id}/cards`).
   - Employee termination and vehicle-change review on applications (`employee-termination`, `vehicle-change-review`).
   - Editing customers (`customers.update` exists; there is no edit form or endpoint in the panel).
   - Re-exporting a batch file after the one-time download.
   - Editing or deactivating membership plans (create only).
3. **Content Manager has almost nothing to do** in the panel today: the content, media and agreements pages are not built, so the role sees only the dashboard and read-only partners and offers.
4. **Corporate and HR administrators** see an empty dashboard apart from "Needs attention", because all its figures need permissions they do not have.
5. **Applications list has no pagination or search**; it loads every application for the chosen status.
6. **Programme assignments and offer partner** are entered as raw IDs, not pickers.
7. **Roles cannot be edited in the panel** (`roles.manage` is not used by any screen).

---

## 19. Appendix: page and API map

All API paths are under `/api/v1`.

| Page | Permission to open | Main API calls |
|---|---|---|
| `/admin/login` | — | `GET /admin/auth/csrf`, `POST /admin/auth/login` |
| `/admin/mfa` | signed in | `GET /admin/auth/mfa`, `POST .../mfa/enroll`, `.../confirm`, `.../verify`, `.../recover` |
| `/admin` | `dashboard.view` | `GET /admin/dashboard` |
| `/admin/programmes` | `programmes.view` | `GET/POST /admin/programmes`, `GET/POST/PUT /admin/corporate-organizations` |
| `/admin/programmes/{id}` | `programmes.view` | `GET/PUT /admin/programmes/{id}`, `POST .../logo`, `GET/POST .../plans`, `GET/PUT .../assignments`, `GET .../report`, `GET .../report.csv`, `GET .../memberships`, `GET/POST .../imports`, `GET .../imports/{import}`, `POST .../imports/{import}/commit` |
| `/admin/applications` | `applications.view` | `GET /admin/applications` |
| `/admin/applications/{id}` | `applications.view` | `GET /admin/applications/{id}`, `GET .../documents/{doc}`, `POST .../documents/{doc}/review`, `POST .../employee-verification`, `POST .../vehicle-verification`, `POST .../review` |
| `/admin/customers` | `customers.view` | `GET /admin/customers` |
| `/admin/customers/new` | `customers.create` | `POST /admin/customers` |
| `/admin/customers/{id}` | `customers.view` | `GET /admin/customers/{id}`, `POST/DELETE .../suspension` |
| `/admin/memberships` | `memberships.view` | `GET /admin/memberships` |
| `/admin/memberships/new` | `memberships.create` | `GET /public/membership-plans`, `GET /admin/cards/summary`, `POST /admin/memberships` |
| `/admin/memberships/{id}` | `memberships.view` | `GET /admin/memberships/{id}`, `POST .../activation`, `POST .../renewals`, `POST/DELETE .../suspension` |
| `/admin/cards` | `cards.view` | `GET /admin/cards`, `GET /admin/cards/summary` |
| `/admin/cards/{id}` | `cards.view` | `GET /admin/cards/{id}`, `GET .../history`, `POST .../assign`, `POST .../unassign`, `POST/DELETE .../block`, `POST .../lost` |
| `/admin/card-batches` | `cards.view` | `GET /admin/card-batches`, `DELETE /admin/card-batches/{id}` |
| `/admin/card-batches/new` | `cards.batch` | `POST /admin/card-batches`, `POST /admin/card-batches/{id}/export` |
| `/admin/partners` | `partners.view` | `GET /admin/partners` |
| `/admin/partners/new` | `partners.create` | `GET /public/categories`, `POST /admin/partners` |
| `/admin/partners/{id}` | `partners.view` | `GET/PATCH/DELETE /admin/partners/{id}`, `PUT .../status` |
| `/admin/offers` | `offers.view` | `GET /admin/offers` |
| `/admin/offers/new` | `offers.create` | `POST /admin/offers` |
| `/admin/offers/{id}` | `offers.view` | `GET/PATCH/DELETE /admin/offers/{id}`, `PUT .../status` |
| `/admin/verification-logs` | `verification-logs.view` | `GET /admin/verification-logs` |
| `/admin/audit-logs` | `audit-logs.view` | `GET /admin/audit-logs` |
| `/admin/admin-users` | `users.view` | `GET/POST /admin/users`, `PUT .../roles`, `PUT .../password`, `DELETE .../mfa`, `GET /admin/roles` |
| `/admin/admin-users/new` | `users.manage` | `POST /admin/users` |
| `/admin/admin-users/roles` | `users.view` | `GET /admin/roles` |
| `/admin/account/password` | signed in | `PUT /admin/auth/password` |

For request and response details see [ENDPOINTS.md](../api/ENDPOINTS.md).
