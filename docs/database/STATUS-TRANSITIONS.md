# Status Design and Allowed Transitions

Every status is a lowercase `snake_case` string, stored in a `VARCHAR(20)` column guarded by a database `CHECK` constraint and mirrored by a PHP backed enum under `app/Modules/*/Enums` (or `app/Shared/Enums`). Statuses are never free text, never booleans in disguise, and never encoded in two columns.

- The **enum** owns the allowed moves (`canTransitionTo`, `allowedTransitions`, `isTerminal`).
- The **database** owns the vocabulary (CHECK) and the invariants that must hold at all times (generated unique columns, FKs).
- This **document** is the contract. `StatusTransitionsTest` parses the lists below and fails if an enum disagrees; `SchemaIntegrityTest` fails if a CHECK constraint disagrees with an enum.
- Every transition is performed by a transactional Action that writes the history row (`*_status_history` / `*_events`) in the same transaction. A transition not listed here is a bug.
- A state with no outgoing arrows is **terminal**: the way forward is a new row (a renewal, a new card, a new agreement), never a resurrection.

Notation: `from` → `to`, `to`. Format is machine-checked.

### MembershipStatus

Table `memberships`. History in `membership_status_history` (who/when/why). `pending`, `active` and `suspended` are the **live** states: a customer may have only one membership in them at a time (generated column `live_slot`).

- `pending` → `active`, `cancelled`
- `active` → `suspended`, `expired`, `cancelled`
- `suspended` → `active`, `expired`, `cancelled`
- `expired` → `active`
- `cancelled` → *(terminal)*

Notes: `expired → active` is a renewal after lapse (a `membership_renewals` row extends `expires_at` in the same transaction). `active → expired` is normally performed by `records:expire` when `expires_at` has passed (history row has no actor). Suspended memberships also expire when their term ends (`suspended → expired`, by `records:expire`). A `pending` membership has no term yet and is never expired; `pending → active` is the admin activation. A membership is only *entitled* to benefits when it is `active` **and** inside its term (`Membership::entitled()`); status alone is not trusted.

### CardStatus

Table `membership_cards`. History in `membership_card_events`. A membership has at most one `active` card (generated column `live_slot`). `replaced` ⇔ `replaced_by_card_id` is set (CHECK).

- `pending` → `active`, `blocked`, `lost`, `replaced`
- `active` → `blocked`, `lost`, `replaced`, `unassigned`
- `blocked` → `active`, `lost`, `replaced`
- `lost` → `replaced`
- `replaced` → *(terminal)*
- `unassigned` → `active`

Notes: `unassigned` = manufactured in a batch, held by no membership (`membership_id` is NULL exactly when the status is `unassigned`, CHECK). It only moves to `active` (assign), and an `active` card can return to `unassigned` (unassign); every holder is kept in `card_assignments`. `pending` = issued/printed, not yet activated by the member. `blocked` is reversible (suspected misuse, found card). `lost` is never reactivated; the member gets a replacement and the old card becomes `replaced` pointing to it. Replacement is one transaction: new card created `pending` → old `replaced` (+link) → new `active`. The membership status is unaffected throughout. A card verifies as valid only if it is `active` **and** its membership is currently entitled.

### PartnerStatus

Table `partners`. Only `active` partners appear publicly.

- `draft` → `active`, `inactive`
- `active` → `inactive`, `suspended`
- `inactive` → `active`, `suspended`
- `suspended` → `active`, `inactive`

Notes: `inactive` = voluntarily paused / ended relationship; `suspended` = Ceylon Rewards action (dispute, breach). `published_at` records the first activation. Archiving is soft deletion (`deleted_at`), not a status. Moving back to `draft` is not allowed once a partner has been public.

### LocationStatus

Table `partner_locations`.

- `active` → `inactive`
- `inactive` → `active`

### AgreementStatus

Table `partner_agreements`. History in `partner_agreement_events`. At most one `active` agreement per partner (generated column `active_slot`).

- `draft` → `active`, `terminated`
- `active` → `expired`, `terminated`
- `expired` → *(terminal)*
- `terminated` → *(terminal)*

Notes: renewal is a **new** agreement (new reference) so the old terms stay intact. `terminated` requires `terminated_at` (CHECK). Rule enforced by the Offers/Discounts actions: a discount or offer can only be `active` while its partner is `active` and has an `active` agreement covering the window.

### LifecycleStatus

Shared by `partner_discounts`, `partner_offers`, `special_offers` and `website_banners`.

- `draft` → `active`
- `active` → `paused`, `expired`
- `paused` → `active`, `expired`
- `expired` → *(terminal)*

Notes: **expired offers never stay active.** Two independent safeguards: (1) the `active()` scope on every one of these models also requires `starts_at <= now < ends_at`, so a stale `status` is never shown publicly; (2) `records:expire` (hourly) rewrites `active` rows past `ends_at` to `expired`. To run something again, duplicate it as a new draft.

### UserStatus

Table `users`.

- `active` → `suspended`, `anonymized`
- `suspended` → `active`, `anonymized`
- `anonymized` → *(terminal)*

Notes: users are never hard-deleted (history tables reference them). A data-erasure request moves the account to `anonymized`, overwriting personal fields (email, phone, profile) in place.

### PageStatus

Table `website_pages`.

- `draft` → `published`
- `published` → `draft`, `archived`
- `archived` → `draft`

### ContactMessageStatus

Table `contact_messages`.

- `new` → `read`, `replied`, `spam`, `archived`
- `read` → `replied`, `spam`, `archived`
- `replied` → `archived`
- `spam` → `read`, `archived`
- `archived` → `read`

### NotificationStatus

Table `notifications`.

- `queued` → `sent`, `failed`
- `failed` → `queued`
- `sent` → *(terminal)*

## Statuses without transitions (plain vocabularies)

These columns are constrained to a fixed list but have no lifecycle: `users.type` (`customer`, `admin`; immutable), `media_files.visibility`, `membership_renewals.kind`, `discount_rules.kind`, `partner_discounts.type`, `offer_media.role`, `verification_logs.channel` / `result`, `website_sections.type`, `contact_messages.kind`, `notifications.channel`, `partner_social_links.platform`, `social_links.platform`, and the event-type columns of the history tables.
