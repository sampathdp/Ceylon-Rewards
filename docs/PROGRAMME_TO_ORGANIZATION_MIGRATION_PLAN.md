# Programme → organization migration plan

Migration file: `apps/api/database/migrations/2026_12_13_000100_create_organization_platform.php`
Operator commands: `php artisan organizations:provision-websites`, `php artisan organizations:verify-migration`

The migration is additive and keeps every legacy row and column. It runs after
`2026_12_11_000100_create_corporate_programme_foundation.php`, so it works both on a database that has
already received Phase 2 and on a fresh one.

## 1. Every `programme_id` dependency and where it goes

| Legacy location | New location | Treatment |
| --- | --- | --- |
| `corporate_organizations` | `organizations` | Table renamed (`RENAME TABLE` keeps every row and foreign key). New columns: `legal_name`, `email`, `phone`, `website_url`, `address`, `is_platform`, `created_by_user_id`. Index names renamed to `uq_organizations_*`. |
| `membership_programmes` (general, no owner) | platform organization `ceylon-rewards` | Inserted with `is_platform = 1`. |
| `membership_programmes` (owned) | owning organization | First (lowest id) programme per organization maps to it. Each further programme becomes a new organization (slug = programme slug, made unique). |
| `membership_programmes.organization_id` (new, unique) | — | The permanent programme → organization map, used by verification and by the `?programme=` compatibility alias. |
| programme registration, number format/sequence, validity, SLA, eligibility fields, landing copy | `organization_membership_settings` | Copied 1:1, including `next_number`, so already issued numbers are never reissued. Organizations without a programme receive closed registration and a unique generated prefix. |
| programme colours and logo | `organization_branding` (+ `organization_media` entry for the logo) | Copied. |
| `customer_profiles.membership_programme_id` | `customer_profiles.organization_id` | Added, back-filled through the map. Nullable: admin-created customers without one are treated as platform customers (unchanged behaviour). |
| `membership_plans.membership_programme_id` | `membership_plans.organization_id` | Added, back-filled; plans with no programme go to the platform organization; then `NOT NULL`. |
| `memberships.membership_programme_id` | `memberships.organization_id` | Same as plans; then `NOT NULL`. Membership numbers and status history are untouched. |
| `membership_applications.membership_programme_id` | `membership_applications.organization_id` | Added, back-filled, `NOT NULL`; legacy column made nullable. Answers, documents, events untouched. |
| `programme_user_assignments` | `organization_user_assignments` | Renamed, `organization_id` added + back-filled, unique `(organization_id, admin_user_id)`; role check extended with `content_manager`. |
| `programme_partner_assignments` / `programme_offer_assignments` | `organization_partner_assignments` / `organization_offer_assignments` | Renamed, `organization_id` added + back-filled, new uniques. |
| `programme_employee_records` | `organization_employee_records` | Renamed, `organization_id` added, unique `(organization_id, employee_number)`. |
| `programme_imports` / `programme_import_rows` | `organization_employee_imports` / `organization_employee_import_rows` | Renamed (rows keep their foreign key automatically), imports get `organization_id`. |
| `programme_vehicle_records` | `application_vehicle_records` | Renamed only (owned by the application). |
| permissions `programmes.view`, `programmes.manage`, `corporate-reports.view`, `corporate-memberships.view` | `organizations.view`, `organizations.manage`, `organization-reports.view`, `organization-memberships.view` | Renamed in place, so custom roles keep their grants. |
| audit history (`membership_programme.*`, `corporate_organization.*` actions) | unchanged | Audit rows are append-only and never rewritten. New actions use the `organization.*` prefix. |

Legacy `membership_programme_id` columns stay (nullable) on every table. New rows do not set them.

## 2. Sequence (operator)

1. Take and verify a full database backup. Keep `APP_KEY` (encrypted answers/import emails).
2. Maintenance mode on the API.
3. `php artisan migrate --force` (runs only the new migration on a Phase 2 database).
4. `php artisan db:seed --class=ReferenceDataSeeder --force` (new abilities and roles; idempotent).
5. `php artisan organizations:provision-websites` — creates any missing website, branding, default pages
   and navigation for every non-platform organization. Idempotent; never overwrites existing content.
6. `php artisan organizations:verify-migration` — must print `OK`. It fails (non-zero exit) and lists
   ids when any of these is found:
   * a programme without `organization_id`;
   * any plan, membership, application, employee record, import or assignment whose `organization_id`
     is null or disagrees with the programme map;
   * a customer whose `organization_id` disagrees with its legacy programme;
   * a non-platform organization without settings, website, branding or home page;
   * a membership whose organization differs from its plan's organization;
   * more than one platform organization.
7. Deploy the API and then the static web export. Smoke-test `/`, `/partners`, an existing card QR,
   admin login + MFA, `/admin/organizations`.

## 3. Rollback

* Before any new organization data is written: `php artisan migrate:rollback --step=1` reverses the
  migration (drops new tables and columns, renames tables back, restores permission names). Restore
  the previous API and web artifacts.
* After new organizations, pages or media exist: do **not** roll back the schema (it would drop
  them). Restore the previous artifacts only if strictly needed; the schema is additive, but the old
  code writes `membership_programme_id`, which is now nullable, so prefer a forward fix.
* A database restore from step 1 is the recovery of last resort and requires an operator decision.

## 4. Legacy removal (not done in this change)

Drop `membership_programme_id` columns and the `membership_programmes` table only after: the
verification command has passed in production, every API consumer has moved off
`/public/programmes`, `me/programme` and the `programme` response keys (kept as deprecated aliases),
a backup exists, and the full suite passes against a production copy.

## 5. Intentional API changes

| Old | New | Compatibility |
| --- | --- | --- |
| `GET/POST/PUT /admin/corporate-organizations` | `/admin/organizations` | removed (admin-only, shipped together with the admin panel) |
| `/admin/programmes/*` | `/admin/organizations/{organization}/*` | removed (same reason) |
| `GET /public/programmes` | `GET /public/organizations` | old path kept as an alias |
| `GET /me/programme` (+ `/partners`, `/offers`) | `GET /me/organization` (+ `/partners`, `/offers`) | old paths kept as aliases |
| `programme` key in application, membership and card payloads | `organization` key | `programme` still emitted (deprecated) |
| `programme` field on registration | `organization` field | `programme` still accepted and resolved through the legacy map |
| `GET /admin/applications?programme=` | `?organization=` | — |
