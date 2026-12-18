# Index Strategy

Every secondary index in the schema is listed here with the query it exists for. A test (`SchemaIntegrityTest`) fails if a migration adds an `idx_*` / `ft_*` index that is not documented below, or if this file mentions one that no longer exists. Full column/uniqueness detail per table is generated in [DATABASE-DICTIONARY.md](DATABASE-DICTIONARY.md).

## Rules we follow

1. **Primary key on every table.** `BIGINT UNSIGNED AUTO_INCREMENT` internally (compact, insert-ordered clustered index). Composite natural keys for pure link tables (`role_permissions`, `partner_category_assignments`, ...).
2. **Every foreign key has a covering index** with the FK columns leading. MySQL creates one automatically (named `<table>_<column>_foreign`); where a composite unique/idx index already leads with the FK column we reuse it instead of adding a second one. Verified by a test.
3. **Unique constraints are business rules, not just performance.** They are named `uq_<table>_<what>` and several encode rules through generated columns (one live membership per customer, one active card per membership, one primary location/category per partner, one active agreement per partner).
4. **A secondary index must serve a named query** (below) on a table that can grow large. Tables expected to stay small (reference data, categories, plans, banners, settings, a page's sections: tens to hundreds of rows) get **no** extra indexes, because a scan of a few rows beats maintaining an index.
5. **Column order = equality filters first, then range/sort.** `(status, ends_at)` serves `status = ? AND ends_at <= ?`.
6. **No index on low-cardinality booleans or statuses alone.** Statuses appear only as the leading column of a composite whose second column narrows or sorts.
7. **Append-only log tables carry as few indexes as possible**: each index taxes every insert on the hottest tables.
8. Public identifiers (`public_id`, ULID) are unique-indexed so lookups by URL are single-row seeks. Slugs likewise.

## Documented secondary indexes

### Organizations, websites and applications

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_organizations_status_name` | `organizations` | `status, name` | Admin organization list filtered by status. |
| `idx_organization_user_assignment_scope` | `organization_user_assignments` | `admin_user_id, organization_id` | Tenant authorization: which organizations an administrator may act on. |
| `idx_customer_profiles_organization` | `customer_profiles` | `organization_id` | Member counts and scoped customer lookup per organization. |
| `idx_membership_plans_organization_active` | `membership_plans` | `organization_id, is_active` | Active plan selection during approval and on the public membership page. |
| `idx_memberships_organization_status_expiry` | `memberships` | `organization_id, status, expires_at` | Organization membership and expiry reports. |
| `idx_membership_applications_organization_queue` | `membership_applications` | `organization_id, status, submitted_at` | Scoped review queues and SLA reports. |
| `idx_membership_applications_customer` | `membership_applications` | `customer_id, created_at` | Member application history. |
| `idx_membership_application_events_history` | `membership_application_events` | `membership_application_id, created_at` | Chronological review and verification trail. |
| `idx_application_documents_kind` | `application_documents` | `membership_application_id, kind` | Required evidence checks and replacements. |
| `idx_organization_employee_status` | `organization_employee_records` | `organization_id, status` | Employee verification and monthly report counts. |
| `idx_organization_employee_customer` | `organization_employee_records` | `organization_id, customer_id` | Eligibility check of one applicant. |
| `idx_organization_employee_imports_history` | `organization_employee_imports` | `organization_id, created_at` | Scoped import history. |
| `idx_organization_invites_history` | `organization_invites` | `organization_id, created_at` | An organization's registration invites, newest first. |
| `idx_organization_websites_status` | `organization_websites` | `status` | Organization websites dashboard and published-site listing (sitemap). |
| `idx_organization_pages_listing` | `organization_pages` | `organization_id, status, sort_order` | Page manager and published page lookup in order. |
| `idx_organization_navigation_order` | `organization_navigation_items` | `organization_id, placement, sort_order` | Header and footer menus in order. |
| `idx_organization_media_library` | `organization_media` | `organization_id, created_at` | Organization media library, newest first. |

Legacy indexes kept with the legacy `membership_programme_id` columns until those columns are dropped
(docs/PROGRAMME_TO_ORGANIZATION_MIGRATION_PLAN.md §5):

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_customer_profiles_programme` | `customer_profiles` | `membership_programme_id` | Legacy; superseded by `idx_customer_profiles_organization`. |
| `idx_membership_plans_programme_active` | `membership_plans` | `membership_programme_id, is_active` | Legacy; superseded by `idx_membership_plans_organization_active`. |
| `idx_memberships_programme_status_expiry` | `memberships` | `membership_programme_id, status, expires_at` | Legacy; superseded by `idx_memberships_organization_status_expiry`. |
| `idx_membership_programmes_owner_status` | `membership_programmes` | `corporate_organization_id, status` | Legacy programme table (read-only after migration). |
| `idx_programme_user_assignment_scope` | `organization_user_assignments` | `admin_user_id, membership_programme_id` | Legacy; superseded by `idx_organization_user_assignment_scope`. |
| `idx_membership_applications_queue` | `membership_applications` | `membership_programme_id, status, submitted_at` | Legacy; superseded by `idx_membership_applications_organization_queue`. |
| `idx_programme_vehicle_registration_status` | `application_vehicle_records` | `registration_number, status` | Vehicle ownership review and duplicate investigation (table renamed, index name kept). |
| `idx_programme_employee_status` | `organization_employee_records` | `membership_programme_id, status` | Legacy; superseded by `idx_organization_employee_status`. |
| `idx_programme_imports_history` | `organization_employee_imports` | `membership_programme_id, created_at` | Legacy; superseded by `idx_organization_employee_imports_history`. |

Unique constraints enforce organization slugs and public IDs, page slugs within an organization, one website, branding and membership-settings row per organization, distinct number prefixes, employee numbers within an organization, one assignment per organization/entity, one row number per import, and unique application references. The number counter on `organization_membership_settings` is updated while locking its row, with `uq_memberships_number` as the final uniqueness backstop.

### Identity and customers

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_users_type_status` | `users` | `type, status` | Admin "customers" / "admins" lists, filtered by account status. `type` first because every user list is type-scoped. |
| `idx_customer_profiles_name` | `customer_profiles` | `last_name, first_name` | Admin customer search by name prefix (`last_name LIKE 'Per%'`), and ordered listings. Customers are the largest user-owned table. |
| `idx_login_otps_phone` | `login_otps` | `phone` | Finding the live SMS login code for a number (request cooldown, verification). |
| `idx_customer_access_tokens_user` | `customer_access_tokens` | `user_id`, `last_used_at` | Revoking a customer's mobile sign-ins and keeping the newest N devices. |

### Media

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_media_files_sha256` | `media_files` | `sha256` | Upload de-duplication ("have we stored this exact file?") and integrity checks. |

### Membership and cards

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_memberships_status_expires` | `memberships` | `status, expires_at` | The hourly expiry sweep (`status = 'active' AND expires_at <= now()`), "expiring in 30 days" reports and renewal reminders. The most important index on the largest business table. |
| `idx_membership_plan_benefits_order` | `membership_plan_benefits` | `membership_plan_id, sort_order` | Ordered benefit list of a plan; also the FK-covering index. |
| `idx_membership_status_history_membership_time` | `membership_status_history` | `membership_id, created_at` | A membership's timeline in the admin view. |
| `idx_membership_renewals_membership_time` | `membership_renewals` | `membership_id, purchased_at` | Purchase/renewal history of a membership, latest first. |
| `idx_membership_card_events_card_time` | `membership_card_events` | `membership_card_id, created_at` | A card's lifecycle timeline. |
| `idx_membership_cards_status` | `membership_cards` | `status` | Card counts per status and the admin card list filtered by status (including UNASSIGNED stock). |
| `idx_card_batches_status` | `card_batches` | `status` | Batch list filtered by production stage. |
| `idx_card_assignments_membership_time` | `card_assignments` | `membership_id, assigned_at` | Which cards a membership has held, latest first; covers the membership FK. |
| `idx_card_assignments_time` | `card_assignments` | `assigned_at` | Recent assignment activity across all cards. |

Unique constraints that double as lookups: `uq_membership_cards_credential` (**the verification hot path**: `WHERE credential_hash = SHA2(token)` is a single unique seek), `uq_membership_cards_number` (support lookups by printed number), `uq_memberships_number`.

### Partners, discounts and offers

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_partners_listing` | `partners` | `status, is_featured, business_name` | Public directory: `status = 'active'` ordered featured-first then alphabetically, paginated. |
| `idx_partners_source_status` | `partners` | `source, status` | Admin approval queue: self-registered businesses still in `draft`. |
| `idx_partner_owners_user` | `partner_owners` | `user_id` | "Which business does this user own" (the `/me/business` lookup); covers the user FK. |
| `ft_partners_search` | `partners` | `business_name, description` (FULLTEXT) | Directory search box. MySQL FULLTEXT is enough for thousands of partners; an external search engine is a later, measured decision. |
| `idx_partner_category_assignments_category` | `partner_category_assignments` | `partner_category_id, partner_id` | "Partners in this category" pages; also covers the category FK (the composite PK covers the partner side). |
| `idx_partner_locations_district_status` | `partner_locations` | `district_id, status` | "Partners near me / in this district" filtering of active locations. |
| `idx_partner_discounts_partner_status` | `partner_discounts` | `partner_id, status` | The discounts shown on a partner's page (active ones first); covers the partner FK. |
| `idx_partner_offers_listing` | `partner_offers` | `status, is_featured, display_order` | Public offers page and homepage featured offers: active, featured first, by display order. Its leading `status` also serves the expiry sweep. |
| `idx_partner_offers_partner_status` | `partner_offers` | `partner_id, status` | Offers on a partner's page; covers the partner FK. |
| `idx_special_offers_listing` | `special_offers` | `status, is_featured, display_order` | Public campaigns list, same shape as partner offers. |

### Agreements

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_partner_agreement_events_agreement_time` | `partner_agreement_events` | `partner_agreement_id, created_at` | An agreement's audit-style timeline. |

### Communication

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_contact_messages_inbox` | `contact_messages` | `status, created_at` | Admin inbox: new messages first, plus the retention purge by age. |
| `idx_notifications_user_inbox` | `notifications` | `user_id, channel, created_at` | A user's in-app notification list (unread/latest) and per-user history. |
| `idx_notifications_status` | `notifications` | `status, created_at` | Delivery retry job (`status = 'failed'`/`'queued'` older than N) without scanning delivered rows. |

### Verification (high volume)

`verification_logs` is expected to be the largest table. It has four secondary indexes, each tied to a different consumer:

| Index | Columns | Serves |
| --- | --- | --- |
| `idx_verification_logs_card_time` | `membership_card_id, verified_at` | "Where was this card used" (support, fraud review); covers the card FK. |
| `idx_verification_logs_partner_time` | `partner_id, verified_at` | Partner usage reports and per-partner date ranges; covers the partner FK. |
| `idx_verification_logs_result_time` | `result, verified_at` | Abuse detection: count of `not_found` / `rate_limited` in the last minutes. |
| `idx_verification_logs_time` | `verified_at` | Retention purge in batches, global date-range reports. |

`partner_location_id` has only its FK index. Anything beyond this (per-location dashboards) is served by the pre-aggregated daily statistics table planned for the Reporting phase, not by more indexes on the raw log.

### Security and audit

| Index | Table | Columns | Serves |
| --- | --- | --- | --- |
| `idx_audit_logs_subject` | `audit_logs` | `subject_type, subject_id, created_at` | "History of this entity" on every admin detail page. |
| `idx_audit_logs_actor_time` | `audit_logs` | `actor_user_id, created_at` | "What did this admin do" investigations; covers the actor FK. |
| `idx_authentication_events_user_time` | `authentication_events` | `user_id, occurred_at` | Login history of an account; covers the user FK. |
| `idx_authentication_events_identifier_time` | `authentication_events` | `identifier_hash, occurred_at` | Login throttling/lockout per attempted identifier (counts failures in a window), including unknown accounts. Hot path. |
| `idx_authentication_events_ip_time` | `authentication_events` | `ip_hash, occurred_at` | Credential-stuffing detection per client IP. Hot path. |

## Indexes deliberately NOT created

| Candidate | Why not |
| --- | --- |
| `status` on cards, partners, offers alone | Low cardinality; the composite listing indexes lead with it where it matters. |
| Expiry-sweep indexes `(status, ends_at)` on offers, special offers, discounts, banners, agreements | The sweep reads `status = 'active'` rows only (a small set) via the existing leading-`status` listing index or a scan of a small table; a dedicated index is extra write cost for no measurable gain. `memberships` is the exception because it is large. |
| Anything on `partner_categories`, `membership_plans`, `permissions`, `roles`, `website_*`, `social_links`, `provinces`, `districts` | Tens to hundreds of rows. |
| `audit_logs (action, created_at)` | No query needs it yet. Add when a "all deletions this month" style report is real. |
| Search on contact messages / customer email | `uq_users_email` already gives exact lookup; free-text mailbox search is out of scope. |
| `LIKE '%term%'` on partner names | Cannot use a B-tree; handled by `ft_partners_search`. |

## Growth plan (scale checkpoints)

| Table | Expected growth | Plan |
| --- | --- | --- |
| `verification_logs` | Largest: each scan is a row. | Retention job purges raw rows after 24 months in batches by `idx_verification_logs_time`. If it passes ~100M rows: aggregate into a daily stats table (Reporting phase) and archive. **Partitioning note:** MySQL cannot partition a table that has foreign keys, so partitioning would first require dropping this table's FKs (`membership_card_id`, `partner_id`, `partner_location_id`). We keep the FKs now for integrity and take that trade-off only if measured need appears (decision recorded here, to be turned into an ADR then). |
| `authentication_events`, `audit_logs` | Steady. | Same batch retention approach (security events 12 months, audit 7 years, subject to counsel). |
| `memberships`, `membership_cards`, `users`, `customer_profiles` | Customer count. | Indexes above are sufficient into the millions; revisit with `EXPLAIN` on real data. |
| `partners` and children | Thousands at most. | No change needed. |

## Verifying indexes

- `EXPLAIN` the listing queries in the phase that implements each endpoint (partners directory, offers, verify, expiry sweep) with realistic seed volumes and keep the plan in the PR.
- Enable the slow query log in staging/production (`long_query_time = 0.5`) and review weekly before launch.
- `sys.schema_unused_indexes` after a few weeks of production traffic: drop what is unused.
