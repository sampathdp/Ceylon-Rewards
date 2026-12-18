# Ceylon Rewards — API endpoint reference (v1)

Companion to [API-ARCHITECTURE.md](API-ARCHITECTURE.md), which defines the conventions. This file is the
catalogue of what exists **today** and the exact request/response contract of the Phase 4 endpoints.

**It cannot drift:** `tests/Feature/Api/EndpointDocumentationTest.php` fails if a route under `/api/v1` is
missing from the table below, or if the table lists a route that does not exist. Add the row in the same
change as the route.

All paths are under `/api/v1`. Access: **public** = anonymous; **customer** = signed-in customer, either by
website session cookie or by mobile-app bearer token (`Authorization: Bearer crt_...`, see §1a);
**admin** = signed-in admin session *and* the named ability (permission); **admin session** = any signed-in admin.

## 1. Endpoints

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| GET | `/api/v1/public/organizations` | public | Active organizations accepting registration, with public branding and eligibility fields. |
| GET | `/api/v1/public/programmes` | public | Deprecated alias of `/api/v1/public/organizations`. |
| POST | `/api/v1/public/invites/lookup` | public | Check a registration invite link (`invite` secret in the body): the organization it joins, the email it is for and, for a card link, the card it comes with. 409 `invite_invalid` when expired, used or revoked. |
| GET | `/api/v1/public/sites` | public | Published organization websites and their published pages (sitemap source). |
| GET | `/api/v1/public/sites/{site}` | public | Published website shell: organization, website settings, branding, navigation, page list. 404 unless published. |
| GET | `/api/v1/public/sites/{site}/pages/{page}` | public | Published content blocks of one page (published snapshot). |
| GET | `/api/v1/public/sites/{site}/membership` | public | Membership settings, plans and eligibility labels of the organization. |
| GET | `/api/v1/public/sites/{site}/partners` | public | Partners assigned to the organization (paginated). |
| GET | `/api/v1/public/sites/{site}/offers` | public | Offers assigned to the organization (paginated). |
| GET | `/api/v1/me/organization` | customer | Own organization and registration field configuration. |
| GET | `/api/v1/me/organizations` | customer | Organizations the customer belongs to (account organization, memberships, open applications; platform excluded), each with `website_path` when its website is live; `meta.active` = the account's organization. Drives the post-sign-in redirect. |
| GET | `/api/v1/me/programme` | customer | Deprecated alias of `/api/v1/me/organization`. |
| GET | `/api/v1/me/memberships` | customer | Own current and historical memberships. |
| GET | `/api/v1/me/organization/partners` | customer | Organization-scoped partner catalogue. Filters `q`, `category`, `district`, `featured`; `per_page` (max 50). |
| GET | `/api/v1/me/organization/offers` | customer | Organization-scoped offer catalogue. Filters `q`, `category`, `partner`, `featured`, `expiring_within_days`; `per_page` (max 50). |
| GET | `/api/v1/me/organization/offers/{id}` | customer | One running offer visible to the member's organization (404 otherwise). |
| GET | `/api/v1/me/organization/partners/{slug}` | customer | One active partner visible to the member's organization (404 otherwise). |
| GET | `/api/v1/me/programme/partners` | customer | Deprecated alias of `/api/v1/me/organization/partners`. |
| GET | `/api/v1/me/programme/offers` | customer | Deprecated alias of `/api/v1/me/organization/offers`. |
| GET | `/api/v1/me/applications` | customer | Own application history. |
| POST | `/api/v1/me/applications` | customer | Submit an application to the account's organization. |
| GET | `/api/v1/me/applications/{application}` | customer | Own application detail. |
| PUT | `/api/v1/me/applications/{application}` | customer | Resubmit requested information. |
| POST | `/api/v1/me/applications/{application}/documents` | customer | Upload private supporting evidence. |
| GET | `/api/v1/me/applications/{application}/documents/{document}` | customer | Download own private evidence. |
| GET | `/api/v1/admin/organizations` | admin `organizations.view` | List organizations in scope (all with `organizations.manage`, otherwise assigned ones); filters `q`, `status`, `website_status`. |
| POST | `/api/v1/admin/organizations` | admin `organizations.create` | Create an organization; provisions membership settings and a draft website with default pages. |
| GET | `/api/v1/admin/organization-websites` | admin `organization-websites.view` | Organization websites dashboard (status, pages, last publish). |
| GET | `/api/v1/admin/organizations/{organization}` | admin `organizations.view` | Organization detail with counts. |
| PUT | `/api/v1/admin/organizations/{organization}` | admin `organizations.update` | Update details; slug needs `organizations.manage`, status needs `organizations.suspend`. |
| GET | `/api/v1/admin/organizations/{organization}/membership-settings` | admin `organizations.view` | Membership settings (registration, number format, validity, eligibility). |
| PUT | `/api/v1/admin/organizations/{organization}/membership-settings` | admin `organizations.manage` | Replace membership settings. |
| GET | `/api/v1/admin/organizations/{organization}/plans` | admin `organizations.view` | Membership plans of the organization. |
| POST | `/api/v1/admin/organizations/{organization}/plans` | admin `organizations.manage` | Create a plan for the organization. |
| PUT | `/api/v1/admin/organizations/{organization}/plans/{plan}` | admin `organizations.manage` | Update a plan of the organization. |
| GET | `/api/v1/admin/organizations/{organization}/assignments` | admin `organizations.view` | Partner, offer and administrator assignments. |
| PUT | `/api/v1/admin/organizations/{organization}/assignments` | admin `organizations.manage` | Replace assignments. |
| GET | `/api/v1/admin/organizations/{organization}/memberships` | admin `organization-memberships.view` | Memberships of the organization. |
| GET | `/api/v1/admin/organizations/{organization}/report` | admin `organization-reports.view` | Scoped counts and SLA metrics. |
| GET | `/api/v1/admin/organizations/{organization}/report.csv` | admin `organization-reports.view` | Export the scoped application report. |
| GET | `/api/v1/admin/organizations/{organization}/activity` | admin `audit-logs.view` | Audit trail of the organization and its website. |
| GET | `/api/v1/admin/organizations/{organization}/imports` | admin `employee-imports.manage` | List employee imports. |
| POST | `/api/v1/admin/organizations/{organization}/imports` | admin `employee-imports.manage` | Preview an employee CSV import. |
| GET | `/api/v1/admin/organizations/{organization}/imports/{import}` | admin `employee-imports.manage` | View import rows and outcomes. |
| POST | `/api/v1/admin/organizations/{organization}/imports/{import}/commit` | admin `employee-imports.manage` | Commit validated rows as pending evidence. |
| GET | `/api/v1/admin/organizations/{organization}/invites` | admin `organizations.view` | Registration invites made by admins and their state (pending, accepted, revoked, expired). Card links made with batches are not listed. Links are never shown again. |
| POST | `/api/v1/admin/organizations/{organization}/invites` | admin `organizations.manage` | Create a single-use registration link (optional `email`, `name`, `expires_in_days` 1-90, `send_email`). The response holds the `link`, once. |
| POST | `/api/v1/admin/organizations/{organization}/invites/{invite}/revoke` | admin `organizations.manage` | Revoke a pending invite. |
| GET | `/api/v1/admin/organizations/{organization}/website` | admin `organization-websites.view` | Website settings and status. |
| PUT | `/api/v1/admin/organizations/{organization}/website` | admin `organization-websites.manage` | Update website settings (name, tagline, contact, SEO, social links). |
| POST | `/api/v1/admin/organizations/{organization}/website/publish` | admin `organization-websites.publish` | Publish the website (the home page must be published). |
| POST | `/api/v1/admin/organizations/{organization}/website/unpublish` | admin `organization-websites.publish` | Take a published website back to draft. |
| POST | `/api/v1/admin/organizations/{organization}/website/status` | admin `organizations.suspend` | Suspend, archive or restore (to draft) the website. |
| GET | `/api/v1/admin/organizations/{organization}/website/preview` | admin `organization-pages.view` | Draft preview of a page with the site shell (`?page=`), never cached. |
| GET | `/api/v1/admin/organizations/{organization}/branding` | admin `organization-branding.view` | Branding: colours, logos, typography, appearance, allowed fonts. |
| PUT | `/api/v1/admin/organizations/{organization}/branding` | admin `organization-branding.manage` | Replace branding; logos must be the organization's own media. |
| GET | `/api/v1/admin/organizations/{organization}/pages` | admin `organization-pages.view` | Pages with status and unpublished-change flags. |
| POST | `/api/v1/admin/organizations/{organization}/pages` | admin `organization-pages.create` | Create a custom page (draft). |
| PUT | `/api/v1/admin/organizations/{organization}/pages-order` | admin `organization-pages.update` | Reorder pages. |
| GET | `/api/v1/admin/organizations/{organization}/pages/{page}` | admin `organization-pages.view` | Page draft, SEO fields and `lock_version`. |
| PUT | `/api/v1/admin/organizations/{organization}/pages/{page}` | admin `organization-pages.update` | Save the draft; validated blocks only; stale `lock_version` answers 409 `page_conflict`. |
| DELETE | `/api/v1/admin/organizations/{organization}/pages/{page}` | admin `organization-pages.delete` | Delete a custom page (never the home page). |
| POST | `/api/v1/admin/organizations/{organization}/pages/{page}/publish` | admin `organization-pages.publish` | Publish the draft as the public snapshot. |
| POST | `/api/v1/admin/organizations/{organization}/pages/{page}/unpublish` | admin `organization-pages.publish` | Withdraw a page (not the home page of a published site). |
| GET | `/api/v1/admin/organizations/{organization}/navigation` | admin `organization-navigation.view` | Header and footer menus. |
| PUT | `/api/v1/admin/organizations/{organization}/navigation` | admin `organization-navigation.manage` | Replace menus (each item links a page or a safe address). |
| GET | `/api/v1/admin/organizations/{organization}/media` | admin `organization-media.view` | Organization media library with in-use flags. |
| POST | `/api/v1/admin/organizations/{organization}/media` | admin `organization-media.manage` | Upload an image (re-encoded, metadata stripped). |
| PUT | `/api/v1/admin/organizations/{organization}/media/{media}` | admin `organization-media.manage` | Update title and alt text. |
| DELETE | `/api/v1/admin/organizations/{organization}/media/{media}` | admin `organization-media.manage` | Delete unused media (409 `media_in_use` otherwise). |
| GET | `/api/v1/admin/applications` | admin `applications.view` | List assigned applications. |
| GET | `/api/v1/admin/applications/{application}` | admin `applications.view` | View scoped application detail and history. |
| POST | `/api/v1/admin/applications/{application}/review` | admin `applications.review` | Central approve, reject or request information. |
| GET | `/api/v1/admin/applications/{application}/documents/{document}` | admin `applications.view` | Download scoped private evidence. |
| POST | `/api/v1/admin/applications/{application}/documents/{document}/review` | admin `eligibility.verify` | Accept or reject evidence. |
| POST | `/api/v1/admin/applications/{application}/employee-verification` | admin `eligibility.verify` | Verify employee eligibility. |
| POST | `/api/v1/admin/applications/{application}/employee-termination` | admin `applications.review` | Record termination and suspend an active membership. |
| POST | `/api/v1/admin/applications/{application}/vehicle-change-review` | admin `applications.review` | Record a vehicle ownership dispute for manual review. |
| POST | `/api/v1/admin/applications/{application}/vehicle-verification` | admin `eligibility.verify` | Verify latest vehicle record. |
| GET | `/api/v1/health` | public | Readiness probe (database, cache). |
| POST | `/api/v1/public/contact` | public | Submit the contact form. |
| POST | `/api/v1/public/newsletter` | public | Accept and store a normalized newsletter email; repeat submissions are idempotent. |
| GET | `/api/v1/public/partners` | public | Partner directory: active partners only. Filters `category`, `district`, `featured`, `q`. |
| GET | `/api/v1/public/partners/{slug}` | public | One active partner with its active outlets. |
| GET | `/api/v1/public/categories` | public | Active partner categories with their active-partner counts. |
| GET | `/api/v1/public/districts` | public | Districts that have an active outlet of an active partner. |
| GET | `/api/v1/public/offers` | public | Offers running now (status active, inside date window, partner active). Filters `partner`, `category` (slugs), `featured`, `q`, `expiring_within_days`. |
| POST | `/api/v1/verify` | public | Verify a card: body `{token, via?: qr\|nfc}`. Always 200 with one of six verdicts (the sixth, `unassigned`, is a manufactured card nobody holds yet); `member` details only for ACTIVE. Strictly rate limited, never cached, no session. |
| POST | `/api/v1/verify/profile` | customer | Fuller membership profile behind a scan: body `{token, via?}`. Same verdicts and limits as `/verify`; `profile` (name, number, plan, organization, term, photo) only for ACTIVE. Signed-in users only. |
| GET | `/api/v1/verify/photo/{media}` | public (signed, 2 min) | The member photo shown with an ACTIVE verdict; only the current profile photo is reachable. |
| GET | `/api/v1/public/membership-plans` | public | Plans on sale (not paginated: a handful of rows). |
| GET | `/api/v1/auth/csrf` | public | Start the customer session and set the XSRF cookie. |
| POST | `/api/v1/auth/phone/request` | public | Send a code by SMS to a mobile number that is about to register (always 202). |
| POST | `/api/v1/auth/phone/verify` | public | Exchange mobile number + code for a short-lived `phone_verification_token`. |
| POST | `/api/v1/auth/register` | public | Register a customer; needs the `phone_verification_token` for the same number. An optional `invite` (link secret) joins the invite's organization even when its registration is closed, and is used up. |
| POST | `/api/v1/auth/login` | public | Customer login. |
| POST | `/api/v1/auth/otp/request` | public | Send a login code by SMS to a registered mobile number (always 202). |
| POST | `/api/v1/auth/otp/verify` | public | Exchange mobile number + code for a customer session. |
| POST | `/api/v1/auth/logout` | customer | Customer logout. |
| POST | `/api/v1/auth/forgot-password` | public | Request a password reset email. |
| POST | `/api/v1/auth/reset-password` | public | Complete a password reset. |
| POST | `/api/v1/auth/email/verification-notification` | customer | Resend the verification email. |
| GET | `/api/v1/auth/email/verify/{user}/{hash}` | public (signed link) | Verify an email address. |
| GET | `/api/v1/me` | customer | The signed-in customer's profile. |
| PATCH | `/api/v1/me` | customer | Update own profile. |
| PUT | `/api/v1/me/password` | customer | Change own password. |
| GET | `/api/v1/me/business` | customer | The caller's own business profile (404 if none). Includes `status`: `draft` = waiting for approval. |
| POST | `/api/v1/me/business` | customer | Submit a business: `business_name`, optional `legal_name`, `description`, `website_url`, `category_ids`, `contact_phone`, `contact_email`. Created as a hidden `draft` (`source=self`) for admin approval; one per user (409 `business_exists`). |
| PATCH | `/api/v1/me/business` | customer | Edit own business (same fields). Slug, status and featured cannot be set; 403 `business_suspended` when suspended. |
| GET | `/api/v1/me/photo` | customer | Stream own profile photo (private file; no public URL). |
| POST | `/api/v1/me/photo` | customer | Upload own profile photo (multipart `photo`; JPEG/PNG/WebP, 2 MB, 256-4096 px; stored re-encoded as an 800 px square). |
| DELETE | `/api/v1/me/photo` | customer | Remove own profile photo. |
| POST | `/api/v1/me/email` | customer | Start an email change (`email`, `current_password`); a confirmation link goes to the new address. Always 202. |
| GET | `/api/v1/auth/email/change/{user}/{hash}` | public (signed link) | Confirm an email change; redirects to the account profile page. |
| GET | `/api/v1/me/membership` | customer | Own membership with its effective status (`data` is null if none). |
| GET | `/api/v1/me/card` | customer | Own digital card face: holder name, membership number, plan, expiry, status, `qr_available`. |
| POST | `/api/v1/me/card/qr` | customer | Issue a new QR credential for own card (replaces any earlier QR). Refused 409 unless the membership is active and in term and the card is usable. |
| GET | `/api/v1/me/notifications` | customer | Own in-app notifications. |
| POST | `/api/v1/me/notifications/{notification}/read` | customer | Mark an own notification read. |
| POST | `/api/v1/me/notifications/read-all` | customer | Mark every own unread in-app notification read. |
| POST | `/api/v1/auth/tokens` | public | Mobile app: exchange email + password + `device_name` for a customer bearer token (201). Existing customers only. |
| POST | `/api/v1/auth/tokens/otp/request` | public | Mobile app: send a login code by SMS to a registered number (always 202). No session. |
| POST | `/api/v1/auth/tokens/otp` | public | Mobile app: exchange phone + code + `device_name` for a customer bearer token (201). |
| POST | `/api/v1/auth/tokens/forgot-password` | public | Mobile app: request a password reset email (always 202). No session. |
| DELETE | `/api/v1/auth/tokens/current` | customer (bearer) | Mobile app: revoke the token that made the request (sign this device out). |
| GET | `/api/v1/admin/auth/csrf` | public | Start the admin session and set the XSRF cookie. |
| POST | `/api/v1/admin/auth/login` | public | Password step; returns 202 with `mfa_state` and a pending admin session. |
| POST | `/api/v1/admin/auth/logout` | admin session | Admin logout. |
| GET | `/api/v1/admin/auth/mfa` | admin session | MFA state: enroll, challenge or ready. |
| POST | `/api/v1/admin/auth/mfa/enroll` | admin session | Start TOTP enrollment and return a one-time provisioning URI and secret. |
| POST | `/api/v1/admin/auth/mfa/confirm` | admin session | Confirm TOTP enrollment; show one-time recovery codes. |
| POST | `/api/v1/admin/auth/mfa/verify` | admin session | Complete login with TOTP. |
| POST | `/api/v1/admin/auth/mfa/recover` | admin session | Complete login with one unused recovery code. |
| GET | `/api/v1/admin/auth/me` | admin session | The signed-in admin and their abilities. |
| PUT | `/api/v1/admin/auth/password` | admin session | Change own password. |
| GET | `/api/v1/admin/users` | `users.view` | List admin users. |
| POST | `/api/v1/admin/users` | `users.manage` | Create an admin user. |
| PUT | `/api/v1/admin/users/{adminUser}/roles` | `users.manage` | Replace an admin's roles. |
| PUT | `/api/v1/admin/users/{adminUser}/password` | `users.manage` | Set another admin's password. Only for admins whose permissions you fully hold; ends their sessions. |
| DELETE | `/api/v1/admin/users/{adminUser}/mfa` | `users.manage` | Reset a colleague's MFA after verified-manager password re-entry; invalidates prior MFA sessions. |
| GET | `/api/v1/admin/roles` | `users.view` | List roles. |
| GET | `/api/v1/admin/customers` | `customers.view` | List customers. Filters `status`, `q` (email prefix). |
| POST | `/api/v1/admin/customers` | `customers.create` | Create a customer (registration details, no SMS check of the mobile number). The ID is generated. Multipart when a `photo` is sent. |
| GET | `/api/v1/admin/customers/{customer}` | `customers.view` | One customer. |
| POST | `/api/v1/admin/customers/{customer}/suspension` | `customers.suspend` | Suspend a customer. |
| DELETE | `/api/v1/admin/customers/{customer}/suspension` | `customers.suspend` | Reinstate a customer. |
| GET | `/api/v1/admin/partners` | `partners.view` | List partners. Filters `status`, `category`, `featured`, `source` (`self` = owner-submitted, the approval queue), `q` (full-text, min 3 chars), sort. Activating a self-submitted draft notifies the owner in-app. |
| POST | `/api/v1/admin/partners` | `partners.create` | Create a partner (always as draft). |
| GET | `/api/v1/admin/partners/{partner}` | `partners.view` | One partner. |
| PATCH | `/api/v1/admin/partners/{partner}` | `partners.update` | Partial update (profile, categories). |
| PUT | `/api/v1/admin/partners/{partner}/status` | `partners.update` | Move through the partner lifecycle. |
| DELETE | `/api/v1/admin/partners/{partner}` | `partners.delete` | Soft-delete a non-active partner. |
| GET | `/api/v1/admin/offers` | `offers.view` | List partner offers. Filters `partner`, `status`, `featured`, `q` (title prefix), sort. |
| POST | `/api/v1/admin/offers` | `offers.create` | Create an offer (always as draft). |
| GET | `/api/v1/admin/offers/{offer}` | `offers.view` | One offer. |
| PATCH | `/api/v1/admin/offers/{offer}` | `offers.update` | Partial update. |
| PUT | `/api/v1/admin/offers/{offer}/status` | `offers.update` | Publish, pause or end an offer. |
| DELETE | `/api/v1/admin/offers/{offer}` | `offers.delete` | Delete a draft offer. |
| GET | `/api/v1/admin/memberships` | `memberships.view` | List memberships. Filters `status`, `plan`, `expires_before`, `q` (number or email prefix), sort. |
| POST | `/api/v1/admin/memberships` | `memberships.create` | Create a membership for a customer: active by default, or `status: pending` to activate later. |
| GET | `/api/v1/admin/memberships/{membership}` | `memberships.view` | One membership with history and renewals. |
| POST | `/api/v1/admin/memberships/{membership}/activation` | `memberships.create` | Activate a pending membership: the term starts now and the purchase is recorded. |
| POST | `/api/v1/admin/memberships/{membership}/renewals` | `memberships.renew` | Renew (extend by one plan term). |
| POST | `/api/v1/admin/memberships/{membership}/suspension` | `memberships.suspend` | Suspend a membership. |
| DELETE | `/api/v1/admin/memberships/{membership}/suspension` | `memberships.suspend` | Lift a suspension. |
| GET | `/api/v1/admin/card-batches` | `cards.view` | Manufactured card batches, paginated, each with its `organization`. Filter `organization` (public id). |
| POST | `/api/v1/admin/card-batches` | `cards.batch` | Generate a batch of UNASSIGNED physical cards in one transaction. Body `{organization?, quantity, manufacturer?, notes?}`; `organization` is a public id the admin may access (omitted = platform organization, unknown = 404). Card numbers and the batch code carry the organization's card prefix (`CR-0001`, `CR-BATCH-2026-001` for the platform; `ACME-0001`, `ACME-BATCH-2026-001` for `acme`). Every card also gets its own single-use registration link (no time limit; it ends when someone registers with it or the card is given to someone else). Returns the batch plus a one-time `export_ticket`. |
| GET | `/api/v1/admin/card-batches/{batch}` | `cards.view` | One batch. |
| DELETE | `/api/v1/admin/card-batches/{batch}` | `cards.batch` | Delete a batch and its cards, only while every card is untouched stock (never assigned, replaced or scanned). Otherwise 409. Audited. |
| POST | `/api/v1/admin/card-batches/{batch}/export` | `cards.export` | Manufacturer CSV (card number, URL for QR and NFC, status, registration link). Body `{ticket}`; works once, for the generating admin, 30 minutes. Audited. |
| GET | `/api/v1/admin/cards/summary` | `cards.view` | Card counts per status. |
| GET | `/api/v1/admin/cards/{card}/history` | `cards.view` | Holders (assignments) and lifecycle events of a card. |
| POST | `/api/v1/admin/cards/{card}/assign` | `cards.assign` | Give an UNASSIGNED card to an existing membership. Body `{membership, reason?}`. A card from another organization's batch is refused with 409 `card_organization_mismatch`. |
| POST | `/api/v1/admin/cards/{card}/unassign` | `cards.assign` | Take an ACTIVE card back; it becomes UNASSIGNED, history kept. |
| GET | `/api/v1/admin/cards` | `cards.view` | List cards. Filters `status`, `kind`, `batch`, `organization` (public id; cards from its batches), `q` (card number, membership number, holder name or phone; prefix match). Holder name for staff only; no credentials, no token search. |
| GET | `/api/v1/admin/cards/{card}` | `cards.view` | One card. |
| POST | `/api/v1/admin/memberships/{membership}/cards` | `cards.replace` | Issue the physical card; the QR and NFC addresses are returned once. |
| POST | `/api/v1/admin/cards/{card}/replacement` | `cards.replace` | Replace a physical card: the old one becomes REPLACED. A new secret is returned once, or pass `replacement_card` (an UNASSIGNED card of the member's own organization, needs `cards.assign`) to use a manufactured one. |
| POST | `/api/v1/admin/cards/{card}/block` | `cards.block` | Block a card (takes effect on the next scan). |
| DELETE | `/api/v1/admin/cards/{card}/block` | `cards.block` | Unblock a blocked card. |
| POST | `/api/v1/admin/cards/{card}/lost` | `cards.block` | Mark a card lost. |
| GET | `/api/v1/admin/dashboard` | `dashboard.view` | Headline counts for the admin home: customers, memberships (incl. expiring in 30 days), cards by status, partners, offers, scans in the last 24 hours and 7 days. Counts only, no personal data. |
| GET | `/api/v1/admin/audit-logs` | `audit-logs.view` | Audit trail, cursor-paginated. Filters `action`, `subject_type`, `actor`, `from`, `to`. |
| GET | `/api/v1/admin/verification-logs` | `verification-logs.view` | Card verification attempts with opaque row IDs, cursor-paginated. Filters `result`, `channel`, `partner`, `from`, `to`. |

## 1a. Mobile-app authentication (bearer tokens)

The customer mobile app (`apps/mobile`) cannot use the website's cookie session, so it signs in at
`POST /auth/tokens` (email + password) or `POST /auth/tokens/otp` (phone + SMS code), always with a
`device_name`. The response is `201`:

```json
{"success": true, "data": {"token_type": "Bearer", "access_token": "crt_…", "expires_at": "2027-06-11T10:00:00Z",
 "idle_timeout_days": 30, "customer": {"id": "01J…", "email": "…", "first_name": "…"}}}
```

Every **customer** route then accepts `Authorization: Bearer crt_…`. With a bearer header the request starts
no session, reads and sets no cookie and needs no CSRF token, and only the token guard is consulted (a cookie
sent alongside is ignored). Rules:

- Only a SHA-256 hash of the token is stored. Lost tokens cannot be shown again; sign in again.
- A token ends after 30 days without use (`MOBILE_TOKEN_IDLE_DAYS`) or 180 days after sign-in
  (`MOBILE_TOKEN_ABSOLUTE_DAYS`), on `DELETE /auth/tokens/current`, when the password is changed
  (other devices only) or reset (all devices), and when the account is suspended. At most 10 devices
  (`MOBILE_TOKEN_MAX_PER_USER`); signing in on an 11th drops the least recently used.
- Failures are the same as the website's: `401 invalid_credentials` / `401 invalid_otp`, rate limited
  by the same `auth-login` / `auth-otp-*` limiters. An expired or revoked token is `401 unauthenticated`.
- There is no registration, refresh or admin token endpoint.

## 2. Response shapes

Success, single or created (`201` adds a `Location` header; deletes answer `204` with no body):

```json
{ "success": true, "data": { "id": "01J9...", "slug": "lotus-spa" } }
```

Success, offset-paginated collection (admin lists and the public directory):

```json
{
  "success": true,
  "data": [ { "...": "..." } ],
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" },
  "meta": { "current_page": 1, "per_page": 24, "total": 52, "last_page": 3 }
}
```

Success, cursor-paginated collection (`audit-logs`, `verification-logs`: tables that only grow):
`meta` has `per_page`, `next_cursor`, `prev_cursor` and **no** `total`. Pass `?cursor=<next_cursor>` for the next page.

Errors are always RFC 9457 `application/problem+json` with `success: false`, a stable machine-readable `code`
and the `request_id`. Never a stack trace, SQL, file path or class name, in any environment:

```json
{
  "success": false,
  "type": "https://api.ceylonrewards.lk/problems/validation-failed",
  "title": "Validation failed",
  "status": 422,
  "detail": "One or more fields are invalid.",
  "code": "validation_failed",
  "request_id": "01J9…",
  "errors": { "business_name": ["The business name field is required."] }
}
```

| Status | `code` | When |
| --- | --- | --- |
| 401 | `unauthenticated`, `session_expired` | No or expired session. |
| 403 | `forbidden` | Signed in but lacking the ability, or a record rule refuses (e.g. deleting an active partner). |
| 404 | `not_found` | Missing, soft-deleted, or not visible to the caller. Numeric ids are never accepted. |
| 409 | `invalid_status_transition`, `already_active_membership`, `membership_not_renewable`, `membership_term_ended`, `plan_not_active`, `customer_not_active`, `partner_not_active`, `offer_window_closed`, `offer_expired` | The request is valid but the record's state forbids it. |
| 422 | `validation_failed` | Bad field, filter, sort or pagination value. |
| 429 | `rate_limited` | Throttled; see `Retry-After`. |
| 5xx | `server_error` | Generic message; use `request_id` to find the log line. |

## 3. Collections: pagination, filtering, search, sorting

- **Always paginated.** `per_page` defaults to 24 and is capped (100 admin, 50 public); `page` ≥ 1. Out-of-range → 422.
- **Filters are allow-listed and validated**: enum filters accept only their enum values, ids must be 26-character
  public ids, dates must parse. Anything else is a 422, never passed to the database. Unknown query keys are ignored.
- **Sorting**: `sort=name,-created_at` (leading `-` = descending), only columns listed per endpoint; `id` is always the
  final tiebreaker so pages never repeat or skip rows.
- **Search `q`** is bound as a parameter and LIKE wildcards are escaped. Partners use the `ft_partners_search`
  FULLTEXT index (min 3 characters, natural-language mode, so `+ - * " ( )` have no special meaning). Memberships,
  customers and offers use **prefix** matching on indexed columns (`membership_number`, `email`) — a leading wildcard
  would defeat the index.
- Lists load their relations with fixed eager-loading, so the query count does not grow with the page size
  (asserted by tests for every list).

## 4. Business rules enforced by the API

| Area | Rule |
| --- | --- |
| Partners | Created as `draft`; `status` is changed only through `PUT …/status` along the allowed transitions; first activation stamps `published_at`; only non-active partners can be deleted (soft); a deleted partner's slug stays reserved. |
| Offers | Created as `draft`; can only go live while the partner is `active` and before `ends_at`; an `expired` offer is read-only; only drafts can be deleted. |
| Memberships | One live (pending/active/suspended) membership per customer. A membership is created `active` (purchase recorded at once) or `pending` (no benefits, no purchase record until `POST …/activation`). Activation counts the term from that moment, or from a future scheduled start. The end date is `start + plan.duration_months` (any whole number of months from 1 to 120, added without month-end overflow); the term is start-inclusive, end-exclusive, so at the exact end instant the membership is over. Renewing an active membership extends from its current end, an expired one restarts from now (and is refused if a newer live membership exists); suspended/pending/cancelled memberships cannot be renewed; a suspension cannot be lifted at or after the end of the term. Status is always decided on the server from the database and the clock: `records:expire` (hourly) stores `expired` for active **and suspended** memberships past their end, and every read and every card verification checks the dates itself, so a late job never lets an expired member through. Every status change writes a `membership_status_history` row (who, why) and an audit entry. |
| Audit | Every create/update/status change/delete above writes an `audit_logs` row in the same transaction; secrets are scrubbed; unchanged updates write nothing. |

## 5. What responses never contain

Internal numeric ids (only public ULIDs), password hashes, remember tokens, hashed IPs, card credentials or hashes,
customer date of birth or address, partner contacts, agreements or legal names in **public** resources. Resources are
explicit field lists (`app/Modules/*/Http/Resources`); relations appear only when the controller loaded them.

## 6. Background work

Domain events (`MembershipActivated`, `MembershipRenewed`, `MembershipSuspended`) are dispatched after the database
transaction commits. `NotifyCustomerOfMembershipChange` handles them on the `notifications` queue and writes an
in-app notification. Queue names (`App\Shared\Queue\Queues`): `mail`, `notifications`, `media`, `reports`, plus
`default`. Run workers in priority order: `php artisan queue:work --queue=mail,notifications,default,media,reports`.
Jobs and listeners use `RetriesSafely` (3 tries, 10 s / 60 s / 300 s backoff, after-commit, payload-free failure log).

## 7. Logging

One structured line per API request (`api.request`: method, route name and pattern, status, duration, actor type and
public id, request id). No bodies, headers, cookies, query strings or concrete paths. All channels redact keys that look
like secrets or personal data (`password`, `token`, `authorization`, `cookie`, `credential`, `qr`, `card_number`,
`email`, `phone`, …) before writing. Set `LOG_JSON=true` for one JSON object per line.
