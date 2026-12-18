# Entity Relationship Design

Phase 2 database design. MySQL 8.4, InnoDB, `utf8mb4`, all instants in UTC. 50 tables: 14 domains plus Laravel's cache/jobs tables.

Companion documents (kept honest by tests):

- [DATABASE-DICTIONARY.md](DATABASE-DICTIONARY.md): every column, foreign key (with delete rule), index, unique and CHECK constraint. **Generated** from the live schema.
- [INDEX-STRATEGY.md](INDEX-STRATEGY.md): why each index exists, and which ones were deliberately not created.
- [STATUS-TRANSITIONS.md](STATUS-TRANSITIONS.md): every status vocabulary and its allowed transitions.
- The diagrams at the bottom of this file are **generated** (`php artisan docs:database`); the text above them is hand-written.

> This phase refines Phase 0 [DATABASE-ARCHITECTURE.md](DATABASE-ARCHITECTURE.md). Where they differ, this document wins (see "Changes to Phase 0" below).

## 1. Domains and tables

| Domain | Tables |
| --- | --- |
| Geography | `provinces`, `districts` |
| Identity | `users`, `customer_profiles`, `admin_profiles` |
| Authorization | `roles`, `permissions`, `role_permissions`, `user_roles` |
| Media | `media_files` |
| Membership | `membership_plans`, `membership_plan_benefits`, `memberships`, `membership_status_history`, `membership_renewals` |
| Cards | `membership_cards`, `membership_card_events` |
| Partners | `partner_categories`, `partners`, `partner_category_assignments`, `partner_locations`, `partner_location_hours`, `partner_contacts`, `partner_social_links`, `partner_gallery_media` |
| Discounts | `partner_discounts`, `partner_discount_locations`, `discount_rules` |
| Offers | `partner_offers`, `special_offers`, `special_offer_partners`, `offer_media` |
| Agreements | `partner_agreements`, `partner_agreement_events` |
| Verification | `verification_logs` |
| Content | `website_pages`, `website_sections`, `website_banners`, `website_settings`, `social_links` |
| Communication | `contact_messages`, `notifications` |
| Security | `audit_logs`, `authentication_events` |

Tables the brief did not list but the design needs: `provinces`, `districts` (reference data instead of repeated place names), `partner_location_hours` (opening hours as rows, not text), `partner_discount_locations`, `special_offer_partners`, `partner_gallery_media` (link tables).

## 2. Design decisions

### Identity: one credential table, type enforced by the database

`users` holds credentials for both customers and admins, discriminated by an immutable `type`. Phase 0 argued for two tables so that "a customer can never become privileged through a data bug". We keep that guarantee with constraints instead of table separation:

- `customer_profiles(user_id, user_type)` and `admin_profiles(user_id, user_type)` carry a constant `user_type` (CHECK) and a composite FK onto `users(id, type)` with `ON UPDATE RESTRICT`. A customer profile can only exist for a `customer` user and an admin profile only for an `admin` user, and a user's type cannot be changed once a profile exists.
- **Every table that must belong to a customer or an admin references the profile table, not `users`.** `memberships.customer_id → customer_profiles.user_id` means an admin account cannot hold a membership; `user_roles.user_id → admin_profiles.user_id` means a customer cannot be given a role. No trigger or application check is involved.
- Names live once: `customer_profiles.first_name/last_name`, `admin_profiles.display_name`. Nothing else stores a person's name; every other table points at the user.
- Authentication (Phase 3) will use two guards with the same `users` provider scoped by `type`.

### Identifiers

| Kind | Column | Exposed? |
| --- | --- | --- |
| Internal key | `id BIGINT UNSIGNED` (clustered, compact, insert-ordered; all FKs) | **Never** (not in URLs, APIs or logs shown to users) |
| Public key | `public_id CHAR(26)` ULID, unique | Yes: the only identifier in URLs and API payloads. Set once by the `HasPublicId` trait; not mass-assignable. |
| Slug | `slug` (partners, categories, campaigns, pages) | Yes: human URLs. Unique; stays reserved after soft-delete. |
| Printable reference | `membership_number` (`CRM-XXXXXXXX`), `card_number` (16 digits, Luhn), agreement `reference` | On cards/contracts. **References, never authenticators.** |
| Secret credential | QR/NFC token: 128-bit random, only `SHA-256` stored (`membership_cards.credential_hash`) | The token is shown once at issuance; carries no personal data; the database never holds it |

Reference/link tables (`provinces`, `districts`, pure pivots) have no public id because they are never addressed individually from outside.

### Timestamps

`created_at`/`updated_at` (Laravel `TIMESTAMP`, UTC) on mutable rows. **Domain instants are `DATETIME` UTC** (`starts_at`, `expires_at`, `ends_at`, `issued_at`, `activated_at`, `purchased_at`, `verified_at`, `sent_at`...), because `TIMESTAMP` overflows in 2038 and these values live for years; a test enforces it. Append-only tables have `created_at` only (no `updated_at`, since they never change). A timestamp column exists only if some rule or query uses it.

### Statuses

Strings + `CHECK` + PHP enum + documented transition table ([STATUS-TRANSITIONS.md](STATUS-TRANSITIONS.md)). Chosen over MySQL `ENUM` because altering a MySQL enum rewrites the table and its order is invisible in code. Each lifecycle with a history need has its own trail table instead of a `status_changed_at` column.

### Soft deletes: two tables only

`partners` and `partner_locations`: they are publicly addressable and referenced by history, so an accidental delete must be recoverable and old links must 404 cleanly. Everything else either is never deleted (memberships, cards, agreements, plans: they end by **status**), is append-only (history/logs), is a pure child (removed with its parent), or is reference data. Users are anonymized, not deleted. A test fails if `deleted_at` appears anywhere else.

### Referential actions

| Action | Where | Why |
| --- | --- | --- |
| `RESTRICT` (default) | Almost everything, **always** for history/audit/verification tables and anything with legal or financial meaning | Deleting a parent can never silently erase or orphan history. Verified by `test_history_tables_never_cascade_or_null_out`. |
| `CASCADE` | 15 pure child links, listed in `test_cascade_is_limited_to_pure_child_rows` (e.g. `partner_contacts → partners`, `role_permissions → roles`, `website_sections → website_pages`, `offer_media → offers`) | The child has no meaning without the parent and no history value. Adding a cascade requires changing that test, i.e. a deliberate decision. |
| `SET NULL` | Display-only references: `partners.logo_media_file_id`, content `updated_by_user_id`, `partner_offers.partner_discount_id`, `media_files.uploaded_by_user_id`, `user_roles.assigned_by_user_id` | Losing the link must not block or destroy the row. Never on history/audit. |

### Normalization (3NF) checks

- No category, district, plan or person name is copied anywhere (tests assert the absence of `plan_name`, `category_name`, `customer_name` ... columns).
- `memberships` has no plan name or price. The price actually paid is an **immutable** `membership_renewals` row (the justified historical snapshot the brief asked for).
- `partners` holds no location, phone, category or discount text: locations, hours, contacts, categories, social links and discounts are child tables.
- Discount rules, opening hours, plan benefits and offer terms are rows, not arrays/JSON.
- One controlled denormalization: `memberships.expires_at`/`starts_at` hold the **current** term (needed for indexed expiry sweeps and the entitlement check), while `membership_renewals` holds the immutable history of how each term was bought. They are updated together in one Action; a future consistency test/report compares them.
- JSON appears in exactly one column: `audit_logs.old_values`/`new_values` (point-in-time snapshots, ADR-0010).

### Invariants the database enforces itself

| Rule | Mechanism |
| --- | --- |
| A customer has at most one live (pending/active/suspended) membership | generated `memberships.live_slot` + `UNIQUE(customer_id, live_slot)` |
| A membership has at most one active card | generated `membership_cards.live_slot` + unique |
| A partner has at most one primary location / primary category | generated `primary_slot` + unique (two tables) |
| A partner has at most one active agreement | generated `partner_agreements.active_slot` + unique |
| Customer profile only for customer users; admin profile / role only for admins | composite FK + CHECK; FK to the profile tables |
| Discount carries exactly the fields its type needs (percent 0-100, fixed amount + currency, custom text) | CHECK `value_matches_type` |
| Offer media belongs to exactly one of partner offer / special offer | two real FKs + CHECK `one_owner` |
| A card is `replaced` iff it points to its replacement | CHECK `replaced_link` |
| Windows are sane (`ends_at > starts_at`, `expires_at > starts_at`, renewals extend the term) | CHECKs |
| Status vocabulary | CHECK per status column (mirrors the PHP enum, tested) |
| Append-only history | no `updated_at`; models throw on update/delete (`AppendOnly`); app DB user gets INSERT/SELECT only on logs in production |

### Public vs private data in QR / NFC

The QR/NFC payload is only the opaque 128-bit token. It encodes no id, name, email, phone or password, and the database stores only its hash, so neither the card nor a database leak reveals personal data. A verification response contains only what the verification module is allowed to return (designed in the Verification phase); `verification_logs` stores a hashed IP and, for unknown tokens, nothing identifying at all.

## 3. Relationship summary (cardinality)

Notation: `1` exactly one, `0..1` optional, `*` many.

| Parent | Child | Cardinality | Delete rule |
| --- | --- | --- | --- |
| `users` | `customer_profiles` | 1 : 0..1 (only `customer` type) | RESTRICT |
| `users` | `admin_profiles` | 1 : 0..1 (only `admin` type) | RESTRICT |
| `admin_profiles` | `roles` (via `user_roles`) | * : * | RESTRICT |
| `roles` | `permissions` (via `role_permissions`) | * : * | CASCADE |
| `customer_profiles` | `memberships` | 1 : * (at most 1 live) | RESTRICT |
| `membership_plans` | `memberships` | 1 : * | RESTRICT |
| `membership_plans` | `membership_plan_benefits` | 1 : * | CASCADE |
| `memberships` | `membership_status_history` | 1 : * (append-only) | RESTRICT |
| `memberships` | `membership_renewals` | 1 : * (append-only) | RESTRICT |
| `memberships` | `membership_cards` | 1 : * (at most 1 active) | RESTRICT |
| `membership_cards` | `membership_card_events` | 1 : * (append-only) | RESTRICT |
| `membership_cards` | `membership_cards` (`replaced_by_card_id`) | 1 : 0..1 | RESTRICT |
| `membership_cards` | `verification_logs` | 1 : * (card nullable for unknown tokens) | RESTRICT |
| `partners` | `partner_locations` | 1 : * (at most 1 primary) | RESTRICT |
| `partner_locations` | `partner_location_hours` | 1 : * | CASCADE |
| `partners` | `partner_categories` (via `partner_category_assignments`) | * : * (at most 1 primary) | partner side CASCADE, category side RESTRICT |
| `partners` | `partner_contacts`, `partner_social_links`, `partner_gallery_media` | 1 : * | CASCADE |
| `partners` | `partner_discounts` | 1 : * | RESTRICT |
| `partner_discounts` | `discount_rules` | 1 : * | CASCADE |
| `partner_discounts` | `partner_locations` (via `partner_discount_locations`) | * : * (no rows = all outlets) | CASCADE |
| `partners` | `partner_offers` | 1 : * | RESTRICT |
| `partner_discounts` | `partner_offers` | 1 : * (optional link) | SET NULL |
| `special_offers` | `partners` (via `special_offer_partners`) | * : * | CASCADE / RESTRICT |
| `partner_offers` / `special_offers` | `offer_media` | 1 : * each (exactly one owner) | CASCADE |
| `media_files` | `offer_media`, `partner_gallery_media`, `partner_agreements` | 1 : * | RESTRICT |
| `media_files` | `partners` (logo, cover), `customer_profiles` (photo), `website_*` | 1 : * | SET NULL |
| `partners` | `partner_agreements` | 1 : * (at most 1 active) | RESTRICT |
| `partner_agreements` | `partner_agreement_events` | 1 : * (append-only) | RESTRICT |
| `partners`, `partner_locations` | `verification_logs` | 1 : * (nullable) | RESTRICT |
| `provinces` | `districts` | 1 : * | RESTRICT |
| `districts` | `partner_locations`, `customer_profiles` | 1 : * | RESTRICT |
| `website_pages` | `website_sections` | 1 : * | CASCADE |
| `users` | `notifications` | 1 : * | RESTRICT |
| `users` | `audit_logs`, `authentication_events` (actor/subject) | 1 : * (nullable) | RESTRICT |

## 4. Changes to Phase 0

| Phase 0 | Phase 2 | Reason |
| --- | --- | --- |
| Separate `customers` / `admin_users` tables | One `users` table + typed profiles with DB-enforced type | The brief specifies `users`, `customer_profiles`, `admin_profiles`; type safety preserved by composite FK/CHECK (above). |
| spatie/laravel-permission tables | Own `roles`, `permissions`, `role_permissions`, `user_roles` | The brief specifies these tables; they reference `admin_profiles` so customers cannot hold roles. ADR-0006 still applies (code checks permission names). |
| Partner has one `category_id` | `partner_category_assignments` (many, one primary) | Brief; real businesses straddle categories. |
| `offers` + `banners` with soft deletes | `partner_offers`, `special_offers`, `website_banners`, **no** soft delete | Lifecycle by status; soft deletes limited to partners and locations. |
| `membership_cards` live = pending or active | live = **active** only | Allows issuing a replacement while the old card is active and swapping in one transaction. |
| `cards.token`/hash design | Same, plus separate `card_number` | Unchanged (ADR-0008). `card_nfc_tags` and `customer_photos` are deferred to the phases that implement NFC binding and photo review. |
| `media` table | `media_files` + typed link tables instead of `media_associations` | A polymorphic association table cannot have foreign keys, so media in use could be deleted. Typed links (`partner_gallery_media`, `offer_media`, direct FKs) keep integrity. `media_associations` is intentionally not created. |
| `verification_daily_stats`, `notification_templates`, `faqs`, `cms_page_revisions` | Not created | Belong to Reporting/Content/Notifications phases; adding them now would be speculative. |

## 5. Design review (final pass)

| Question | Finding |
| --- | --- |
| Normalized? Duplicated data? | 3NF for transactional data; no copied names/prices. One documented denormalization (current term on `memberships`). |
| Relationships correct? | Verified by tests per domain; cardinalities above. |
| Indexes appropriate? | 29 secondary indexes (plus unique constraints and FK indexes), each documented with the query it serves; 15 candidate indexes were removed during review as redundant for tables that stay small or that another index already covers (INDEX-STRATEGY). |
| Public identifiers secure? | ULID `public_id` on every exposed row; bigint ids never exposed; card credentials random and hashed. |
| Scales? | Hot paths are single unique seeks (credential hash); the only high-volume table is `verification_logs` with a documented retention/aggregation plan. Partitioning conflicts with FKs; trade-off recorded. |
| Safe deletion? | History tables RESTRICT everywhere; cascades limited to 15 pure child links (test-pinned); users anonymized, not deleted; partners soft-deleted. |
| History preserved? | Memberships, cards, agreements: status + append-only trails; renewals immutable; verification and audit logs append-only; no cascades into them. |
| Known limits | `PRIMARY` ordering by `id` assumes single-writer insert order; MySQL cannot enforce "at most one primary contact" without another generated column (not needed yet). `memberships` ↔ `membership_renewals` term consistency is enforced by the Action, not the database. |

## 6. Diagrams (generated)

One diagram per domain. Tables from other domains appear as stubs (`id` only) where a foreign key crosses the boundary. Attribute keys: `PK`, `FK`, `UK`.

<!-- BEGIN:erd -->
#### Geography

```mermaid
erDiagram
    provinces {
        bigint id PK
        varchar_60_ name UK
    }
    districts {
        bigint id PK
        bigint province_id FK
        varchar_60_ name UK
        varchar_60_ slug UK
    }
    districts |o--o{ customer_profiles : "district_id"
    provinces ||--o{ districts : "province_id"
    districts ||--o{ partner_locations : "district_id"
    customer_profiles {
        bigint id PK
    }
    partner_locations {
        bigint id PK
    }
```

#### Identity

```mermaid
erDiagram
    users {
        bigint id PK
        char_26_ public_id UK
        varchar_10_ type
        varchar_255_ email UK
        datetime email_verified_at
        varchar_20_ phone UK
        datetime phone_verified_at
        varchar_255_ password
        varchar_20_ status
        varchar_100_ remember_token
        datetime last_login_at
        timestamp created_at
        timestamp updated_at
    }
    customer_profiles {
        bigint user_id PK,FK
        varchar_10_ user_type FK
        varchar_100_ first_name
        varchar_100_ last_name
        varchar_20_ nationality
        varchar_12_ national_id
        varchar_9_ passport_number
        date date_of_birth
        varchar_255_ address_line
        bigint district_id FK
        bigint photo_media_file_id FK
        bigint verification_photo_media_file_id FK
        tinyint_1_ marketing_opt_in
        varchar_20_ consent_version
        datetime consented_at
        timestamp created_at
        timestamp updated_at
        bigint membership_programme_id FK
        bigint organization_id FK
    }
    admin_profiles {
        bigint user_id PK,FK
        varchar_10_ user_type FK
        varchar_150_ display_name
        varchar_100_ job_title
        varchar_20_ phone
        text mfa_secret
        text mfa_recovery_codes
        datetime mfa_confirmed_at
        timestamp created_at
        timestamp updated_at
        int mfa_version
    }
    password_reset_tokens {
        varchar_255_ email PK
        varchar_255_ token
        timestamp created_at
    }
    login_otps {
        bigint id PK
        varchar_20_ phone
        varchar_255_ code_hash
        tinyint attempts
        datetime expires_at
        datetime consumed_at
        datetime created_at
    }
    customer_access_tokens {
        bigint id PK
        bigint user_id FK
        char_64_ token_hash UK
        varchar_100_ name
        datetime last_used_at
        datetime expires_at
        timestamp created_at
        timestamp updated_at
    }
    users ||--o{ admin_profiles : "user_id+user_type"
    users |o--o{ application_documents : "reviewed_by_user_id"
    users |o--o{ application_vehicle_records : "verified_by_user_id"
    users |o--o{ audit_logs : "actor_user_id"
    users |o--o{ authentication_events : "user_id"
    users |o--o{ card_assignments : "assigned_by_user_id"
    users |o--o{ card_assignments : "unassigned_by_user_id"
    users |o--o{ card_batches : "created_by_user_id"
    users |o--o{ card_batches : "exported_by_user_id"
    users |o--o{ contact_messages : "handled_by_user_id"
    users ||--o{ customer_access_tokens : "user_id"
    districts |o--o{ customer_profiles : "district_id"
    membership_programmes |o--o{ customer_profiles : "membership_programme_id"
    organizations |o--o{ customer_profiles : "organization_id"
    media_files |o--o{ customer_profiles : "photo_media_file_id"
    users ||--o{ customer_profiles : "user_id+user_type"
    media_files |o--o{ customer_profiles : "verification_photo_media_file_id"
    users |o--o{ media_files : "uploaded_by_user_id"
    users |o--o{ membership_application_events : "actor_user_id"
    customer_profiles ||--o{ membership_applications : "customer_id"
    users |o--o{ membership_card_events : "actor_user_id"
    users |o--o{ membership_renewals : "recorded_by_user_id"
    users |o--o{ membership_status_history : "changed_by_user_id"
    customer_profiles ||--o{ memberships : "customer_id"
    users ||--o{ notifications : "user_id"
    users ||--o{ organization_employee_imports : "uploaded_by_user_id"
    customer_profiles ||--o{ organization_employee_records : "customer_id"
    users |o--o{ organization_employee_records : "verified_by_user_id"
    users |o--o{ organization_invites : "accepted_user_id"
    users |o--o{ organization_invites : "created_by_user_id"
    users |o--o{ organization_invites : "revoked_by_user_id"
    users |o--o{ organization_media : "uploaded_by_user_id"
    users |o--o{ organization_pages : "updated_by_user_id"
    admin_profiles ||--o{ organization_user_assignments : "admin_user_id"
    users ||--o{ organization_user_assignments : "assigned_by_user_id"
    users |o--o{ organization_websites : "published_by_user_id"
    users |o--o{ organizations : "created_by_user_id"
    users |o--o{ partner_agreement_events : "actor_user_id"
    users ||--o{ partner_owners : "user_id"
    users |o--o{ user_roles : "assigned_by_user_id"
    admin_profiles ||--o{ user_roles : "user_id"
    users |o--o{ website_pages : "updated_by_user_id"
    users |o--o{ website_settings : "updated_by_user_id"
    application_documents {
        bigint id PK
    }
    application_vehicle_records {
        bigint id PK
    }
    audit_logs {
        bigint id PK
    }
    authentication_events {
        bigint id PK
    }
    card_assignments {
        bigint id PK
    }
    card_batches {
        bigint id PK
    }
    contact_messages {
        bigint id PK
    }
    districts {
        bigint id PK
    }
    membership_programmes {
        bigint id PK
    }
    organizations {
        bigint id PK
    }
    media_files {
        bigint id PK
    }
    membership_application_events {
        bigint id PK
    }
    membership_applications {
        bigint id PK
    }
    membership_card_events {
        bigint id PK
    }
    membership_renewals {
        bigint id PK
    }
    membership_status_history {
        bigint id PK
    }
    memberships {
        bigint id PK
    }
    notifications {
        bigint id PK
    }
    organization_employee_imports {
        bigint id PK
    }
    organization_employee_records {
        bigint id PK
    }
    organization_invites {
        bigint id PK
    }
    organization_media {
        bigint id PK
    }
    organization_pages {
        bigint id PK
    }
    organization_user_assignments {
        bigint id PK
    }
    organization_websites {
        bigint id PK
    }
    partner_agreement_events {
        bigint id PK
    }
    partner_owners {
        bigint id PK
    }
    user_roles {
        bigint id PK
    }
    website_pages {
        bigint id PK
    }
    website_settings {
        bigint id PK
    }
```

#### Authorization

```mermaid
erDiagram
    roles {
        bigint id PK
        varchar_50_ name UK
        varchar_100_ label
        varchar_255_ description
        tinyint_1_ is_system
        timestamp created_at
        timestamp updated_at
    }
    permissions {
        bigint id PK
        varchar_80_ name UK
        varchar_50_ group
        varchar_255_ description
        timestamp created_at
        timestamp updated_at
    }
    role_permissions {
        bigint role_id PK,FK
        bigint permission_id PK,FK
    }
    user_roles {
        bigint user_id PK,FK
        bigint role_id PK,FK
        bigint assigned_by_user_id FK
        datetime assigned_at
    }
    permissions ||--o{ role_permissions : "permission_id"
    roles ||--o{ role_permissions : "role_id"
    users |o--o{ user_roles : "assigned_by_user_id"
    roles ||--o{ user_roles : "role_id"
    admin_profiles ||--o{ user_roles : "user_id"
    users {
        bigint id PK
    }
    admin_profiles {
        bigint id PK
    }
```

#### Media

```mermaid
erDiagram
    media_files {
        bigint id PK
        char_26_ public_id UK
        varchar_30_ disk
        varchar_255_ path
        varchar_255_ original_name
        varchar_100_ mime_type
        varchar_10_ extension
        bigint size_bytes
        char_64_ sha256
        int width
        int height
        varchar_255_ alt_text
        varchar_10_ visibility
        bigint uploaded_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    media_files ||--o{ application_documents : "media_file_id"
    media_files |o--o{ customer_profiles : "photo_media_file_id"
    media_files |o--o{ customer_profiles : "verification_photo_media_file_id"
    users |o--o{ media_files : "uploaded_by_user_id"
    media_files |o--o{ membership_programmes : "logo_media_file_id"
    media_files ||--o{ offer_media : "media_file_id"
    media_files ||--o| organization_media : "media_file_id"
    media_files |o--o{ partner_agreements : "document_media_file_id"
    media_files ||--o{ partner_gallery_media : "media_file_id"
    media_files |o--o{ partners : "cover_media_file_id"
    media_files |o--o{ partners : "logo_media_file_id"
    media_files |o--o{ website_banners : "media_file_id"
    media_files |o--o{ website_sections : "media_file_id"
    application_documents {
        bigint id PK
    }
    customer_profiles {
        bigint id PK
    }
    users {
        bigint id PK
    }
    membership_programmes {
        bigint id PK
    }
    offer_media {
        bigint id PK
    }
    organization_media {
        bigint id PK
    }
    partner_agreements {
        bigint id PK
    }
    partner_gallery_media {
        bigint id PK
    }
    partners {
        bigint id PK
    }
    website_banners {
        bigint id PK
    }
    website_sections {
        bigint id PK
    }
```

#### Membership

```mermaid
erDiagram
    membership_plans {
        bigint id PK
        char_26_ public_id UK
        varchar_40_ code UK
        varchar_100_ name
        varchar_500_ description
        smallint duration_months
        bigint price_minor
        char_3_ currency
        tinyint_1_ is_active
        smallint sort_order
        timestamp created_at
        timestamp updated_at
        bigint membership_programme_id FK
        bigint organization_id FK
    }
    membership_plan_benefits {
        bigint id PK
        bigint membership_plan_id FK
        varchar_255_ body
        smallint sort_order
    }
    memberships {
        bigint id PK
        char_26_ public_id UK
        varchar_20_ membership_number UK
        bigint customer_id FK
        bigint membership_plan_id FK
        varchar_20_ status
        tinyint live_slot
        datetime starts_at
        datetime expires_at
        timestamp created_at
        timestamp updated_at
        bigint membership_programme_id FK
        bigint organization_id FK
    }
    membership_status_history {
        bigint id PK
        bigint membership_id FK
        varchar_20_ from_status
        varchar_20_ to_status
        varchar_500_ reason
        bigint changed_by_user_id FK
        timestamp created_at
    }
    membership_renewals {
        bigint id PK
        char_26_ public_id UK
        bigint membership_id FK
        bigint membership_plan_id FK
        varchar_10_ kind
        bigint price_minor
        char_3_ currency
        datetime previous_expires_at
        datetime new_expires_at
        datetime purchased_at
        bigint recorded_by_user_id FK
        timestamp created_at
    }
    memberships ||--o{ card_assignments : "membership_id"
    memberships |o--o{ membership_applications : "membership_id"
    memberships |o--o{ membership_cards : "membership_id"
    membership_plans ||--o{ membership_plan_benefits : "membership_plan_id"
    membership_programmes |o--o{ membership_plans : "membership_programme_id"
    organizations ||--o{ membership_plans : "organization_id"
    memberships ||--o{ membership_renewals : "membership_id"
    membership_plans ||--o{ membership_renewals : "membership_plan_id"
    users |o--o{ membership_renewals : "recorded_by_user_id"
    users |o--o{ membership_status_history : "changed_by_user_id"
    memberships ||--o{ membership_status_history : "membership_id"
    customer_profiles ||--o{ memberships : "customer_id"
    membership_plans ||--o{ memberships : "membership_plan_id"
    membership_programmes |o--o{ memberships : "membership_programme_id"
    organizations ||--o{ memberships : "organization_id"
    card_assignments {
        bigint id PK
    }
    membership_applications {
        bigint id PK
    }
    membership_cards {
        bigint id PK
    }
    membership_programmes {
        bigint id PK
    }
    organizations {
        bigint id PK
    }
    users {
        bigint id PK
    }
    customer_profiles {
        bigint id PK
    }
```

#### Organizations

```mermaid
erDiagram
    organizations {
        bigint id PK
        char_26_ public_id UK
        varchar_80_ slug UK
        varchar_150_ name
        varchar_200_ legal_name
        varchar_1000_ description
        varchar_190_ email
        varchar_40_ phone
        varchar_255_ website_url
        varchar_500_ address
        varchar_20_ status
        tinyint_1_ is_platform
        bigint created_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_membership_settings {
        bigint id PK
        bigint organization_id FK,UK
        tinyint_1_ registration_enabled
        varchar_12_ number_prefix UK
        varchar_6_ card_prefix UK
        tinyint number_padding
        bigint next_number
        smallint validity_months
        smallint approval_sla_working_hours
        json eligibility_fields
        json landing_content
        json benefits
        text terms
        timestamp created_at
        timestamp updated_at
    }
    organization_user_assignments {
        bigint id PK
        bigint organization_id FK
        bigint membership_programme_id FK
        bigint admin_user_id FK
        varchar_20_ role
        bigint assigned_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_partner_assignments {
        bigint id PK
        bigint organization_id FK
        bigint membership_programme_id FK
        bigint partner_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_offer_assignments {
        bigint id PK
        bigint organization_id FK
        bigint membership_programme_id FK
        bigint partner_offer_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_employee_records {
        bigint id PK
        bigint organization_id FK
        bigint membership_programme_id FK
        bigint customer_id FK
        varchar_80_ employee_number
        varchar_20_ status
        bigint verified_by_user_id FK
        datetime verified_at
        datetime terminated_at
        timestamp created_at
        timestamp updated_at
    }
    organization_employee_imports {
        bigint id PK
        bigint organization_id FK
        char_26_ public_id UK
        bigint membership_programme_id FK
        bigint uploaded_by_user_id FK
        varchar_20_ status
        int success_count
        int skipped_count
        int failed_count
        timestamp created_at
        timestamp updated_at
    }
    organization_employee_import_rows {
        bigint id PK
        bigint programme_import_id FK
        int row_number
        varchar_80_ employee_number
        text email
        varchar_20_ status
        varchar_80_ error_code
        timestamp created_at
        timestamp updated_at
    }
    organization_invites {
        bigint id PK
        char_26_ public_id UK
        bigint organization_id FK
        char_64_ token_hash UK
        varchar_254_ email
        varchar_120_ name
        bigint membership_card_id FK
        datetime expires_at
        datetime emailed_at
        datetime accepted_at
        bigint accepted_user_id FK
        datetime revoked_at
        bigint revoked_by_user_id FK
        bigint created_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    membership_programmes {
        bigint id PK
        bigint organization_id FK,UK
        char_26_ public_id UK
        bigint corporate_organization_id FK
        varchar_80_ slug UK
        varchar_20_ code UK
        varchar_150_ name
        varchar_1000_ description
        varchar_20_ status
        tinyint_1_ registration_enabled
        bigint logo_media_file_id FK
        char_7_ primary_color
        char_7_ secondary_color
        json landing_content
        json eligibility_fields
        varchar_12_ number_prefix UK
        tinyint number_padding
        bigint next_number
        smallint validity_months
        smallint approval_sla_working_hours
        timestamp created_at
        timestamp updated_at
    }
    organizations ||--o{ card_batches : "organization_id"
    membership_programmes |o--o{ customer_profiles : "membership_programme_id"
    organizations |o--o{ customer_profiles : "organization_id"
    membership_programmes |o--o{ membership_applications : "membership_programme_id"
    organizations ||--o{ membership_applications : "organization_id"
    membership_programmes |o--o{ membership_plans : "membership_programme_id"
    organizations ||--o{ membership_plans : "organization_id"
    organizations |o--o{ membership_programmes : "corporate_organization_id"
    media_files |o--o{ membership_programmes : "logo_media_file_id"
    organizations |o--o| membership_programmes : "organization_id"
    membership_programmes |o--o{ memberships : "membership_programme_id"
    organizations ||--o{ memberships : "organization_id"
    organizations ||--o| organization_branding : "organization_id"
    organization_employee_imports ||--o{ organization_employee_import_rows : "programme_import_id"
    organizations ||--o{ organization_employee_imports : "organization_id"
    membership_programmes |o--o{ organization_employee_imports : "membership_programme_id"
    users ||--o{ organization_employee_imports : "uploaded_by_user_id"
    organizations ||--o{ organization_employee_records : "organization_id"
    customer_profiles ||--o{ organization_employee_records : "customer_id"
    membership_programmes |o--o{ organization_employee_records : "membership_programme_id"
    users |o--o{ organization_employee_records : "verified_by_user_id"
    users |o--o{ organization_invites : "accepted_user_id"
    users |o--o{ organization_invites : "created_by_user_id"
    membership_cards |o--o{ organization_invites : "membership_card_id"
    organizations ||--o{ organization_invites : "organization_id"
    users |o--o{ organization_invites : "revoked_by_user_id"
    organizations ||--o{ organization_media : "organization_id"
    organizations ||--o| organization_membership_settings : "organization_id"
    organizations ||--o{ organization_navigation_items : "organization_id"
    organizations ||--o{ organization_offer_assignments : "organization_id"
    membership_programmes |o--o{ organization_offer_assignments : "membership_programme_id"
    partner_offers ||--o{ organization_offer_assignments : "partner_offer_id"
    organizations ||--o{ organization_pages : "organization_id"
    organizations ||--o{ organization_partner_assignments : "organization_id"
    membership_programmes |o--o{ organization_partner_assignments : "membership_programme_id"
    partners ||--o{ organization_partner_assignments : "partner_id"
    organizations ||--o{ organization_user_assignments : "organization_id"
    admin_profiles ||--o{ organization_user_assignments : "admin_user_id"
    users ||--o{ organization_user_assignments : "assigned_by_user_id"
    membership_programmes |o--o{ organization_user_assignments : "membership_programme_id"
    organizations ||--o| organization_websites : "organization_id"
    users |o--o{ organizations : "created_by_user_id"
    card_batches {
        bigint id PK
    }
    customer_profiles {
        bigint id PK
    }
    membership_applications {
        bigint id PK
    }
    membership_plans {
        bigint id PK
    }
    media_files {
        bigint id PK
    }
    memberships {
        bigint id PK
    }
    organization_branding {
        bigint id PK
    }
    users {
        bigint id PK
    }
    membership_cards {
        bigint id PK
    }
    organization_media {
        bigint id PK
    }
    organization_navigation_items {
        bigint id PK
    }
    partner_offers {
        bigint id PK
    }
    organization_pages {
        bigint id PK
    }
    partners {
        bigint id PK
    }
    admin_profiles {
        bigint id PK
    }
    organization_websites {
        bigint id PK
    }
```

#### Organization websites

```mermaid
erDiagram
    organization_websites {
        bigint id PK
        bigint organization_id FK,UK
        varchar_20_ status
        varchar_150_ display_name
        varchar_200_ tagline
        varchar_10_ default_language
        varchar_190_ contact_email
        varchar_40_ contact_phone
        varchar_500_ contact_address
        json social_links
        varchar_150_ seo_title
        varchar_320_ seo_description
        int content_version
        datetime published_at
        bigint published_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_branding {
        bigint id PK
        bigint organization_id FK,UK
        bigint logo_media_id FK
        bigint logo_alt_media_id FK
        bigint logo_dark_media_id FK
        bigint favicon_media_id FK
        bigint card_front_media_id FK
        bigint card_back_media_id FK
        char_7_ color_primary
        char_7_ color_secondary
        char_7_ color_accent
        char_7_ color_background
        char_7_ color_surface
        char_7_ color_text
        char_7_ color_text_muted
        char_7_ color_button
        char_7_ color_link
        varchar_40_ heading_font
        varchar_40_ body_font
        varchar_40_ nav_font
        tinyint base_font_size
        decimal_3_2_ heading_scale
        smallint heading_weight
        smallint body_weight
        varchar_20_ header_style
        varchar_20_ footer_style
        varchar_20_ button_style
        tinyint border_radius
        varchar_20_ card_style
        varchar_20_ container_width
        varchar_20_ nav_layout
        timestamp created_at
        timestamp updated_at
    }
    organization_pages {
        bigint id PK
        char_26_ public_id UK
        bigint organization_id FK
        varchar_60_ slug
        varchar_20_ template
        varchar_150_ title
        varchar_150_ seo_title
        varchar_320_ meta_description
        bigint og_image_media_id FK
        json blocks
        json published_blocks
        varchar_150_ published_title
        varchar_20_ status
        tinyint_1_ has_unpublished_changes
        tinyint_1_ is_visible
        smallint sort_order
        int lock_version
        datetime published_at
        bigint updated_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_navigation_items {
        bigint id PK
        char_26_ public_id UK
        bigint organization_id FK
        varchar_10_ placement
        varchar_40_ label
        bigint organization_page_id FK
        varchar_500_ url
        tinyint_1_ open_in_new_tab
        tinyint_1_ is_visible
        smallint sort_order
        timestamp created_at
        timestamp updated_at
    }
    organization_media {
        bigint id PK
        char_26_ public_id UK
        bigint organization_id FK
        bigint media_file_id FK,UK
        varchar_120_ title
        varchar_250_ alt_text
        bigint uploaded_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    organization_media |o--o{ organization_branding : "card_back_media_id"
    organization_media |o--o{ organization_branding : "card_front_media_id"
    organization_media |o--o{ organization_branding : "favicon_media_id"
    organization_media |o--o{ organization_branding : "logo_alt_media_id"
    organization_media |o--o{ organization_branding : "logo_dark_media_id"
    organization_media |o--o{ organization_branding : "logo_media_id"
    organizations ||--o| organization_branding : "organization_id"
    media_files ||--o| organization_media : "media_file_id"
    organizations ||--o{ organization_media : "organization_id"
    users |o--o{ organization_media : "uploaded_by_user_id"
    organizations ||--o{ organization_navigation_items : "organization_id"
    organization_pages |o--o{ organization_navigation_items : "organization_page_id"
    organization_media |o--o{ organization_pages : "og_image_media_id"
    organizations ||--o{ organization_pages : "organization_id"
    users |o--o{ organization_pages : "updated_by_user_id"
    organizations ||--o| organization_websites : "organization_id"
    users |o--o{ organization_websites : "published_by_user_id"
    organizations {
        bigint id PK
    }
    media_files {
        bigint id PK
    }
    users {
        bigint id PK
    }
```

#### Applications

```mermaid
erDiagram
    membership_applications {
        bigint id PK
        char_26_ public_id UK
        varchar_32_ reference UK
        bigint membership_programme_id FK
        bigint organization_id FK
        bigint customer_id FK
        bigint membership_id FK
        varchar_35_ status
        text answers
        varchar_500_ reason
        datetime submitted_at
        datetime reviewed_at
        timestamp created_at
        timestamp updated_at
    }
    membership_application_events {
        bigint id PK
        bigint membership_application_id FK
        varchar_40_ event
        varchar_35_ from_status
        varchar_35_ to_status
        varchar_1000_ note
        bigint actor_user_id FK
        datetime created_at
    }
    application_documents {
        bigint id PK
        char_26_ public_id UK
        bigint membership_application_id FK
        bigint media_file_id FK
        varchar_40_ kind
        varchar_20_ status
        bigint replaces_document_id FK
        bigint reviewed_by_user_id FK
        varchar_500_ review_note
        datetime reviewed_at
        timestamp created_at
        timestamp updated_at
    }
    application_vehicle_records {
        bigint id PK
        bigint membership_application_id FK
        varchar_30_ registration_number
        varchar_20_ status
        datetime valid_from
        datetime valid_until
        bigint verified_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    media_files ||--o{ application_documents : "media_file_id"
    membership_applications ||--o{ application_documents : "membership_application_id"
    application_documents |o--o{ application_documents : "replaces_document_id"
    users |o--o{ application_documents : "reviewed_by_user_id"
    membership_applications ||--o{ application_vehicle_records : "membership_application_id"
    users |o--o{ application_vehicle_records : "verified_by_user_id"
    users |o--o{ membership_application_events : "actor_user_id"
    membership_applications ||--o{ membership_application_events : "membership_application_id"
    customer_profiles ||--o{ membership_applications : "customer_id"
    memberships |o--o{ membership_applications : "membership_id"
    membership_programmes |o--o{ membership_applications : "membership_programme_id"
    organizations ||--o{ membership_applications : "organization_id"
    media_files {
        bigint id PK
    }
    users {
        bigint id PK
    }
    customer_profiles {
        bigint id PK
    }
    memberships {
        bigint id PK
    }
    membership_programmes {
        bigint id PK
    }
    organizations {
        bigint id PK
    }
```

#### Cards

```mermaid
erDiagram
    membership_cards {
        bigint id PK
        char_26_ public_id UK
        bigint membership_id FK
        bigint card_batch_id FK
        varchar_10_ kind
        char_16_ card_number UK
        char_64_ credential_hash UK
        char_4_ credential_hint
        varchar_20_ status
        tinyint live_slot
        bigint replaced_by_card_id FK
        datetime issued_at
        datetime activated_at
        datetime assigned_at
        timestamp created_at
        timestamp updated_at
    }
    membership_card_events {
        bigint id PK
        bigint membership_card_id FK
        varchar_30_ event
        varchar_20_ from_status
        varchar_20_ to_status
        bigint related_card_id FK
        bigint actor_user_id FK
        varchar_500_ reason
        timestamp created_at
    }
    card_batches {
        bigint id PK
        char_26_ public_id UK
        bigint organization_id FK
        varchar_30_ batch_code UK
        int quantity
        int generated_count
        varchar_120_ manufacturer
        varchar_1000_ notes
        varchar_20_ status
        bigint created_by_user_id FK
        datetime exported_at
        bigint exported_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    card_assignments {
        bigint id PK
        bigint membership_card_id FK
        bigint membership_id FK
        tinyint open_slot
        datetime assigned_at
        datetime unassigned_at
        bigint assigned_by_user_id FK
        bigint unassigned_by_user_id FK
        varchar_20_ end_reason
        varchar_500_ reason
        timestamp created_at
        timestamp updated_at
    }
    users |o--o{ card_assignments : "assigned_by_user_id"
    membership_cards ||--o{ card_assignments : "membership_card_id"
    memberships ||--o{ card_assignments : "membership_id"
    users |o--o{ card_assignments : "unassigned_by_user_id"
    users |o--o{ card_batches : "created_by_user_id"
    users |o--o{ card_batches : "exported_by_user_id"
    organizations ||--o{ card_batches : "organization_id"
    users |o--o{ membership_card_events : "actor_user_id"
    membership_cards ||--o{ membership_card_events : "membership_card_id"
    membership_cards |o--o{ membership_card_events : "related_card_id"
    card_batches |o--o{ membership_cards : "card_batch_id"
    memberships |o--o{ membership_cards : "membership_id"
    membership_cards |o--o{ membership_cards : "replaced_by_card_id"
    membership_cards |o--o{ organization_invites : "membership_card_id"
    membership_cards |o--o{ verification_logs : "membership_card_id"
    users {
        bigint id PK
    }
    memberships {
        bigint id PK
    }
    organizations {
        bigint id PK
    }
    organization_invites {
        bigint id PK
    }
    verification_logs {
        bigint id PK
    }
```

#### Partners

```mermaid
erDiagram
    partner_categories {
        bigint id PK
        char_26_ public_id UK
        varchar_80_ slug UK
        varchar_100_ name
        varchar_500_ description
        varchar_50_ icon_key
        smallint sort_order
        tinyint_1_ is_active
        timestamp created_at
        timestamp updated_at
    }
    partners {
        bigint id PK
        char_26_ public_id UK
        varchar_120_ slug UK
        varchar_150_ business_name
        varchar_200_ legal_name
        text description
        varchar_255_ website_url
        varchar_20_ status
        varchar_20_ source
        datetime submitted_at
        tinyint_1_ is_featured
        bigint logo_media_file_id FK
        bigint cover_media_file_id FK
        datetime published_at
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    partner_category_assignments {
        bigint partner_id PK,FK
        bigint partner_category_id PK,FK
        tinyint_1_ is_primary
        tinyint primary_slot
    }
    partner_locations {
        bigint id PK
        char_26_ public_id UK
        bigint partner_id FK
        varchar_150_ name
        varchar_255_ address_line
        varchar_100_ city
        bigint district_id FK
        decimal_9_6_ latitude
        decimal_9_6_ longitude
        varchar_20_ phone
        varchar_20_ status
        tinyint_1_ is_primary
        tinyint primary_slot
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    partner_location_hours {
        bigint id PK
        bigint partner_location_id FK
        tinyint weekday
        time opens_at
        time closes_at
    }
    partner_contacts {
        bigint id PK
        bigint partner_id FK
        varchar_150_ name
        varchar_100_ role_title
        varchar_255_ email
        varchar_20_ phone
        tinyint_1_ is_primary
        timestamp created_at
        timestamp updated_at
    }
    partner_owners {
        bigint id PK
        bigint partner_id FK
        bigint user_id FK
        timestamp created_at
        timestamp updated_at
    }
    partner_social_links {
        bigint id PK
        bigint partner_id FK
        varchar_20_ platform
        varchar_255_ url
        timestamp created_at
        timestamp updated_at
    }
    partner_gallery_media {
        bigint partner_id PK,FK
        bigint media_file_id PK,FK
        smallint sort_order
    }
    partners ||--o{ organization_partner_assignments : "partner_id"
    partners ||--o{ partner_agreements : "partner_id"
    partner_categories ||--o{ partner_category_assignments : "partner_category_id"
    partners ||--o{ partner_category_assignments : "partner_id"
    partners ||--o{ partner_contacts : "partner_id"
    partner_locations ||--o{ partner_discount_locations : "partner_location_id"
    partners ||--o{ partner_discounts : "partner_id"
    media_files ||--o{ partner_gallery_media : "media_file_id"
    partners ||--o{ partner_gallery_media : "partner_id"
    partner_locations ||--o{ partner_location_hours : "partner_location_id"
    districts ||--o{ partner_locations : "district_id"
    partners ||--o{ partner_locations : "partner_id"
    partners ||--o{ partner_offers : "partner_id"
    partners ||--o{ partner_owners : "partner_id"
    users ||--o{ partner_owners : "user_id"
    partners ||--o{ partner_social_links : "partner_id"
    media_files |o--o{ partners : "cover_media_file_id"
    media_files |o--o{ partners : "logo_media_file_id"
    partners ||--o{ special_offer_partners : "partner_id"
    partners |o--o{ verification_logs : "partner_id"
    partner_locations |o--o{ verification_logs : "partner_location_id"
    organization_partner_assignments {
        bigint id PK
    }
    partner_agreements {
        bigint id PK
    }
    partner_discount_locations {
        bigint id PK
    }
    partner_discounts {
        bigint id PK
    }
    media_files {
        bigint id PK
    }
    districts {
        bigint id PK
    }
    partner_offers {
        bigint id PK
    }
    users {
        bigint id PK
    }
    special_offer_partners {
        bigint id PK
    }
    verification_logs {
        bigint id PK
    }
```

#### Discounts

```mermaid
erDiagram
    partner_discounts {
        bigint id PK
        char_26_ public_id UK
        bigint partner_id FK
        varchar_150_ title
        text description
        varchar_20_ type
        decimal_5_2_ percent_value
        bigint fixed_amount_minor
        char_3_ currency
        varchar_500_ benefit_description
        varchar_20_ status
        datetime starts_at
        datetime ends_at
        timestamp created_at
        timestamp updated_at
    }
    partner_discount_locations {
        bigint partner_discount_id PK,FK
        bigint partner_location_id PK,FK
    }
    discount_rules {
        bigint id PK
        bigint partner_discount_id FK
        varchar_20_ kind
        bigint amount_minor
        tinyint weekday
        varchar_500_ note
        timestamp created_at
        timestamp updated_at
    }
    partner_discounts ||--o{ discount_rules : "partner_discount_id"
    partner_discounts ||--o{ partner_discount_locations : "partner_discount_id"
    partner_locations ||--o{ partner_discount_locations : "partner_location_id"
    partners ||--o{ partner_discounts : "partner_id"
    partner_discounts |o--o{ partner_offers : "partner_discount_id"
    partner_locations {
        bigint id PK
    }
    partners {
        bigint id PK
    }
    partner_offers {
        bigint id PK
    }
```

#### Offers

```mermaid
erDiagram
    partner_offers {
        bigint id PK
        char_26_ public_id UK
        bigint partner_id FK
        bigint partner_discount_id FK
        varchar_150_ title
        varchar_300_ summary
        text description
        varchar_60_ cta_label
        varchar_255_ cta_url
        datetime starts_at
        datetime ends_at
        varchar_20_ status
        tinyint_1_ is_featured
        smallint display_order
        timestamp created_at
        timestamp updated_at
    }
    special_offers {
        bigint id PK
        char_26_ public_id UK
        varchar_120_ slug UK
        varchar_150_ title
        varchar_300_ summary
        text description
        varchar_60_ cta_label
        varchar_255_ cta_url
        datetime starts_at
        datetime ends_at
        varchar_20_ status
        tinyint_1_ is_featured
        smallint display_order
        timestamp created_at
        timestamp updated_at
    }
    special_offer_partners {
        bigint special_offer_id PK,FK
        bigint partner_id PK,FK
    }
    offer_media {
        bigint id PK
        bigint partner_offer_id FK
        bigint special_offer_id FK
        bigint media_file_id FK
        varchar_10_ role
        smallint sort_order
    }
    media_files ||--o{ offer_media : "media_file_id"
    partner_offers |o--o{ offer_media : "partner_offer_id"
    special_offers |o--o{ offer_media : "special_offer_id"
    partner_offers ||--o{ organization_offer_assignments : "partner_offer_id"
    partner_discounts |o--o{ partner_offers : "partner_discount_id"
    partners ||--o{ partner_offers : "partner_id"
    partners ||--o{ special_offer_partners : "partner_id"
    special_offers ||--o{ special_offer_partners : "special_offer_id"
    media_files {
        bigint id PK
    }
    organization_offer_assignments {
        bigint id PK
    }
    partner_discounts {
        bigint id PK
    }
    partners {
        bigint id PK
    }
```

#### Agreements

```mermaid
erDiagram
    partner_agreements {
        bigint id PK
        char_26_ public_id UK
        bigint partner_id FK
        varchar_50_ reference UK
        varchar_20_ status
        tinyint active_slot
        datetime starts_at
        datetime ends_at
        datetime signed_at
        varchar_150_ signed_by_name
        bigint document_media_file_id FK
        datetime terminated_at
        varchar_500_ termination_reason
        timestamp created_at
        timestamp updated_at
    }
    partner_agreement_events {
        bigint id PK
        bigint partner_agreement_id FK
        varchar_30_ event
        varchar_20_ from_status
        varchar_20_ to_status
        bigint actor_user_id FK
        varchar_500_ note
        timestamp created_at
    }
    users |o--o{ partner_agreement_events : "actor_user_id"
    partner_agreements ||--o{ partner_agreement_events : "partner_agreement_id"
    media_files |o--o{ partner_agreements : "document_media_file_id"
    partners ||--o{ partner_agreements : "partner_id"
    users {
        bigint id PK
    }
    media_files {
        bigint id PK
    }
    partners {
        bigint id PK
    }
```

#### Verification

```mermaid
erDiagram
    verification_logs {
        bigint id PK
        bigint membership_card_id FK
        bigint partner_id FK
        bigint partner_location_id FK
        varchar_10_ channel
        varchar_30_ result
        char_64_ ip_hash
        datetime_3_ verified_at
    }
    membership_cards |o--o{ verification_logs : "membership_card_id"
    partners |o--o{ verification_logs : "partner_id"
    partner_locations |o--o{ verification_logs : "partner_location_id"
    membership_cards {
        bigint id PK
    }
    partners {
        bigint id PK
    }
    partner_locations {
        bigint id PK
    }
```

#### Content

```mermaid
erDiagram
    website_pages {
        bigint id PK
        char_26_ public_id UK
        varchar_120_ slug UK
        varchar_200_ title
        varchar_200_ meta_title
        varchar_320_ meta_description
        varchar_20_ status
        datetime published_at
        bigint updated_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    website_sections {
        bigint id PK
        bigint website_page_id FK
        varchar_60_ section_key
        varchar_20_ type
        varchar_200_ heading
        text body
        varchar_60_ cta_label
        varchar_255_ cta_url
        bigint media_file_id FK
        smallint sort_order
        tinyint_1_ is_visible
        timestamp created_at
        timestamp updated_at
    }
    website_banners {
        bigint id PK
        char_26_ public_id UK
        varchar_40_ placement
        varchar_150_ title
        varchar_255_ subtitle
        bigint media_file_id FK
        varchar_60_ cta_label
        varchar_255_ cta_url
        datetime starts_at
        datetime ends_at
        varchar_20_ status
        smallint sort_order
        timestamp created_at
        timestamp updated_at
    }
    website_settings {
        varchar_100_ setting_key PK
        varchar_50_ group
        text value
        tinyint_1_ is_public
        bigint updated_by_user_id FK
        timestamp created_at
        timestamp updated_at
    }
    social_links {
        bigint id PK
        varchar_20_ platform UK
        varchar_255_ url
        smallint sort_order
        tinyint_1_ is_active
        timestamp created_at
        timestamp updated_at
    }
    media_files |o--o{ website_banners : "media_file_id"
    users |o--o{ website_pages : "updated_by_user_id"
    media_files |o--o{ website_sections : "media_file_id"
    website_pages ||--o{ website_sections : "website_page_id"
    users |o--o{ website_settings : "updated_by_user_id"
    media_files {
        bigint id PK
    }
    users {
        bigint id PK
    }
```

#### Communication

```mermaid
erDiagram
    contact_messages {
        bigint id PK
        char_26_ public_id UK
        varchar_20_ kind
        varchar_150_ name
        varchar_255_ email
        varchar_20_ phone
        varchar_200_ subject
        text message
        varchar_20_ status
        char_64_ ip_hash
        bigint handled_by_user_id FK
        datetime handled_at
        timestamp created_at
        timestamp updated_at
    }
    notifications {
        bigint id PK
        char_26_ public_id UK
        bigint user_id FK
        varchar_10_ channel
        varchar_60_ type
        varchar_200_ subject
        text body
        varchar_10_ status
        varchar_500_ failure_reason
        datetime sent_at
        datetime read_at
        timestamp created_at
        timestamp updated_at
    }
    newsletter_subscriptions {
        bigint id PK
        varchar_254_ email UK
        datetime subscribed_at
        timestamp created_at
        timestamp updated_at
    }
    users |o--o{ contact_messages : "handled_by_user_id"
    users ||--o{ notifications : "user_id"
    users {
        bigint id PK
    }
```

#### Security

```mermaid
erDiagram
    audit_logs {
        bigint id PK
        bigint actor_user_id FK
        varchar_80_ action
        varchar_60_ subject_type
        bigint subject_id
        char_26_ subject_public_id
        json old_values
        json new_values
        char_26_ request_id
        char_64_ ip_hash
        timestamp created_at
    }
    authentication_events {
        bigint id PK
        bigint user_id FK
        char_64_ identifier_hash
        varchar_30_ event
        char_64_ ip_hash
        char_64_ user_agent_hash
        datetime occurred_at
    }
    users |o--o{ audit_logs : "actor_user_id"
    users |o--o{ authentication_events : "user_id"
    users {
        bigint id PK
    }
```
<!-- END:erd -->
