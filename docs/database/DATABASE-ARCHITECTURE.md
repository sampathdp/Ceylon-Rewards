# Ceylon Rewards — Database Architecture

> **Superseded in part by Phase 2.** The implemented schema is described in [ERD.md](ERD.md), [DATABASE-DICTIONARY.md](DATABASE-DICTIONARY.md), [INDEX-STRATEGY.md](INDEX-STRATEGY.md) and [STATUS-TRANSITIONS.md](STATUS-TRANSITIONS.md); where this Phase 0 document differs (table names, one `users` table, soft-delete scope, ...), those win. The conventions in section 1 (ids, UTC, money, JSON policy, referential actions) still apply. See ERD.md section 4 "Changes to Phase 0".

Status: Phase 0 proposal (historical). Column lists below are the original intent, not the final DDL.
Engine: MySQL 8.x, InnoDB, `utf8mb4` / `utf8mb4_0900_ai_ci`, `sql_mode=STRICT_ALL_TABLES`, server time zone UTC.

---

## 1. Conventions

| Topic | Rule |
| --- | --- |
| Primary key | `id BIGINT UNSIGNED AUTO_INCREMENT` internal, never exposed. |
| Public identifier | `public_id CHAR(26)` ULID, `UNIQUE`, the only id in URLs/API. Prevents enumeration and IDOR guessing without the cost of UUID primary keys (ADR-0004). Partners/categories/pages also have a human `slug`. |
| Foreign keys | Always declared. Default `ON DELETE RESTRICT`. `CASCADE` only for pure child rows (hours of a location). Never cascade into logs. |
| Timestamps | `created_at`, `updated_at` `TIMESTAMP(0)` UTC. Domain instants (`starts_at`, `ends_at`, `verified_at`) are `DATETIME` UTC. Display in `Asia/Colombo` (UTC+5:30) at the edge only. |
| Statuses | `VARCHAR(20)` + PHP backed enum + `CHECK` constraint (MySQL 8.0.16+). Not MySQL `ENUM` (painful to alter). Reference data that admins edit (categories, districts, plans) are tables, not enums. |
| Money | `BIGINT UNSIGNED` minor units + `CHAR(3)` currency (`LKR`). Never float/decimal in code paths. |
| Percent | `DECIMAL(5,2)` with `CHECK (0 < x AND x <= 100)`. |
| Soft deletes | Only `partners`, `partner_locations`, `offers`, `banners`, `cms_pages` (admin mistakes must be recoverable; public URLs must 404 cleanly). **Not** customers (PDPA erasure = anonymize in place), memberships/cards (status columns carry history), logs, media (hard-deleted by a job after object removal). |
| JSON columns | Forbidden for core relational data. Allowed in exactly two places: `audit_logs.old_values/new_values` (snapshots) and `notification_deliveries.provider_response` (opaque vendor payload). ADR-0010. |
| Emails/phones | Stored normalized (`email` lowercased, phone E.164). Unique indexes on the normalized value. |
| Charset of tokens | Secrets are stored **hashed** (SHA-256 for high-entropy tokens, bcrypt/argon2id for passwords). Never plaintext. |
| Naming | snake_case plural tables; FK `<singular>_id`; index `idx_<table>_<cols>`; unique `uq_<table>_<cols>`; no domain prefix except where needed for clarity (`cms_`). |

## 2. Database domains

Each domain is owned by one module (see ARCHITECTURE §3). A table is written only by its owning module.

### Identity (module: Identity)
- `customers` — `id, public_id, email*, email_verified_at, phone*, phone_verified_at, password, status(active|suspended|anonymized), last_login_at, created_at, updated_at`. `UNIQUE(email)`, `UNIQUE(phone)` (nullable).
- `customer_profiles` — `customer_id PK/FK, first_name, last_name, date_of_birth, gender?, district_id FK, address_line, marketing_opt_in, consented_at, consent_version`. Split from `customers` so auth/credentials and PII have different access patterns and retention. NIC/passport numbers are **not collected** unless a requirement appears (data minimization).
- `customer_photos` — `id, public_id, customer_id FK, media_id FK(private), purpose(card_photo|identity), status(pending|approved|rejected), reviewed_by_admin_id FK null, reviewed_at, retention_until`. Biometric-adjacent: private disk, short retention, admin-only access (ADR-0013).
- `password_reset_tokens`, `sessions`, `personal_access_tokens` — Laravel standard (sessions on Redis in prod; table kept for fallback).

### Access (module: Access)
- `admin_users` — `id, public_id, name, email UNIQUE, password, status, mfa_secret (encrypted), mfa_confirmed_at, mfa_recovery_codes (encrypted text), last_login_at, created_at, updated_at`.
- `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` — spatie/laravel-permission, `guard_name = 'admin'`.
- Roles: `super_admin`, `admin`, `content_manager`. Roles are seeded; permissions are `<resource>.<action>`.

### Catalog & Geography (module: Catalog / Partners)
- `provinces`, `districts` — reference (9 / 25 rows), seeded. `districts.province_id FK`.
- `categories` — `id, public_id, slug UNIQUE, name, description, icon_key, sort_order, is_active`. Flat in v1; add `parent_id` only if a real need appears.
- `tags` — `id, slug UNIQUE, name`; `partner_tag(partner_id, tag_id)` PK composite.

### Partners (module: Partners)
- `partners` — `id, public_id, slug UNIQUE, name, legal_name, category_id FK, description, logo_media_id FK null, cover_media_id FK null, website_url, status(draft|active|suspended|archived), is_featured, published_at, deleted_at, created_at, updated_at`. Indexes: `(status, category_id)`, `(status, is_featured)`, `FULLTEXT(name, description)`.
- `partner_locations` — `id, public_id, partner_id FK, name, address_line, district_id FK, latitude DECIMAL(9,6) null, longitude DECIMAL(9,6) null, phone, is_primary, status, deleted_at`. Index `(district_id, status)`. One partner, many outlets; verification is recorded per location.
- `partner_location_hours` — `id, partner_location_id FK CASCADE, weekday TINYINT(0-6), opens_at TIME, closes_at TIME, is_closed`. `UNIQUE(partner_location_id, weekday, opens_at)`. Replaces the repo's free-text `openingHours`.
- `partner_contacts` — `id, partner_id FK, name, role, email, phone, is_primary`. Internal; never in public resources.
- `partner_media` — `partner_id, media_id, sort_order` (gallery).
- `partner_users` — **reserved** for the partner-staff phase (Q3): `id, partner_id FK, partner_location_id FK null, email, password, status`. Third identity table, third guard (`partner`). Not created until approved.

### Offers (module: Offers)
- `offers` — `id, public_id, partner_id FK, kind(discount|special), title, summary, description, discount_percent DECIMAL(5,2) null, starts_at, ends_at null, status(draft|active|paused|expired), is_featured, display_order, deleted_at`. `CHECK (kind <> 'discount' OR discount_percent IS NOT NULL)`; `CHECK (ends_at IS NULL OR ends_at > starts_at)`. Indexes: `(status, starts_at, ends_at)`, `(partner_id, status)`.
- `offer_terms` — `id, offer_id FK CASCADE, sort_order, body`. Replaces `terms: string[]`.
- `offer_locations` — `(offer_id, partner_location_id)` — optional restriction of an offer to outlets (no rows = all outlets).
- `banners` — `id, public_id, placement(home_hero|offers_top|…), title, media_id FK, link_url, partner_id FK null, offer_id FK null, starts_at, ends_at, status, sort_order, deleted_at`. Index `(placement, status, starts_at, ends_at)`.

### Agreements (module: Agreements)
- `partner_agreements` — `id, public_id, partner_id FK, reference UNIQUE, version, status(draft|active|expired|terminated), starts_at, ends_at, signed_at, signed_by_name, document_media_id FK(private), terminated_at, notes`. `UNIQUE(partner_id, version)`.
- Rule (enforced in Action + test): an offer can be `active` only while its partner has an `active` agreement covering the offer window.

### Membership (module: Membership)
- `membership_plans` — `id, public_id, code UNIQUE, name, description, duration_months, price_minor, currency, is_active, sort_order`.
- `membership_plan_benefits` — `id, plan_id FK, sort_order, body`.
- `memberships` — `id, public_id, customer_id FK, plan_id FK, status(pending|active|expired|suspended|cancelled), starts_at, ends_at, activated_at, cancelled_at, suspended_reason, active_slot TINYINT GENERATED ALWAYS AS (IF(status='active',1,NULL)) STORED`. `UNIQUE(customer_id, active_slot)` = **at most one active membership per customer**, enforced by the DB (MySQL has no partial unique index; NULLs are not equal). Indexes: `(customer_id, status)`, `(status, ends_at)` for the expiry sweep. *(Assumes Q4 answer "one active"; relax by dropping the index.)*
- Status history is written to `audit_logs` (subject = membership), not a second table (YAGNI).

### Cards (module: Cards)
- `cards` — `id, public_id, card_number CHAR(16) UNIQUE (display, non-secret, Luhn check digit), membership_id FK, status(issued|active|blocked|replaced|expired|revoked), credential_hash CHAR(64) UNIQUE, credential_hint CHAR(4), issued_at, activated_at, blocked_at, replaced_by_card_id FK null, expires_at`. Indexes: `(membership_id, status)`.
- The **credential** (what QR/NFC carries) is a 128-bit random token, shown/encoded once at issuance, stored only as `SHA-256` hash. It is *not* the card number and *not* an id (ADR-0008).
- `card_nfc_tags` — `id, card_id FK, tag_uid_hash CHAR(64) UNIQUE, tag_type, bound_at, revoked_at`. NFC UID is an identifier, not a secret; it is a lookup aid only.
- A card whose membership is not `active` verifies as invalid regardless of `cards.status`.

### Verification (module: Verification)
- `verification_logs` — append-only, high volume. `id BIGINT PK, card_id FK null, partner_id FK null, partner_location_id FK null, partner_user_id null, channel(qr|nfc|manual), result(valid|expired|inactive_membership|blocked|revoked|not_found|rate_limited|malformed), offer_id FK null, ip_hash CHAR(64), user_agent_hash CHAR(64) null, verified_at DATETIME(3)`.
  - No cascade, FKs `ON DELETE RESTRICT` (or no FK on `card_id` once partitioned — decide at partitioning time; document in ADR then).
  - Indexes: `(card_id, verified_at)`, `(partner_id, verified_at)`, `(verified_at)`, `(result, verified_at)`.
  - `not_found` rows have `card_id NULL` (we never store the submitted token).
  - Growth: plan **monthly RANGE partitioning on `verified_at`** once > ~50M rows or retention jobs get slow; retention default 24 months, then aggregate to `verification_daily_stats` and purge.
- `verification_daily_stats` — `date, partner_id, result, count`; `PRIMARY KEY(date, partner_id, result)`. Written by a scheduled job; reports read this, not the raw log.

### Content (module: Content)
- `cms_pages` — `id, public_id, slug UNIQUE, title, body (sanitized markdown), seo_title, seo_description, status, published_at, updated_by_admin_id FK, deleted_at`.
- `cms_page_revisions` — `id, page_id FK, body, edited_by_admin_id FK, created_at`.
- `faqs` — `id, question, answer, sort_order, is_published`.
- `site_settings` — `key PK, value TEXT, is_public BOOL` (contact email, social links). Typed accessors in code.

### Media (module: Media)
- `media` — `id, public_id, disk, path UNIQUE-per-disk, original_name, mime, extension, size_bytes, sha256, width null, height null, visibility(public|private), uploaded_by_type, uploaded_by_id (polymorphic admin_user/customer), created_at`. Index `(disk, path)` unique, `(sha256)`. FKs from owners point **to** `media`; media does not point back (no polymorphic `mediable` soup).

### Notifications (module: Notifications)
- `notification_templates` — `key, channel, subject, body, locale, version`.
- `notification_deliveries` — `id, customer_id FK null, admin_user_id FK null, channel, template_key, status(queued|sent|failed|bounced), sent_at, provider_message_id, provider_response JSON null`. Laravel's own `notifications` table is **not** used (it stores JSON payloads and mixes concerns).
- `customer_notification_preferences` — `(customer_id, topic, channel, enabled)`.

### Audit (module: Audit)
- `audit_logs` — append-only. `id BIGINT, actor_type(admin|customer|system), actor_id null, action (e.g. partner.updated), subject_type, subject_id, old_values JSON, new_values JSON, ip_hash (HMAC, see Security), user_agent, request_id, created_at`. Indexes `(subject_type, subject_id, created_at)`, `(actor_type, actor_id, created_at)`, `(action, created_at)`. No UPDATE/DELETE grant to the app DB user (see Security §Database).

### Payments (module: Payments — future)
No tables now. When approved: `payments`, `payment_attempts`, `invoices`, `refunds`, `webhook_events (provider, external_id UNIQUE)` for idempotent webhooks. Money rules above apply.

## 3. Relationship overview

```
customers 1─1 customer_profiles          customers 1─* customer_photos ─* media
customers 1─* memberships *─1 membership_plans
memberships 1─* cards 1─* card_nfc_tags
partners 1─* partner_locations 1─* partner_location_hours
partners *─1 categories      partners *─* tags      partners 1─* partner_agreements
partners 1─* offers 1─* offer_terms      offers *─* partner_locations (optional)
cards, partners, partner_locations ─* verification_logs
admin_users *─* roles *─* permissions       everything ─* audit_logs (polymorphic subject)
```

## 4. Normalization decisions worth defending

- Category/district are **tables** referenced by FK — no duplicated name strings (current repo stores `category` as slug string and `location`/`district` as free text on partners).
- Plan benefits, offer terms, opening hours are **child tables**, not arrays/JSON.
- Customer *name/contact* lives once (`customers`/`customer_profiles`); partners, cards, logs reference `customer_id`/`card_id` and never copy names. Verification responses compute the display name from the join at read time.
- Derived/denormalized data is allowed only as **named read models** (`verification_daily_stats`) rebuilt from source, never as a primary store.

## 5. Transactions & concurrency

- Every Action that touches >1 row uses `DB::transaction` (with retry on deadlock: `DB::transaction($fn, 3)`).
- Activating a membership: lock customer row (`SELECT … FOR UPDATE`) → expire/validate previous → insert/activate → dispatch event **after commit** (`afterCommit`).
- Card issuance: unique `card_number` collision → retry generation (bounded) inside the transaction.
- Replacing a card: old → `replaced`, new → `issued`, both in one transaction; old credential immediately invalid.
- Verification is **read-only on core tables**; its only write is the log (queued). It must never take row locks on `cards`/`memberships`.
- Queue jobs re-read state and are idempotent (guard on status, unique job keys).

## 6. Indexing & query rules

1. Every FK has an index (InnoDB creates one; verify composite ones for the hot paths above).
2. Public directory query = `status='active' AND deleted_at IS NULL` + optional `category_id`/`district_id` + `ORDER BY is_featured DESC, name` — covered by `(status, category_id)` / `(status, is_featured)`. Review with `EXPLAIN` in Phase 3.
3. Lists are paginated (`per_page` ≤ 50; cursor pagination for logs). No unbounded `get()`.
4. Eager load relations; `Model::preventLazyLoading()` outside production, `preventSilentlyDiscardingAttributes()` always.
5. Search: `FULLTEXT` + prefix LIKE for v1 (50 partners). Move to Meilisearch/OpenSearch only on measured need.
6. Slow query log on in staging/prod (`long_query_time=0.5`); review weekly pre-launch.

## 7. Migrations, seeding, environments

- One migration per table/change, never edited after merge; destructive changes need expand → migrate → contract across two deploys.
- Seeders: `ReferenceDataSeeder` (provinces, districts, roles/permissions) runs in all environments and is idempotent; `DemoSeeder` (the current 50ish illustrative partners from `src/lib/data`) runs only in local/staging.
- CI runs `migrate:fresh --seed` against MySQL 8 service container; a second job tests `migrate` forward from the previous release's schema dump.

## 8. Backup, retention, privacy

- Daily full + binlog/PITR; encrypted at rest and off-host; **restore tested quarterly** and before launch.
- Retention defaults (to be confirmed with counsel, PDPA): verification logs 24 mo raw; audit logs 7 yr; rejected/old selfie media 30 days after decision; approved card photos while membership active + 90 days; password-reset tokens 1 h; sessions per TTL.
- Customer erasure: `status=anonymized`, PII columns overwritten, photos deleted, memberships/logs retained with the pseudonymous `customer_id`.
- DB users: `app` (DML only; no DDL; `audit_logs` and `verification_logs` INSERT/SELECT only), `migrator` (DDL, CI/deploy only), `readonly` (reporting/replica).
